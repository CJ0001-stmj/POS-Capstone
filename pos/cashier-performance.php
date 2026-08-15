<?php
/**
 * Cashier Performance — admin-only sub-module of Point of Sale.
 * Aggregates `sales` (cashier_id/cashier_email) + `sale_items` per
 * cashier over a date range, so admin can see who rang up what during
 * their shift(s). Read-only, no write ops. Cashiers get bounced to
 * pos.php — this is not visible/linked from their sidebar.
 */
session_start();

if (empty($_SESSION['user_id']) || empty($_SESSION['user_email'])) {
    header('Location: /index.php');
    exit;
}
require_once __DIR__ . '/../db.php';

// Idle session timeout — kill session after 10 min no activity
$SESSION_IDLE_LIMIT = 600; // seconds (10 min)
if (!empty($_SESSION['user_id']) && isset($_SESSION['last_activity'])) {
    if (time() - $_SESSION['last_activity'] > $SESSION_IDLE_LIMIT) {
        $_SESSION = [];
        session_destroy();
        header('Location: /index.php?timeout=1');
        exit;
    }
}
$_SESSION['last_activity'] = time();

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$userEmail = $_SESSION['user_email'];
$userRole  = $_SESSION['user_role'] ?? 'cashier';
$db = get_db_connection();

$stmt = $db->prepare("SELECT full_name, role FROM users WHERE id = :id");
$stmt->execute([':id' => $_SESSION['user_id']]);
$userRow = $stmt->fetch();
$userFullName = $userRow ? ($userRow['full_name'] ?: null) : null;
if ($userRow) $userRole = $userRow['role'];
$displayName = $userFullName ?: explode('@', $userEmail)[0];
$initials    = strtoupper(substr($displayName, 0, 1));

// Admin-only gate. Cashiers (and anyone whose role we don't recognize
// as elevated) get sent back to the POS screen — same bounce pattern
// used by the login guard above, just role-based instead of session-based.
if ($userRole === 'cashier') {
    header('Location: /pos/pos.php');
    exit;
}

function peso($n): string {
    return '₱' . number_format((float)$n, 2);
}
function cashier_username(?string $email): string {
    if (!$email) return '—';
    return explode('@', $email)[0];
}

// ---------------------------------------------------------------
// Filters — pick a start date and end date, record pull covers
// every table's rows whose created_at falls in that span.
// ---------------------------------------------------------------
$fmt = 'Y-m-d H:i:s';
$now = new DateTime();

$startDateInput = $_GET['start_date'] ?? (clone $now)->modify('-6 days')->format('Y-m-d');
$endDateInput   = $_GET['end_date'] ?? $now->format('Y-m-d');

// Validate — fall back to a sane default (last 7 days) on garbage input.
$startDt = DateTime::createFromFormat('Y-m-d', $startDateInput);
$endDt   = DateTime::createFromFormat('Y-m-d', $endDateInput);
if (!$startDt) {
    $startDt = (clone $now)->modify('-6 days');
    $startDateInput = $startDt->format('Y-m-d');
}
if (!$endDt) {
    $endDt = clone $now;
    $endDateInput = $endDt->format('Y-m-d');
}
// Swap if backwards — start must not be after end.
if ($startDt > $endDt) {
    [$startDt, $endDt] = [$endDt, $startDt];
    [$startDateInput, $endDateInput] = [$endDateInput, $startDateInput];
}

$start = $startDt->setTime(0, 0, 0)->format($fmt);
$end   = $endDt->setTime(23, 59, 59)->format($fmt);

// ---------------------------------------------------------------
// Cash drawer discrepancies in range — missing/extra cash caught at
// shift close (see /pos/cash-drawer.php). This is the real detector
// for wrong change, an unrung sale, a miscounted void, or a cashier
// mistake: sales totals can look fine while cash still doesn't match.
// ---------------------------------------------------------------
$db->exec(
    "CREATE TABLE IF NOT EXISTS cash_drawer_sessions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        cashier_id INT NULL,
        cashier_email VARCHAR(190) NOT NULL,
        starting_cash DECIMAL(10,2) NOT NULL,
        cash_sales_total DECIMAL(10,2) NULL,
        expected_cash DECIMAL(10,2) NULL,
        actual_cash DECIMAL(10,2) NULL,
        discrepancy DECIMAL(10,2) NULL,
        note VARCHAR(500) NULL,
        status ENUM('open','closed') NOT NULL DEFAULT 'open',
        opened_at DATETIME NOT NULL,
        closed_at DATETIME NULL,
        INDEX (cashier_id, status),
        INDEX (closed_at)
    )"
);

