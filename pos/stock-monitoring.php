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

// ---------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------

function peso($n): string {
    return '₱' . number_format((float)$n, 0);
}

/**
 * Stock status for a product row (mirrors the low-stock logic already
 * used on the main dashboard, plus an explicit "out" state).
 */
function stock_status(int $qty, int $threshold): string {
    if ($qty <= 0) return 'out';
    if ($qty <= 200) return 'critical';
    if ($qty <= $threshold) return 'low';
    return 'ok';
}

function stock_status_label(string $status): string {
    return match ($status) {
        'out'      => 'Out of Stock',
        'critical' => 'Critical',
        'low'      => 'Low Stock',
        default    => 'In Stock',
    };
}

// ---------------------------------------------------------------
// Filters (period + product name search) — read from GET, all optional
// ---------------------------------------------------------------
$startDateInput = trim((string)($_GET['start_date'] ?? ''));
$endDateInput   = trim((string)($_GET['end_date'] ?? ''));
$q = trim((string)($_GET['q'] ?? ''));

$now  = new DateTime();
$fmt  = 'Y-m-d H:i:s';

$startDt = $startDateInput !== '' ? DateTime::createFromFormat('Y-m-d', $startDateInput) : false;
$endDt   = $endDateInput !== '' ? DateTime::createFromFormat('Y-m-d', $endDateInput) : false;
if ($startDateInput !== '' && !$startDt) { $startDateInput = ''; }
if ($endDateInput !== '' && !$endDt) { $endDateInput = ''; }
if ($startDt && $endDt && $startDt > $endDt) {
    [$startDt, $endDt] = [$endDt, $startDt];
    [$startDateInput, $endDateInput] = [$endDateInput, $startDateInput];
}

// No date picked at all yet — default to last 30 days, same window
// this page used to open with.
$defaultStartDate = (clone $now)->modify('-29 days')->format('Y-m-d');
$defaultEndDate   = $now->format('Y-m-d');
if (!$startDt && !$endDt) {
    $startDateInput = $defaultStartDate;
    $endDateInput = $defaultEndDate;
    $startDt = DateTime::createFromFormat('Y-m-d', $defaultStartDate);
    $endDt = clone $now;
}

$start = $startDt ? $startDt->setTime(0, 0, 0)->format($fmt) : '1970-01-01 00:00:00';
$end   = $endDt ? $endDt->setTime(23, 59, 59)->format($fmt) : (clone $now)->format($fmt);

// ---------------------------------------------------------------
// Purchased Products Overview — every active product, with units sold
// / revenue in the selected period pulled from completed POS sales
// (New Transaction) and receipts (sales/sale_items). Products with no
// sales in the period still show up with 0s so stock can be judged
// against real, current inventory.
// ---------------------------------------------------------------
$sql = "SELECT
            p.id, p.name, p.sku, p.stock_qty, p.low_stock_threshold, p.price, p.expiry_date,
            c.name AS category,
            COALESCE(sold.units, 0)      AS units_sold,
            COALESCE(sold.revenue, 0)    AS revenue,
            sold.last_sold
        FROM products p
        JOIN categories c ON c.id = p.category_id
        LEFT JOIN (
            SELECT si.product_id,
                   SUM(si.quantity)   AS units,
                   SUM(si.line_total) AS revenue,
                   MAX(s.created_at)  AS last_sold
            FROM sale_items si
            JOIN sales s ON s.id = si.sale_id
            WHERE s.status = 'completed' AND s.created_at >= :start AND s.created_at <= :end
            GROUP BY si.product_id
        ) sold ON sold.product_id = p.id
        WHERE p.is_active = 1" . ($q !== '' ? " AND p.name LIKE :q" : "") . "
        ORDER BY units_sold DESC, p.name ASC";
$stmt = $pdo->prepare($sql);
$params = ['start' => $start, 'end' => $end];
if ($q !== '') {
    $params['q'] = '%' . $q . '%';
}
$stmt->execute($params);

