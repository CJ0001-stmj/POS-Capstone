<?php
session_start();
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../shift-guard.php';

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

// session_start() emits its own Cache-Control header (governed by
// session.cache_limiter in php.ini) which on some hosts defaults to a
// cacheable value. Force it back to no-store so a browser/proxy never
// serves a stale copy of this page right after a checkout.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

// Guard: bounce anyone without a valid session back to the login screen.
if (empty($_SESSION['user_id']) || empty($_SESSION['user_email'])) {
    header('Location: /index.php');
    exit;
}

$userEmail = $_SESSION['user_email'];
$userRole  = $_SESSION['user_role'] ?? 'cashier';
$pdo = get_db_connection();

// Pull full_name fresh from the DB (not session) so the user-chip
// picks up name/role edits made via Edit Account without needing to
// log out and back in — session only stores email/role at login time.
$stmt = $pdo->prepare("SELECT full_name, role FROM users WHERE id = :id");
$stmt->execute([':id' => $_SESSION['user_id']]);
$userRow = $stmt->fetch();
$userFullName = $userRow ? ($userRow['full_name'] ?: null) : null;
if ($userRow) $userRole = $userRow['role'];
$displayName = $userFullName ?: explode('@', $userEmail)[0];
$initials    = strtoupper(substr($displayName, 0, 1));

function peso($n): string {
    return '₱' . number_format((float)$n, 0);
}

// Same "before the @" convention used across the app (topbar, POS
// receipt, etc) — show the cashier's username on receipts, not their
// raw email.
function cashier_username(?string $email): string {
    if (!$email) return '—';
    return explode('@', $email)[0];
}

// ---------------------------------------------------------------
// Filters
// ---------------------------------------------------------------
$startDateInput = trim((string)($_GET['start_date'] ?? ''));
$endDateInput   = trim((string)($_GET['end_date'] ?? ''));
$search        = trim((string)($_GET['search'] ?? ''));
$exactReceipt  = trim((string)($_GET['receipt'] ?? ''));
$productId     = isset($_GET['product']) ? (int)$_GET['product'] : 0;
$page          = max(1, (int)($_GET['page'] ?? 1));
$perPage       = 15;

$allowedStatuses = ['all' => 'All Statuses', 'completed' => 'Completed', 'modified' => 'Modified', 'voided' => 'Voided'];
$status = $_GET['status'] ?? 'all';
if (!array_key_exists($status, $allowedStatuses)) {
    $status = 'all';
}

// Landing here from a just-completed POS sale: never let the date range
// filter hide the receipt the cashier was just linked to.
if ($exactReceipt !== '') {
    $startDateInput = '';
    $endDateInput = '';
}

// Filtered-from-Stock-Monitoring banner needs the product name
$filteredProductName = null;
if ($productId > 0) {
    $stmt = $pdo->prepare("SELECT name FROM products WHERE id = :id");
    $stmt->execute(['id' => $productId]);
    $filteredProductName = $stmt->fetchColumn() ?: null;
    if ($filteredProductName === null) {
        $productId = 0; // ignore an invalid product id
    }
}

$now = new DateTime();
$fmt = 'Y-m-d H:i:s';

$startDt = $startDateInput !== '' ? DateTime::createFromFormat('Y-m-d', $startDateInput) : false;
$endDt   = $endDateInput !== '' ? DateTime::createFromFormat('Y-m-d', $endDateInput) : false;
// Bad input just gets dropped — same as leaving that box empty (open-ended).
if ($startDateInput !== '' && !$startDt) { $startDateInput = ''; }
if ($endDateInput !== '' && !$endDt) { $endDateInput = ''; }
if ($startDt && $endDt && $startDt > $endDt) {
    [$startDt, $endDt] = [$endDt, $startDt];
    [$startDateInput, $endDateInput] = [$endDateInput, $startDateInput];
}

$start = $startDt ? $startDt->setTime(0, 0, 0)->format($fmt) : '1970-01-01 00:00:00';
$end   = $endDt ? $endDt->setTime(23, 59, 59)->format($fmt) : (clone $now)->format($fmt);