$drawerStmt = $db->prepare(
    "SELECT cds.*, u.full_name
     FROM cash_drawer_sessions cds
     LEFT JOIN users u ON u.id = cds.cashier_id
     WHERE cds.status = 'closed' AND cds.closed_at BETWEEN :start AND :end
     ORDER BY cds.closed_at DESC"
);
$drawerStmt->execute([':start' => $start, ':end' => $end]);
$drawerSessions = $drawerStmt->fetchAll();

$totalShortage = 0.0; $totalOverage = 0.0; $sessionCount = count($drawerSessions);
foreach ($drawerSessions as $ds) {
    $d = (float) $ds['discrepancy'];
    if ($d < 0) $totalShortage += $d;
    if ($d > 0) $totalOverage += $d;
}
$netDiscrepancy = $totalShortage + $totalOverage;

// ---------------------------------------------------------------
// Per-cashier rollup: transaction count, items sold, gross/net totals,
// void count, first/last sale timestamp in range (rough shift span).
// COALESCE onto cashier_email since cashier_id can be NULL if the
// account was later removed (fk ... ON DELETE SET NULL upstream).
// ---------------------------------------------------------------
$stmt = $db->prepare(
    "SELECT
        s.cashier_id,
        s.cashier_email,
        u.full_name,
        COUNT(*) AS txn_count,
        SUM(CASE WHEN s.status = 'completed' THEN 1 ELSE 0 END) AS completed_count,
        SUM(CASE WHEN s.status = 'voided' THEN 1 ELSE 0 END) AS voided_count,
        SUM(CASE WHEN s.status = 'completed' THEN s.total ELSE 0 END) AS gross_sales,
        SUM(CASE WHEN s.status = 'completed' THEN s.discount ELSE 0 END) AS total_discount,
        SUM(CASE WHEN s.status = 'completed' THEN s.item_count ELSE 0 END) AS items_sold,
        MIN(s.created_at) AS first_sale,
        MAX(s.created_at) AS last_sale
     FROM sales s
     LEFT JOIN users u ON u.id = s.cashier_id
     WHERE s.created_at >= :start AND s.created_at <= :end
     GROUP BY s.cashier_id, s.cashier_email, u.full_name
     ORDER BY gross_sales DESC"
);
$stmt->execute([':start' => $start, ':end' => $end]);
$rows = $stmt->fetchAll();

// Store-wide totals for the summary strip up top
$totalTxns = 0; $totalGross = 0.0; $totalItems = 0; $totalVoids = 0;
foreach ($rows as $r) {
    $totalTxns  += (int)$r['completed_count'];
    $totalGross += (float)$r['gross_sales'];
    $totalItems += (int)$r['items_sold'];
    $totalVoids += (int)$r['voided_count'];
}

// ---------------------------------------------------------------
// Per-transaction detail, grouped by cashier — the "overview of
// activities" behind each rollup row above: every receipt they rang
// up in range, not just the totals. Grouping key mirrors the rollup
// query (cashier_id when present, else email) so rows line up.
// ---------------------------------------------------------------
function cashier_key($cashierId, ?string $email): string {
    return ($cashierId !== null ? 'id:' . $cashierId : 'noid') . '|email:' . strtolower((string) $email);
}

$txnStmt = $db->prepare(
    "SELECT id, cashier_id, cashier_email, receipt_no, created_at, item_count, total,
            discount, payment_method, status, void_reason, voided_at
     FROM sales
     WHERE created_at >= :start AND created_at <= :end
     ORDER BY created_at DESC"
);
$txnStmt->execute([':start' => $start, ':end' => $end]);

$txnsByCashier = [];
foreach ($txnStmt->fetchAll() as $t) {
    $key = cashier_key($t['cashier_id'], $t['cashier_email']);
    $txnsByCashier[$key][] = $t;
}

// Line items per receipt — pulled once for the whole range, grouped by
// sale_id, so each receipt's expand-in-place doesn't need its own query.
$itemStmt = $db->prepare(
    "SELECT si.sale_id, si.product_name, si.quantity, si.unit_price, si.discount_amount, si.line_total
     FROM sale_items si
     JOIN sales s ON s.id = si.sale_id
     WHERE s.created_at >= :start AND s.created_at <= :end
     ORDER BY si.id ASC"
);
$itemStmt->execute([':start' => $start, ':end' => $end]);