function expiry_status(?string $expiryDate): array {
    if (!$expiryDate) return ['label' => '—', 'class' => ''];
    $daysLeft = (int) floor((strtotime($expiryDate) - strtotime('today')) / 86400);
    $label = date('M j, Y', strtotime($expiryDate));
    if ($daysLeft <= 14)      $class = 'stock-critical';
    elseif ($daysLeft <= 30)  $class = 'stock-low';
    else                      $class = 'stock-ok';
    return ['label' => $label, 'class' => $class];
}

$productRows = [];
$totalUnitsSold = 0;
$lowStockCount = 0;
$outOfStockCount = 0;

foreach ($stmt->fetchAll() as $row) {
    $status = stock_status((int)$row['stock_qty'], (int)$row['low_stock_threshold']);
    if ($status === 'low' || $status === 'critical') $lowStockCount++;
    if ($status === 'out') $outOfStockCount++;
    $totalUnitsSold += (int)$row['units_sold'];

    $productRows[] = [
        'id'         => (int)$row['id'],
        'name'       => $row['name'],
        'sku'        => $row['sku'],
        'category'   => $row['category'],
        'units_sold' => (int)$row['units_sold'],
        'revenue'    => peso($row['revenue']),
        'stock'      => (int)$row['stock_qty'],
        'reorder'    => (int)$row['low_stock_threshold'],
        'status'     => $status,
        'last_sold'  => $row['last_sold'] ? (new DateTime($row['last_sold']))->format('M j, Y g:i A') : '—',
        'expiry'     => expiry_status($row['expiry_date']),
    ];
}

$totalActiveProducts = count($productRows);

// ---------------------------------------------------------------
// Pagination — KPIs above stay computed off the FULL $productRows
// (already done); only the table display gets sliced, same pattern
// as receipt-history.php.
// ---------------------------------------------------------------
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$totalPages = max(1, (int)ceil(count($productRows) / $perPage));
$page    = min($page, $totalPages);
$pagedRows = array_slice($productRows, ($page - 1) * $perPage, $perPage);

function build_query(array $overrides, array $current): string {
    $merged = array_merge($current, $overrides);
    $merged = array_filter($merged, fn($v) => $v !== '' && $v !== null && $v !== 0);
    return htmlspecialchars('stock-monitoring.php?' . http_build_query($merged));
}
$currentParams = ['start_date' => $startDateInput ?: null, 'end_date' => $endDateInput ?: null, 'q' => $q ?: null];