// When filtering to voided receipts, "Today"/"7d"/"30d" should mean
// "voided in that window", not "sale originally created in that window" —
// otherwise a sale rung up yesterday but voided today would vanish from
// the Today filter. Same fix as dashboard.php's voided-today KPI.
$dateCol = ($status === 'voided') ? 's.voided_at' : 's.created_at';

// ---------------------------------------------------------------
// Build WHERE clause shared by the count query and the page query
// ---------------------------------------------------------------
$where  = "WHERE {$dateCol} >= :start AND {$dateCol} <= :end";
$params = ['start' => $start, 'end' => $end];

if ($exactReceipt !== '') {
    $where .= " AND s.receipt_no = :exact_receipt";
    $params['exact_receipt'] = $exactReceipt;
} elseif ($search !== '') {
    $where .= " AND s.receipt_no LIKE :search";
    $params['search'] = '%' . $search . '%';
}
if ($productId > 0) {
    $where .= " AND EXISTS (SELECT 1 FROM sale_items si WHERE si.sale_id = s.id AND si.product_id = :pid)";
    $params['pid'] = $productId;
}
if ($status !== 'all') {
    $where .= " AND s.status = :status";
    $params['status'] = $status;
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM sales s $where");
$countStmt->execute($params);
$totalReceipts = (int)$countStmt->fetchColumn();
$totalPages    = max(1, (int)ceil($totalReceipts / $perPage));
$page          = min($page, $totalPages);
$offset        = ($page - 1) * $perPage;

$sql = "SELECT s.id, s.receipt_no, s.cashier_id, s.cashier_email, s.created_at, s.item_count,
               s.subtotal, s.discount, s.promotion_name, s.vatable_sales, s.vat_amount, s.total, s.payment_method, s.status,
               s.void_reason, s.voided_at, vu.full_name AS voided_by_name,
               vau.full_name AS void_approved_by_name,
               s.modified_at, mu.full_name AS modified_by_name,
               cu.full_name AS cashier_full_name
        FROM sales s
        LEFT JOIN users vu ON vu.id = s.voided_by
        LEFT JOIN users vau ON vau.id = s.void_approved_by_id
        LEFT JOIN users mu ON mu.id = s.modified_by
        LEFT JOIN users cu ON cu.id = s.cashier_id
        $where
        ORDER BY {$dateCol} DESC
        LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$sales = $stmt->fetchAll();

// Pull line items for every receipt on this page in one query. product_id
// is needed (not just for display) so a voided/changed sale can be handed
// back to pos.php's cart to regenerate a corrected receipt.
$lineItemsBySale = [];
if (!empty($sales)) {
    $saleIds = array_column($sales, 'id');
    $in = implode(',', array_fill(0, count($saleIds), '?'));
    $stmt = $pdo->prepare(
        "SELECT sale_id, product_id, product_name, unit_price, quantity, line_total
         FROM sale_items
         WHERE sale_id IN ($in)
         ORDER BY id ASC"
    );
    $stmt->execute($saleIds);
    foreach ($stmt->fetchAll() as $row) {
        $lineItemsBySale[$row['sale_id']][] = $row;
    }
}

// Can this user void a given sale? Admin/manager - any sale. Cashier -
// only their own.
function can_void(array $sale, string $role, int $userId, string $userEmail): bool {
    // Any logged-in staff (cashier, manager, admin) can trigger a void.
    // A cashier's click still routes through the supervisor-approval
    // modal (see data-requires-supervisor on the button) — that's the
    // actual gate now, not receipt ownership.
    return $sale['status'] !== 'voided';
}

function build_query(array $overrides, array $current): string {
    $merged = array_merge($current, $overrides);
    $merged = array_filter($merged, fn($v) => $v !== '' && $v !== null && $v !== 0);
    return htmlspecialchars('receipt-history.php?' . http_build_query($merged));
}
$currentParams = ['start_date' => $startDateInput ?: null, 'end_date' => $endDateInput ?: null, 'search' => $search, 'product' => $productId ?: null, 'receipt' => $exactReceipt ?: null, 'status' => $status !== 'all' ? $status : null];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt History - RAM-YUM STORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="/dashboard.css">
    <link rel="stylesheet" href="/ai-chatbot.css">
    <link rel="stylesheet" href="/pos/receipt-history.css">
    <link rel="stylesheet" href="/../idle-timeout.css">
</head>
<body>
<div class="app-shell">

    <?php
    $__sidebarFile = (($_SESSION['user_role'] ?? '') === 'cashier') ? '/../sidebar-cashier.php' : '/../sidebar.php';
    include __DIR__ . '/' . $__sidebarFile;
    ?>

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
                    <h1>Receipt History</h1>
                    <p>Digital receipt directory — review exactly what each transaction purchased.</p>
                </div>
            </div>
            <div class="topbar-actions">
                <?php if (($_SESSION['user_role'] ?? '') !== 'cashier') include __DIR__ . '/../notif-bell.php'; ?>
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
            <?php if ($exactReceipt !== ''): ?>
            <div class="filter-banner">
                <span><i class="fa-solid fa-receipt"></i> Showing receipt <strong><?= htmlspecialchars($exactReceipt) ?></strong> from your last checkout</span>
                <a href="<?= build_query(['receipt' => null], $currentParams) ?>">Show all receipts <i class="fa-solid fa-xmark"></i></a>
            </div>
            <?php elseif ($filteredProductName !== null): ?>
            <div class="filter-banner">
                <span><i class="fa-solid fa-filter"></i> Showing receipts that include: <strong><?= htmlspecialchars($filteredProductName) ?></strong></span>
                <a href="<?= build_query(['product' => null], $currentParams) ?>">Clear <i class="fa-solid fa-xmark"></i></a>
            </div>
            <?php endif; ?>

            <p class="section-label">All Receipts</p>
            <div class="panel">
                <div class="panel-head">
                    <h3><i class="fa-solid fa-receipt"></i> <?= $totalReceipts ?> receipt<?= $totalReceipts === 1 ? '' : 's' ?> on record</h3>
                </div>

                <form method="get" class="filter-bar">
                    <?php if ($productId > 0): ?><input type="hidden" name="product" value="<?= $productId ?>"><?php endif; ?>
                    <input type="date" name="start_date" class="filter-select" value="<?= htmlspecialchars($startDateInput) ?>" max="<?= htmlspecialchars($now->format('Y-m-d')) ?>">
                    <input type="date" name="end_date" class="filter-select" value="<?= htmlspecialchars($endDateInput) ?>" max="<?= htmlspecialchars($now->format('Y-m-d')) ?>">
                    <select name="status" class="filter-select" onchange="this.form.submit()">
                        <?php foreach ($allowedStatuses as $val => $label): ?>
                        <option value="<?= htmlspecialchars($val) ?>" <?= $status === $val ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="search" class="filter-input" placeholder="Search receipt no…" value="<?= htmlspecialchars($search) ?>">
                    <button type="submit" class="action-btn"><i class="fa-solid fa-filter"></i> Apply</button>
                    <?php if ($search !== '' || $startDateInput !== '' || $endDateInput !== '' || $productId > 0 || $status !== 'all'): ?>
                    <a href="receipt-history.php" class="action-btn"><i class="fa-solid fa-xmark"></i> Reset</a>
                    <?php endif; ?>
                </form>

                <?php if (empty($sales)): ?>
                    <p class="empty-note">No receipts match this filter.</p>
                <?php else: ?>
                <table class="transactions-table receipt-table">
                    <thead>
                        <tr>
                            <th></th>
                            <th>Receipt No.</th>
                            <th>Date &amp; Time</th>
                            <th>Cashier</th>
                            <th>Items</th>
                            <th>Total</th>
                            <th>Payment</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($sales as $s): ?>
                        <tr class="receipt-row" data-target="receipt-<?= $s['id'] ?>" data-receipt="<?= htmlspecialchars($s['receipt_no']) ?>">
                            <td><i class="fa-solid fa-chevron-right receipt-caret"></i></td>
                            <td><strong><?= htmlspecialchars($s['receipt_no']) ?></strong></td>
                            <td><?= htmlspecialchars((new DateTime($s['created_at']))->format('M j, Y g:i A')) ?></td>
                            <td><?= htmlspecialchars($s['cashier_full_name'] ?: cashier_username($s['cashier_email'])) ?></td>
                            <td><?= (int)$s['item_count'] ?></td>
                            <td><?= peso($s['total']) ?></td>
                            <td><?= htmlspecialchars(ucfirst($s['payment_method'])) ?></td>
                            <?php
                                $statusBadgeClass = $s['status'] === 'voided' ? 'stock-critical' : ($s['status'] === 'modified' ? 'stock-low' : 'stock-ok');
                            ?>
                            <td><span class="stock-badge <?= $statusBadgeClass ?>"><?= ucfirst($s['status']) ?></span></td>
                        </tr>
                        <tr class="receipt-detail-row" id="receipt-<?= $s['id'] ?>" style="display:none;">
                            <td colspan="8">
                                <div class="receipt-detail">
                                    <div class="receipt-detail-lines">
                                        <?php foreach ($lineItemsBySale[$s['id']] ?? [] as $li): ?>
                                        <div class="receipt-line">
                                            <span><?= htmlspecialchars($li['product_name']) ?> &times; <?= (int)$li['quantity'] ?></span>
                                            <span><?= peso($li['line_total']) ?></span>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="receipt-detail-summary">
                                        <div><span>TIN</span><span>232-546-236-432</span></div>
                                        <div><span>BIR Permit No.</span><span>FP082024-214502931034</span></div>
                                        <div><span>Subtotal</span><span><?= peso($s['subtotal']) ?></span></div>
                                        <?php if ((float)$s['discount'] > 0): ?>
                                        <div><span>Discount<?= $s['promotion_name'] ? ' (' . htmlspecialchars($s['promotion_name']) . ')' : '' ?></span><span>-<?= peso($s['discount']) ?></span></div>
                                        <?php endif; ?>
                                        <div class="receipt-detail-total"><span>Total</span><span><?= peso($s['total']) ?></span></div>
                                        <div><span>VATable Sales</span><span><?= peso($s['vatable_sales']) ?></span></div>
                                        <div><span>VAT (12%)</span><span><?= peso($s['vat_amount']) ?></span></div>
                                    </div>

                                    <?php if ($s['status'] === 'voided'): ?>
                                    <div class="void-note">
                                        <i class="fa-solid fa-ban"></i>
                                        <span>
                                            Voided<?= $s['voided_by_name'] ? ' by ' . htmlspecialchars($s['voided_by_name']) : '' ?><?= $s['voided_at'] ? ' on ' . htmlspecialchars((new DateTime($s['voided_at']))->format('M j, Y g:i A')) : '' ?><?= $s['void_approved_by_name'] ? ', approved by ' . htmlspecialchars($s['void_approved_by_name']) : '' ?>
                                            <?php if ($s['void_reason']): ?> &mdash; "<?= htmlspecialchars($s['void_reason']) ?>"<?php endif; ?>
                                        </span>
                                    </div>
                                    <?php endif; ?>

                                    <?php if ($s['status'] === 'modified'): ?>
                                    <div class="void-note modified-note">
                                        <i class="fa-solid fa-rotate"></i>
                                        <span>
                                            Modified<?= $s['modified_by_name'] ? ' by ' . htmlspecialchars($s['modified_by_name']) : '' ?><?= $s['modified_at'] ? ' on ' . htmlspecialchars((new DateTime($s['modified_at']))->format('M j, Y g:i A')) : '' ?> via Recreate in POS.
                                        </span>
                                    </div>
                                    <?php endif; ?>

                                    <div class="receipt-detail-actions">
                                        <button type="button" class="action-btn recreate-btn"
                                                data-sale-id="<?= $s['id'] ?>"
                                                data-receipt="<?= htmlspecialchars($s['receipt_no']) ?>"
                                                data-items='<?= htmlspecialchars(json_encode(array_map(fn($li) => ['product_id' => (int)$li['product_id'], 'quantity' => (int)$li['quantity']], $lineItemsBySale[$s['id']] ?? []))) ?>'>
                                            <i class="fa-solid fa-rotate"></i> Recreate in POS
                                        </button>
                                        <?php if (can_void($s, $userRole, (int)$_SESSION['user_id'], $userEmail)): ?>
                                        <button type="button" class="action-btn void-btn" data-sale-id="<?= $s['id'] ?>" data-receipt="<?= htmlspecialchars($s['receipt_no']) ?>" data-requires-supervisor="<?= $userRole === 'cashier' ? '1' : '0' ?>">
                                            <i class="fa-solid fa-ban"></i> Void Receipt
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>

                <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="<?= build_query(['page' => $page - 1], $currentParams) ?>" class="action-btn"><i class="fa-solid fa-chevron-left"></i></a>
                    <?php endif; ?>
                    <span class="pagination-label">Page <?= $page ?> of <?= $totalPages ?></span>
                    <?php if ($page < $totalPages): ?>
                        <a href="<?= build_query(['page' => $page + 1], $currentParams) ?>" class="action-btn"><i class="fa-solid fa-chevron-right"></i></a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>

<div class="void-modal-overlay" id="supervisorModalOverlay">
    <div class="void-modal">
        <h3><i class="fa-solid fa-user-shield"></i> Supervisor Approval Needed</h3>
        <p class="void-modal-sub">Voiding a receipt needs a manager or admin to confirm. Have them enter their own login here.</p>
        <label for="supervisorPasswordInput">Manager/Admin password</label>
        <input type="password" id="supervisorPasswordInput" class="filter-input" autocomplete="off" placeholder="••••••••">
        <p class="void-modal-error" id="supervisorModalError" style="display:none;"></p>
        <div class="void-modal-actions">
            <button type="button" class="action-btn" id="supervisorModalCancel">Cancel</button>
            <button type="button" class="action-btn void-confirm-btn" id="supervisorModalConfirm"><i class="fa-solid fa-check"></i> Approve</button>
        </div>
    </div>
</div>

<div class="void-modal-overlay" id="voidModalOverlay">
    <div class="void-modal">
        <h3><i class="fa-solid fa-ban"></i> Void Receipt <span id="voidModalReceiptNo"></span></h3>
        <p class="void-modal-sub">Stock for every item on this receipt will be restored. This can't be undone — to fix the sale itself, void it then use <strong>Recreate in POS</strong>.</p>
        <label for="voidReasonInput">Reason</label>
        <select id="voidReasonSelect" class="filter-select">
            <option value="Customer canceled order">Customer canceled order</option>
            <option value="Customer wants to change items">Customer wants to change items</option>
            <option value="Wrong item/quantity rung up">Wrong item/quantity rung up</option>
            <option value="Duplicate transaction">Duplicate transaction</option>
            <option value="other">Other (specify below)</option>
        </select>
        <textarea id="voidReasonInput" rows="2" placeholder="Add detail if needed…"></textarea>
        <p class="void-modal-error" id="voidModalError" style="display:none;"></p>
        <div class="void-modal-actions">
            <button type="button" class="action-btn" id="voidModalCancel">Cancel</button>
            <button type="button" class="action-btn void-confirm-btn" id="voidModalConfirm"><i class="fa-solid fa-ban"></i> Void It</button>
        </div>
    </div>
</div>

<script>
window.RAMYUM_AUTO_OPEN_RECEIPT = <?= json_encode($exactReceipt !== '' ? $exactReceipt : null) ?>;
</script>
<?php include __DIR__ . '/../ai-chatbot-widget.php'; ?>

<script src="/sidebar.js"></script>
<script src="/notif-bell.js"></script>
<script src="/pos/receipt-history.js"></script>
<script src="/../idle-timeout.js"></script>
</body>
</html>