$itemsBySale = [];
foreach ($itemStmt->fetchAll() as $li) {
    $itemsBySale[(int) $li['sale_id']][] = $li;
}

function build_query(array $overrides, array $current): string {
    $merged = array_merge($current, $overrides);
    $merged = array_filter($merged, fn($v) => $v !== '' && $v !== null);
    return htmlspecialchars('cashier-performance.php?' . http_build_query($merged));
}
$currentParams = ['start_date' => $startDateInput, 'end_date' => $endDateInput];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cashier Performance - RAM-YUM STORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="/dashboard.css">
    <link rel="stylesheet" href="/spas/analytics.css">
    <link rel="stylesheet" href="/pos/cashier-performance.css">
    <link rel="stylesheet" href="/ai-chatbot.css">
    <link rel="stylesheet" href="/../idle-timeout.css">
</head>
<body>
<div class="app-shell">

    <?php include __DIR__ . '/../sidebar.php'; ?>

    <div class="main-area">
        <header class="topbar">
            <div style="display:flex; align-items:center; gap:14px;">
                <button class="icon-btn menu-toggle" id="menuToggle" aria-label="Toggle menu">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <button class="icon-btn sidebar-collapse-btn" id="sidebarCollapseBtn" aria-label="Collapse sidebar">
                    <i class="fa-solid fa-angles-left"></i>
                </button>
                <div class="topbar-greet">
                    <h1><i class="fa-solid fa-chart-line" style="margin-right:8px;"></i>Cashier Performance</h1>
                    <p>Sales &amp; transactions per cashier — admin view only.</p>
                </div>
            </div>
            <div class="topbar-actions">
                <?php include __DIR__ . '/../notif-bell.php'; ?>
                <div class="user-chip">
                    <div class="avatar"><?= htmlspecialchars($initials) ?></div>
                    <div class="who">
                        <strong><?= htmlspecialchars($displayName) ?></strong>
                        <span><?= htmlspecialchars(ucfirst($userRole)) ?></span>
                    </div>
                    <a href="/../logout.php" class="logout-link" title="Log out"><i class="fa-solid fa-right-from-bracket"></i></a>
                </div>
            </div>
        </header>

        <main class="content">
            <div class="dash-cards">
                <div class="dash-card">
                    <span class="dash-card-label">Total Sales</span>
                    <span class="dash-card-value"><?= peso($totalGross) ?></span>
                </div>
                <div class="dash-card">
                    <span class="dash-card-label">Completed Transactions</span>
                    <span class="dash-card-value"><?= $totalTxns ?></span>
                </div>
                <div class="dash-card">
                    <span class="dash-card-label">Items Sold</span>
                    <span class="dash-card-value"><?= $totalItems ?></span>
                </div>
                <div class="dash-card">
                    <span class="dash-card-label">Voided</span>
                    <span class="dash-card-value"><?= $totalVoids ?></span>
                </div>
                <div class="dash-card dash-card-loss">
                    <span class="dash-card-label">Cash Drawer Loss (Net)</span>
                    <span class="dash-card-value <?= $netDiscrepancy < 0 ? 'loss-negative' : ($netDiscrepancy > 0 ? 'loss-positive' : '') ?>">
                        <?= $netDiscrepancy < 0 ? '-' : ($netDiscrepancy > 0 ? '+' : '') ?><?= peso(abs($netDiscrepancy)) ?>
                    </span>
                </div>
            </div>

            <p class="section-label">Cash Drawer Discrepancies</p>
            <div class="an-panel">
                <div class="an-panel-head">
                    <h3><i class="fa-solid fa-scale-unbalanced"></i> <?= $sessionCount ?> drawer count<?= $sessionCount === 1 ? '' : 's' ?> closed in this range</h3>
                </div>
                <p style="font-size:0.82rem; color:var(--ram-muted); margin:-6px 0 14px;">
                    Expected Cash = Starting Cash + Cash Sales &nbsp;·&nbsp; Discrepancy = Actual Cash − Expected Cash.
                    A negative discrepancy is missing cash — wrong change, an unrung sale, or a miscounted void/refund. A positive one is extra cash, still worth flagging.
                </p>
                <div class="an-rank-table-wrap">
                <table class="an-rank-table">
                    <thead>
                        <tr>
                            <th>Cashier</th>
                            <th>Opened</th>
                            <th>Closed</th>
                            <th>Starting</th>
                            <th>Cash Sales</th>
                            <th>Expected</th>
                            <th>Actual</th>
                            <th>Discrepancy</th>
                            <th>Note</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($drawerSessions)): ?>
                        <tr><td colspan="9" class="an-empty-cell">No drawer counts closed in this range.</td></tr>
                    <?php else: ?>
                    <?php foreach ($drawerSessions as $ds):
                        $dname = $ds['full_name'] ?: cashier_username($ds['cashier_email']);
                        $disc = (float) $ds['discrepancy'];
                        $discClass = abs($disc) < 0.01 ? 'disc-balanced' : ($disc < 0 ? 'disc-short' : 'disc-over');
                    ?>
                        <tr>
                            <td><span class="rt-name"><?= htmlspecialchars($dname) ?></span></td>
                            <td><?= htmlspecialchars((new DateTime($ds['opened_at']))->format('M j, g:i A')) ?></td>
                            <td><?= htmlspecialchars((new DateTime($ds['closed_at']))->format('M j, g:i A')) ?></td>
                            <td><?= peso($ds['starting_cash']) ?></td>
                            <td><?= peso($ds['cash_sales_total']) ?></td>
                            <td><?= peso($ds['expected_cash']) ?></td>
                            <td><?= peso($ds['actual_cash']) ?></td>
                            <td><span class="disc-badge <?= $discClass ?>"><?= $disc > 0 ? '+' : '' ?><?= peso($disc) ?></span></td>
                            <td><?= $ds['note'] ? htmlspecialchars($ds['note']) : '—' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </div>

            <p class="section-label">By Cashier</p>
            <div class="an-panel">
                <div class="an-panel-head">
                    <h3><i class="fa-solid fa-users"></i> <?= count($rows) ?> cashier<?= count($rows) === 1 ? '' : 's' ?> with activity</h3>
                    <form method="get" class="filter-bar">
                        <input type="date" name="start_date" class="filter-select" value="<?= htmlspecialchars($startDateInput) ?>" max="<?= htmlspecialchars($now->format('Y-m-d')) ?>">
                        <span>&rarr;</span>
                        <input type="date" name="end_date" class="filter-select" value="<?= htmlspecialchars($endDateInput) ?>" max="<?= htmlspecialchars($now->format('Y-m-d')) ?>">
                        <button type="submit" class="filter-select" style="cursor:pointer;"><i class="fa-solid fa-filter"></i> Apply</button>
                    </form>
                </div>

                <div class="an-rank-table-wrap">
                <table class="an-rank-table">
                    <thead>
                        <tr>
                            <th>Cashier</th>
                            <th>Completed</th>
                            <th>Voided</th>
                            <th>Items Sold</th>
                            <th>Gross Sales</th>
                            <th>Discounts Given</th>
                            <th>Avg / Txn</th>
                            <th>First → Last Sale</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="8" class="an-empty-cell">No transactions in this range.</td></tr>
                    <?php else: ?>
                    <?php foreach ($rows as $i => $r):
                        $name = $r['full_name'] ?: cashier_username($r['cashier_email']);
                        $completed = (int)$r['completed_count'];
                        $avg = $completed > 0 ? (float)$r['gross_sales'] / $completed : 0.0;
                        $key = cashier_key($r['cashier_id'], $r['cashier_email']);
                        $txns = $txnsByCashier[$key] ?? [];
                        $rowId = 'cpDetail_' . $i;
                    ?>
                        <tr class="cp-row" data-target="<?= $rowId ?>" tabindex="0" role="button" aria-expanded="false">
                            <td><span class="rt-name"><i class="fa-solid fa-caret-right cp-caret"></i> <?= htmlspecialchars($name) ?></span></td>
                            <td><?= $completed ?></td>
                            <td><?= (int)$r['voided_count'] ?></td>
                            <td><?= (int)$r['items_sold'] ?></td>
                            <td><?= peso($r['gross_sales']) ?></td>
                            <td><?= peso($r['total_discount']) ?></td>
                            <td><?= peso($avg) ?></td>
                            <td>
                                <?= $r['first_sale'] ? htmlspecialchars((new DateTime($r['first_sale']))->format('M j, g:i A')) : '—' ?>
                                &rarr;
                                <?= $r['last_sale'] ? htmlspecialchars((new DateTime($r['last_sale']))->format('M j, g:i A')) : '—' ?>
                            </td>
                        </tr>
                        <tr class="cp-detail-row" id="<?= $rowId ?>" style="display:none;">
                            <td colspan="8">
                                <div class="cp-detail">
                                    <div class="cp-detail-head">
                                        <strong><i class="fa-solid fa-receipt"></i> <?= htmlspecialchars($name) ?>'s transactions</strong>
                                        <span><?= count($txns) ?> receipt<?= count($txns) === 1 ? '' : 's' ?> in range</span>
                                    </div>
                                    <?php if (empty($txns)): ?>
                                        <p class="empty-note">No individual receipts found for this cashier in range.</p>
                                    <?php else: ?>
                                    <table class="cp-txn-table">
                                        <thead>
                                            <tr>
                                                <th></th>
                                                <th>Receipt #</th>
                                                <th>Date &amp; Time</th>
                                                <th>Items</th>
                                                <th>Payment</th>
                                                <th>Total</th>
                                                <th>Status</th>
                                                <th>Void Reason</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        <?php foreach ($txns as $j => $t):
                                            $itemRowId = 'cpItems_' . $i . '_' . $j;
                                            $lineItems = $itemsBySale[(int) $t['id']] ?? [];
                                        ?>
                                            <tr class="cp-txn-row" data-target="<?= $itemRowId ?>" tabindex="0" role="button" aria-expanded="false">
                                                <td><i class="fa-solid fa-caret-right cp-caret"></i></td>
                                                <td><a href="/pos/receipt-history.php?search=<?= urlencode($t['receipt_no']) ?>" class="table-link" onclick="event.stopPropagation();"><?= htmlspecialchars($t['receipt_no']) ?></a></td>
                                                <td><?= htmlspecialchars((new DateTime($t['created_at']))->format('M j, g:i A')) ?></td>
                                                <td><?= (int)$t['item_count'] ?></td>
                                                <td><?= htmlspecialchars(ucfirst($t['payment_method'])) ?></td>
                                                <td><?= peso($t['total']) ?></td>
                                                <td><span class="cp-status-badge cp-status-<?= htmlspecialchars($t['status']) ?>"><?= htmlspecialchars(ucfirst($t['status'])) ?></span></td>
                                                <td><?= $t['void_reason'] ? htmlspecialchars($t['void_reason']) : '—' ?></td>
                                            </tr>
                                            <tr class="cp-items-row" id="<?= $itemRowId ?>" style="display:none;">
                                                <td colspan="8">
                                                    <?php if (empty($lineItems)): ?>
                                                        <p class="empty-note" style="margin:4px 0 6px;">No line items found for this receipt.</p>
                                                    <?php else: ?>
                                                    <table class="cp-item-table">
                                                        <thead>
                                                            <tr>
                                                                <th>Product</th>
                                                                <th>Qty</th>
                                                                <th>Unit Price</th>
                                                                <th>Discount</th>
                                                                <th>Line Total</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                        <?php foreach ($lineItems as $li): ?>
                                                            <tr>
                                                                <td><?= htmlspecialchars($li['product_name']) ?></td>
                                                                <td><?= (int)$li['quantity'] ?></td>
                                                                <td><?= peso($li['unit_price']) ?></td>
                                                                <td><?= $li['discount_amount'] > 0 ? '-' . peso($li['discount_amount']) : '—' ?></td>
                                                                <td><?= peso($li['line_total']) ?></td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                        </tbody>
                                                    </table>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include __DIR__ . '/../ai-chatbot-widget.php'; ?>