// ---------------------------------------------------------------
// Recent restocks — from the stock_movements audit trail
// ---------------------------------------------------------------
$stmt = $pdo->query(
    "SELECT sm.change_qty, sm.created_at, p.name
     FROM stock_movements sm
     JOIN products p ON p.id = sm.product_id
     WHERE sm.reason = 'restock'
     ORDER BY sm.created_at DESC
     LIMIT 8"
);
$recentRestocks = [];
foreach ($stmt->fetchAll() as $row) {
    $recentRestocks[] = [
        'name'    => $row['name'],
        'qty'     => (int)$row['change_qty'],
        'created' => (new DateTime($row['created_at']))->format('M j, Y g:i A'),
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Monitoring - RAM-YUM STORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="/dashboard.css">
    <link rel="stylesheet" href="/ai-chatbot.css">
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
                    <h1>Stock Monitoring</h1>
                    <p>Purchased products, pulled from completed POS transactions &amp; receipts.</p>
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
            <p class="section-label">Overview</p>
            <div class="kpi-strip">
                <div class="kpi-card stat-card">
                    <div class="kpi-top">
                        <div class="kpi-icon"><i class="fa-solid fa-boxes-stacked"></i></div>
                    </div>
                    <div class="kpi-value stat-value"><?= $totalActiveProducts ?></div>
                    <div class="kpi-label">Active Products</div>
                </div>
                <div class="kpi-card stat-card">
                    <div class="kpi-top">
                        <div class="kpi-icon"><i class="fa-solid fa-cart-shopping"></i></div>
                    </div>
                    <div class="kpi-value stat-value"><?= $totalUnitsSold ?></div>
                    <div class="kpi-label">Units Sold (<?= htmlspecialchars($startDt->format('M j')) ?> &ndash; <?= htmlspecialchars($endDt->format('M j, Y')) ?>)</div>
                </div>
                <div class="kpi-card stat-card">
                    <div class="kpi-top">
                        <div class="kpi-icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
                    </div>
                    <div class="kpi-value stat-value"><?= $lowStockCount ?></div>
                    <div class="kpi-label">Low / Critical Stock</div>
                </div>
                <div class="kpi-card stat-card">
                    <div class="kpi-top">
                        <div class="kpi-icon"><i class="fa-solid fa-ban"></i></div>
                    </div>
                    <div class="kpi-value stat-value"><?= $outOfStockCount ?></div>
                    <div class="kpi-label">Out of Stock</div>
                </div>
            </div>

            <p class="section-label">Purchased Products Overview</p>
            <div class="panel">
                <div class="panel-head">
                    <h3><i class="fa-solid fa-receipt"></i> Sold via New Transaction (POS)</h3>
                </div>
                <form method="get" class="filter-bar">
                    <input type="date" name="start_date" class="filter-select" value="<?= htmlspecialchars($startDateInput) ?>" max="<?= htmlspecialchars($now->format('Y-m-d')) ?>">
                    <input type="date" name="end_date" class="filter-select" value="<?= htmlspecialchars($endDateInput) ?>" max="<?= htmlspecialchars($now->format('Y-m-d')) ?>">
                    <input type="text" name="q" class="filter-input" placeholder="Search product name…" value="<?= htmlspecialchars($q) ?>">
                    <button type="submit" class="action-btn"><i class="fa-solid fa-filter"></i> Apply</button>
                    <?php if ($q !== '' || $startDateInput !== $defaultStartDate || $endDateInput !== $defaultEndDate): ?>
                    <a href="stock-monitoring.php" class="action-btn"><i class="fa-solid fa-xmark"></i> Reset</a>
                    <?php endif; ?>
                </form>

                <?php if (empty($productRows)): ?>
                    <p class="empty-note">No products match this filter.</p>
                <?php else: ?>
                <table class="ranking-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Units Sold</th>
                            <th>Revenue</th>
                            <th>Current Stock</th>
                            <th>Reorder At</th>
                            <th>Expiration Date</th>
                            <th>Status</th>
                            <th>Last Sold</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($pagedRows as $p): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($p['name']) ?></strong><br><small style="color:var(--ram-muted);"><?= htmlspecialchars($p['sku']) ?></small></td>
                            <td><?= htmlspecialchars($p['category']) ?></td>
                            <td><?= $p['units_sold'] ?></td>
                            <td><?= htmlspecialchars($p['revenue']) ?></td>
                            <td><?= $p['stock'] ?></td>
                            <td><?= $p['reorder'] ?></td>
                            <td>
                                <?php if ($p['expiry']['class']): ?>
                                    <span class="stock-badge <?= $p['expiry']['class'] ?>"><?= htmlspecialchars($p['expiry']['label']) ?></span>
                                <?php else: ?>
                                    <?= htmlspecialchars($p['expiry']['label']) ?>
                                <?php endif; ?>
                            </td>
                            <td><span class="stock-badge stock-<?= $p['status'] ?>"><?= stock_status_label($p['status']) ?></span></td>
                            <td><?= htmlspecialchars($p['last_sold']) ?></td>
                            <td><a class="table-link" href="receipt-history.php?product=<?= $p['id'] ?>" title="View receipts containing this product"><i class="fa-solid fa-clock-rotate-left"></i> Receipts</a></td>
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

            <p class="section-label">Recent Restocks</p>
            <div class="panel">
                <div class="panel-head">
                    <h3><i class="fa-solid fa-dolly"></i> Latest inventory replenishments</h3>
                </div>
                <?php if (empty($recentRestocks)): ?>
                    <p class="empty-note">No restocks recorded yet.</p>
                <?php else: ?>
                <table class="low-stock-table">
                    <thead>
                        <tr><th>Product</th><th>Quantity Added</th><th>Date</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recentRestocks as $r): ?>
                        <tr>
                            <td><?= htmlspecialchars($r['name']) ?></td>
                            <td>+<?= $r['qty'] ?></td>
                            <td><?= htmlspecialchars($r['created']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>

<?php include __DIR__ . '/../ai-chatbot-widget.php'; ?>

<script src="/sidebar.js"></script>
<script src="/notif-bell.js"></script>
<script src="/../idle-timeout.js"></script>
</body>
</html>