<script src="/sidebar.js"></script>
<script src="/notif-bell.js"></script>
<script src="/../idle-timeout.js"></script>
<script>
// Click/Enter/Space a cashier row to reveal their individual receipts —
// same expand pattern as receipt-history.php's rows.
document.querySelectorAll('.cp-row').forEach((row) => {
    const toggle = () => {
        const detail = document.getElementById(row.dataset.target);
        if (!detail) return;
        const open = detail.style.display !== 'none';
        detail.style.display = open ? 'none' : 'table-row';
        row.setAttribute('aria-expanded', String(!open));
        row.classList.toggle('cp-row-open', !open);
    };
    row.addEventListener('click', toggle);
    row.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle(); }
    });
});

// Same expand pattern, one level deeper — click a receipt to reveal
// its own line items.
document.querySelectorAll('.cp-txn-row').forEach((row) => {
    const toggle = () => {
        const detail = document.getElementById(row.dataset.target);
        if (!detail) return;
        const open = detail.style.display !== 'none';
        detail.style.display = open ? 'none' : 'table-row';
        row.setAttribute('aria-expanded', String(!open));
        row.classList.toggle('cp-row-open', !open);
    };
    row.addEventListener('click', toggle);
    row.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle(); }
    });
});
</script>
</body>
</html>