<?php
session_start();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
require_once __DIR__ . '/db.php';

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

// Guard: bounce anyone without a valid session back to the login screen.
if (empty($_SESSION['user_id']) || empty($_SESSION['user_email'])) {
    header('Location: /index.php');
    exit;
}

$userEmail = $_SESSION['user_email'];
$userRole  = $_SESSION['user_role'] ?? 'cashier';

$pdo = get_db_connection();

// Pull full_name fresh from DB every load — session only holds email/role
// from login time, so if an admin edits this user's name later (Audit &
// Access > User Access Control), the chip would keep showing the old
// email-prefix until re-login without this.
$nameStmt = $pdo->prepare("SELECT full_name FROM users WHERE id = :uid");
$nameStmt->execute([':uid' => $_SESSION['user_id']]);
$userFullName = $nameStmt->fetchColumn() ?: null;
$displayName  = $userFullName ?: explode('@', $userEmail)[0];
$initials     = strtoupper(substr($displayName, 0, 1));

// Heartbeat for the "Cashier active status" panel — see
// cashier-status-lib.php. Cheap UPDATE, one row, no-op if the
// last_seen migration hasn't been run yet.
try {
    $pdo->prepare('UPDATE users SET last_seen = NOW() WHERE id = :id')
        ->execute([':id' => $_SESSION['user_id']]);
} catch (Throwable $e) {
    // users.last_seen migration not run yet — cashier status just
    // falls back to login_audit until it is.
}

require_once __DIR__ . '/cashier-status-lib.php';

// ---------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------

function peso($n): string {
    return '₱' . number_format((float)$n, 0);
}

// ---------------------------------------------------------------
// Cashiers get a stripped-down shift dashboard instead of the full
// store-analytics view below: time in, role, live shift sales, and
// only the modules they use (POS, Purchase Requests, Orders). Renders
// and exits here so none of the manager/admin-only queries below run.
// ---------------------------------------------------------------
if ($userRole === 'cashier') {
    require __DIR__ . '/dashboard-cashier.php';
    exit;
}

/**
 * Total sales + profit (revenue minus each line's current product cost)
 * for completed sales within a date range.
 */
function sales_summary(PDO $pdo, string $start, string $end): array {
    $sql = "SELECT
                COALESCE(SUM(s.total), 0)               AS sales,
                COALESCE(SUM(ip.profit), 0)              AS profit,
                COALESCE(SUM(ip.cost), 0)                AS cost,
                COUNT(DISTINCT s.id)                     AS trans_count
            FROM sales s
            LEFT JOIN (
                SELECT si.sale_id,
                       SUM((si.unit_price - COALESCE(p.cost, 0)) * si.quantity) AS profit,
                       SUM(si.quantity * COALESCE(p.cost, 0)) AS cost
                FROM sale_items si
                LEFT JOIN products p ON p.id = si.product_id
                GROUP BY si.sale_id
            ) ip ON ip.sale_id = s.id
            WHERE s.status = 'completed'
              AND s.created_at BETWEEN :start AND :end";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['start' => $start, 'end' => $end]);
    return $stmt->fetch() ?: ['sales' => 0, 'profit' => 0, 'cost' => 0, 'trans_count' => 0];
}

function pct_trend(float $current, float $previous): array {
    if ($previous <= 0) {
        return $current > 0 ? ['label' => 'New', 'dir' => 'up'] : ['label' => '—', 'dir' => 'flat'];
    }
    $change = (($current - $previous) / $previous) * 100;
    if (abs($change) < 0.05) {
        return ['label' => '0.0%', 'dir' => 'flat'];
    }
    $dir = $change >= 0 ? 'up' : 'down';
    return ['label' => ($change >= 0 ? '+' : '') . number_format($change, 1) . '%', 'dir' => $dir];
}

// ---------------------------------------------------------------
// Date ranges
// ---------------------------------------------------------------
$now             = new DateTime();
$todayStart      = (clone $now)->setTime(0, 0, 0);
$todayEnd        = (clone $now)->setTime(23, 59, 59);
$yesterdayStart  = (clone $todayStart)->modify('-1 day');
$yesterdayEnd    = (clone $todayEnd)->modify('-1 day');

$monthStart      = (clone $now)->modify('first day of this month')->setTime(0, 0, 0);
$dayOfMonth      = (int)$now->format('j');
$lastMonthStart  = (clone $monthStart)->modify('-1 month');
$lastMonthMtdEnd = (clone $lastMonthStart)->modify('+' . ($dayOfMonth - 1) . ' days')->setTime(23, 59, 59);

$fmt = 'Y-m-d H:i:s';

$today     = sales_summary($pdo, $todayStart->format($fmt), $todayEnd->format($fmt));
$yesterday = sales_summary($pdo, $yesterdayStart->format($fmt), $yesterdayEnd->format($fmt));
$month     = sales_summary($pdo, $monthStart->format($fmt), $now->format($fmt));
$lastMonth = sales_summary($pdo, $lastMonthStart->format($fmt), $lastMonthMtdEnd->format($fmt));

$todaySalesTrend  = pct_trend((float)$today['sales'], (float)$yesterday['sales']);
$todayProfitTrend = pct_trend((float)$today['profit'], (float)$yesterday['profit']);
$todayCostTrend   = pct_trend((float)$today['cost'], (float)$yesterday['cost']);
$monthSalesTrend  = pct_trend((float)$month['sales'], (float)$lastMonth['sales']);
$monthProfitTrend = pct_trend((float)$month['profit'], (float)$lastMonth['profit']);

// Voided receipts today — count by voided_at (when the void actually
// happened, per receipt-history.php's void flow), not created_at, so a
// sale made yesterday but voided today still counts as "today".
$voidedStmt = $pdo->prepare(
    "SELECT COUNT(*) c FROM sales WHERE status = 'voided' AND voided_at BETWEEN :start AND :end"
);
$voidedStmt->execute(['start' => $todayStart->format($fmt), 'end' => $todayEnd->format($fmt)]);
$voidedReceiptsToday = (int) $voidedStmt->fetch()['c'];

$kpis = [
    ['icon' => 'fa-cash-register', 'label' => "Today's Sales",    'value' => peso($today['sales']),    'trend' => $todaySalesTrend['label'],  'dir' => $todaySalesTrend['dir'],  'card' => 'today-card',        'href' => '/spas/analytics.php'],
    ['icon' => 'fa-sack-dollar',   'label' => "Today's Profit",   'value' => peso($today['profit']),   'trend' => $todayProfitTrend['label'], 'dir' => $todayProfitTrend['dir'], 'card' => 'profit-card',       'href' => '/spas/analytics.php'],
    // cost trend inverted for coloring — a cost *increase* reads as 'down' (bad), same as a profit drop.
    ['icon' => 'fa-file-invoice-dollar', 'label' => "Cost of Goods Sold", 'value' => peso($today['cost']), 'trend' => $todayCostTrend['label'], 'dir' => $todayCostTrend['dir'] === 'up' ? 'down' : ($todayCostTrend['dir'] === 'down' ? 'up' : 'flat'), 'card' => 'today-cost-card', 'href' => '/spas/analytics.php'],
    // links straight to receipt-history.php, same as the voided KPI on analytics.php, instead of the generic analytics.php target.
    ['icon' => 'fa-ban',           'label' => 'Voided Receipts',  'value' => (string) $voidedReceiptsToday, 'trend' => 'Today',                     'dir' => 'flat',                   'card' => 'voided-card',       'href' => '/pos/receipt-history.php'],
    ['icon' => 'fa-calendar-days', 'label' => 'This Month Sales', 'value' => peso($month['sales']),    'trend' => $monthSalesTrend['label'],  'dir' => $monthSalesTrend['dir'],  'card' => 'month-card',        'href' => '/spas/analytics.php'],
    ['icon' => 'fa-coins',         'label' => 'This Month Profit','value' => peso($month['profit']),   'trend' => $monthProfitTrend['label'], 'dir' => $monthProfitTrend['dir'], 'card' => 'month-profit-card', 'href' => '/spas/analytics.php'],
];

// ---------------------------------------------------------------
// Sales analytics — last 7 days (zero-filled for days with no sales)
// ---------------------------------------------------------------
$chartStart = (clone $todayStart)->modify('-6 days');
$stmt = $pdo->prepare(
    "SELECT DATE(s.created_at) AS d,
            SUM(s.total) AS sales,
            SUM(ip.profit) AS profit
     FROM sales s
     LEFT JOIN (
         SELECT si.sale_id,
                SUM((si.unit_price - COALESCE(p.cost, 0)) * si.quantity) AS profit
         FROM sale_items si
         LEFT JOIN products p ON p.id = si.product_id
         GROUP BY si.sale_id
     ) ip ON ip.sale_id = s.id
     WHERE s.status = 'completed' AND s.created_at >= :start
     GROUP BY DATE(s.created_at)"
);
$stmt->execute(['start' => $chartStart->format($fmt)]);
$byDay = [];
foreach ($stmt->fetchAll() as $row) {
    $byDay[$row['d']] = $row;
}

$salesChart = ['labels' => [], 'sales' => [], 'profit' => []];
for ($i = 6; $i >= 0; $i--) {
    $d = (clone $todayStart)->modify("-$i days");
    $key = $d->format('Y-m-d');
    $salesChart['labels'][] = $d->format('M j');
    $salesChart['sales'][]  = isset($byDay[$key]) ? round((float)$byDay[$key]['sales'], 2) : 0;
    $salesChart['profit'][] = isset($byDay[$key]) ? round((float)$byDay[$key]['profit'], 2) : 0;
}

// ---------------------------------------------------------------
// Product performance ranking — top sellers by revenue (all completed
// sales on record), with a trend arrow from the last 7 vs. prior 7 days
// ---------------------------------------------------------------
$stmt = $pdo->query(
    "SELECT si.product_name AS name,
            SUM(si.quantity) AS units,
            SUM(si.line_total) AS revenue
     FROM sale_items si
     JOIN sales s ON s.id = si.sale_id
     WHERE s.status = 'completed'
     GROUP BY si.product_name
     ORDER BY revenue DESC
     LIMIT 5"
);
$topProducts = $stmt->fetchAll();

$prior7Start = (clone $chartStart)->modify('-7 days');
$stmt = $pdo->prepare(
    "SELECT si.product_name AS name,
            SUM(CASE WHEN s.created_at >= :recentStart1 THEN si.quantity ELSE 0 END) AS recent_units,
            SUM(CASE WHEN s.created_at < :recentStart2 THEN si.quantity ELSE 0 END)  AS prior_units
     FROM sale_items si
     JOIN sales s ON s.id = si.sale_id
     WHERE s.status = 'completed' AND s.created_at >= :priorStart
     GROUP BY si.product_name"
);
$stmt->execute([
    'recentStart1' => $chartStart->format($fmt),
    'recentStart2' => $chartStart->format($fmt),
    'priorStart'   => $prior7Start->format($fmt),
]);
$trendByProduct = [];
foreach ($stmt->fetchAll() as $row) {
    $trendByProduct[$row['name']] = $row;
}

$productRanking = [];
$rank = 1;
foreach ($topProducts as $p) {
    $t = $trendByProduct[$p['name']] ?? ['recent_units' => 0, 'prior_units' => 0];
    if ($t['recent_units'] > $t['prior_units']) {
        $dir = 'up';
    } elseif ($t['recent_units'] < $t['prior_units']) {
        $dir = 'down';
    } else {
        $dir = 'flat';
    }
    $productRanking[] = [
        'rank'    => $rank++,
        'name'    => $p['name'],
        'units'   => (int)$p['units'],
        'revenue' => peso($p['revenue']),
        'dir'     => $dir,
    ];
}

// ---------------------------------------------------------------
// Cashier / staff active status — see cashier-status-lib.php. The
// panel also polls cashier-status.php every 30s so it stays live
// without a full page reload (see dashboard.js).
// ---------------------------------------------------------------
$cashiers = build_cashier_status($pdo);

// ---------------------------------------------------------------
// Low-stock products, straight from the products table — status logic
// mirrors stock-monitoring.php's stock_status()/stock_status_label()
// exactly, so both pages classify a given product the same way.
// ---------------------------------------------------------------
function stock_status(int $qty, int $threshold): string {
    if ($qty <= 0) return 'out';
    if ($qty <= max(1, (int)round($threshold / 2))) return 'critical';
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

$stmt = $pdo->query(
    "SELECT name, stock_qty, low_stock_threshold
     FROM products
     WHERE is_active = 1 AND stock_qty <= low_stock_threshold
     ORDER BY stock_qty ASC"
);
$lowStock = [];
foreach ($stmt->fetchAll() as $row) {
    $status = stock_status((int)$row['stock_qty'], (int)$row['low_stock_threshold']);
    $lowStock[] = [
        'name'    => $row['name'],
        'stock'   => (int)$row['stock_qty'],
        'reorder' => (int)$row['low_stock_threshold'],
        'status'  => $status,
        'label'   => stock_status_label($status),
    ];
}

// ---------------------------------------------------------------
// Today's transactions
// ---------------------------------------------------------------
$stmt = $pdo->prepare(
    "SELECT s.receipt_no,
            s.created_at,
            s.total,
            GROUP_CONCAT(CONCAT(si.product_name, ' x', si.quantity) SEPARATOR ', ') AS items,
            SUM((si.unit_price - COALESCE(p.cost, 0)) * si.quantity) AS profit
     FROM sales s
     JOIN sale_items si ON si.sale_id = s.id
     LEFT JOIN products p ON p.id = si.product_id
     WHERE s.created_at BETWEEN :start AND :end AND s.status = 'completed'
     GROUP BY s.id
     ORDER BY s.created_at DESC"
);
$stmt->execute(['start' => $todayStart->format($fmt), 'end' => $todayEnd->format($fmt)]);
$transactions = [];
foreach ($stmt->fetchAll() as $row) {
    $transactions[] = [
        'id'      => $row['receipt_no'],
        'time'    => (new DateTime($row['created_at']))->format('M j, Y g:i A'),
        'items'   => $row['items'],
        'amount'  => peso($row['total']),
        'profit'  => peso($row['profit']),
    ];
}

// ---------------------------------------------------------------
// This admin/manager's own restock requests, grouped into batches
// same as restock.php's "My Requests" tab — glance view here, full
// history lives on /pr/restock.php.
// ---------------------------------------------------------------
$RESTOCK_STEPS = ['requested' => 0, 'reviewed' => 1, 'sent_to_supplier' => 2, 'delivered' => 3];
$RESTOCK_LABELS = [
    'requested'        => 'Requested',
    'reviewed'         => 'Reviewed',
    'sent_to_supplier' => 'Sent to Supplier',
    'delivered'        => 'Delivered',
];
if (!function_exists('batch_overall_stage')) {
    function batch_overall_stage(array $items, array $steps): string {
        $activeSteps = [];
        foreach ($items as $it) {
            if ($it['stage'] === 'declined') continue;
            $activeSteps[] = $steps[$it['stage']] ?? 0;
        }
        if (empty($activeSteps)) return 'declined';
        $minStep = min($activeSteps);
        return array_search($minStep, $steps, true) ?: 'requested';
    }
}
if (!function_exists('progress_bar_html')) {
    function progress_bar_html(string $stage, array $steps, array $labels): string {
        if ($stage === 'declined') {
            return '<div class="restock-progress declined"><i class="fa-solid fa-circle-xmark"></i> Declined</div>';
        }
        $current = $steps[$stage] ?? 0;
        $html = '<div class="restock-progress" role="progressbar" aria-valuenow="' . $current
              . '" aria-valuemin="0" aria-valuemax="' . (count($steps) - 1) . '">';
        $i = 0;
        foreach ($labels as $key => $label) {
            $state = $i < $current ? 'done' : ($i === $current ? 'active' : 'pending');
            $html .= '<div class="restock-step ' . $state . '">'
                   . '<span class="restock-dot"></span><span class="restock-step-label">' . htmlspecialchars($label) . '</span>'
                   . '</div>';
            if ($i < count($labels) - 1) {
                $fillClass = $i < $current ? 'filled' : '';
                $html .= '<span class="restock-line ' . $fillClass . '"></span>';
            }
            $i++;
        }
        $html .= '</div>';
        return $html;
    }
}

$stmt = $pdo->prepare(
    "SELECT pr.id, pr.batch_id, pr.quantity_requested, pr.stage, pr.decline_reason, pr.created_at,
            p.name AS product_name
     FROM purchase_requests pr
     LEFT JOIN products p ON p.id = pr.product_id
     WHERE pr.requested_by_id = :uid AND pr.product_id IS NOT NULL
     ORDER BY pr.created_at DESC
     LIMIT 30"
);
$stmt->execute([':uid' => $_SESSION['user_id']]);
$myRestockBatches = [];
foreach ($stmt->fetchAll() as $r) {
    $bid = $r['batch_id'] ?: ('legacy-' . $r['id']);
    if (!isset($myRestockBatches[$bid])) $myRestockBatches[$bid] = [];
    $myRestockBatches[$bid][] = $r;
}
$myRestockBatches = array_slice($myRestockBatches, 0, 5, true); // dashboard = glance only

$modules = [
    ['icon' => 'fa-cash-register', 'title' => 'Point of Sale & Transactions',    'href' => '/pos/pos.php'],
    ['icon' => 'fa-dolly',         'title' => 'Purchase Request Management',     'href' => '/pr/restock.php'],
    ['icon' => 'fa-bowl-food',     'title' => 'Customer Order & Reservation',    'href' => '/orm/orders.php'],
    ['icon' => 'fa-chart-line',    'title' => 'Sales & Profitability Analytics', 'href' => '/spas/analytics.php'],
    ['icon' => 'fa-wand-magic-sparkles', 'title' => 'AI Dashboard',              'href' => '/ai-dashboard.php'],
    ['icon' => 'fa-tags',          'title' => 'Promotions & Campaign Manager',   'href' => '/prm/promotions.php'],
    ['icon' => 'fa-user-shield',   'title' => 'Audit, Compliance & User Access', 'href' => '/aac/audit-overview.php'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - RAM-YUM STORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="/dashboard.css">
    <link rel="stylesheet" href="/ai-chatbot.css">
    <link rel="stylesheet" href="/idle-timeout.css">
    <link rel="stylesheet" href="/pr/restock.css">
</head>
<body>
<div class="app-shell">

    <?php include __DIR__ . '/sidebar.php'; ?>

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
                    <h1>Welcome back 🍜</h1>
                    <p id="current-date">Here's what's happening across the store today.</p>
                </div>
            </div>
            <div class="topbar-actions">
                <?php include __DIR__ . '/notif-bell.php'; ?>
                <div class="user-chip">
                    <div class="avatar"><?= htmlspecialchars($initials) ?></div>
                    <div class="who">
                        <strong><?= htmlspecialchars($displayName) ?></strong>
                        <span><?= htmlspecialchars(ucfirst($userRole)) ?></span>
                    </div>
                    <a href="/logout.php" class="logout-link" title="Log out"><i class="fa-solid fa-right-from-bracket"></i></a>
                </div>
            </div>
        </header>

        <main class="content">
            <p class="section-label">Today at a glance</p>
            <div class="kpi-strip">
                <?php foreach ($kpis as $k): ?>
                <div class="kpi-card stat-card clickable-card <?= $k['card'] ?>" data-href="<?= htmlspecialchars($k['href']) ?>" tabindex="0" role="link" aria-label="<?= htmlspecialchars($k['label']) ?> — <?= $k['card'] === 'voided-card' ? 'go to Receipt History' : 'go to Sales Analytics' ?>">
                    <div class="kpi-top">
                        <div class="kpi-icon"><i class="fa-solid <?= $k['icon'] ?>"></i></div>
                        <span class="kpi-trend <?= $k['dir'] ?>"><?= htmlspecialchars($k['trend']) ?></span>
                    </div>
                    <div class="kpi-value stat-value"><?= htmlspecialchars($k['value']) ?></div>
                    <div class="kpi-label">
                        <?= htmlspecialchars($k['label']) ?>
                        <?php if ($k['card'] === 'today-card'): ?>
                            &middot; <span id="profit-margin">calculating…</span>
                        <?php elseif ($k['card'] === 'month-card'): ?>
                            &middot; <span id="month-margin">calculating…</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <p class="section-label">Sales analytics</p>
            <div class="panel chart-panel">
                <div class="panel-head">
                    <h3><i class="fa-solid fa-chart-line"></i> Sales &amp; profit — last 7 days</h3>
                    <div class="chart-legend">
                        <span><i class="dot dot-sales"></i> Sales</span>
                        <span><i class="dot dot-profit"></i> Profit (dashed)</span>
                    </div>
                </div>
                <div class="chart-wrap">
                    <canvas id="salesChart" role="img"
                        aria-label="Line chart of daily sales and profit for the last 7 days, from <?= htmlspecialchars($salesChart['labels'][0]) ?> to <?= htmlspecialchars($salesChart['labels'][6]) ?>"
                    ><?php foreach ($salesChart['labels'] as $i => $lbl): ?><?= htmlspecialchars($lbl) ?>: <?= peso($salesChart['sales'][$i]) ?> sales, <?= peso($salesChart['profit'][$i]) ?> profit. <?php endforeach; ?></canvas>
                </div>
            </div>

            <p class="section-label">AI insights</p>
            <div class="panel ai-teaser-panel clickable-card" data-href="/ai-dashboard.php" tabindex="0" role="link" aria-label="AI insights — go to AI Dashboard">
                <div class="panel-head">
                    <h3><i class="fa-solid fa-wand-magic-sparkles"></i> AI insights <span class="ai-badge">Gemini 3.5 Flash</span></h3>
                    <span class="notif-view-all">Open AI Dashboard <i class="fa-solid fa-arrow-right"></i></span>
                </div>
                <p class="empty-note">Product status, sales performance read, and a 7-day forecast.</p>
            </div>

            <div class="panel-row">
                <div class="panel clickable-card" data-href="/spas/analytics.php" tabindex="0" role="link" aria-label="Product performance ranking — go to Sales Analytics">
                    <div class="panel-head">
                        <h3><i class="fa-solid fa-ranking-star"></i> Product performance ranking</h3>
                    </div>
                    <?php if (empty($productRanking)): ?>
                        <p class="empty-note">No completed sales on record yet.</p>
                    <?php else: ?>
                    <table class="ranking-table">
                        <thead>
                            <tr><th>#</th><th>Product</th><th>Units</th><th>Revenue</th><th></th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($productRanking as $p): ?>
                            <tr>
                                <td class="rank-cell">
                                    <span class="rank-badge rank-<?= $p['rank'] <= 3 ? $p['rank'] : 'other' ?>"><?= $p['rank'] ?></span>
                                </td>
                                <td><?= htmlspecialchars($p['name']) ?></td>
                                <td><?= (int)$p['units'] ?></td>
                                <td><?= htmlspecialchars($p['revenue']) ?></td>
                                <td>
                                    <?php if ($p['dir'] === 'up'): ?>
                                        <i class="fa-solid fa-arrow-trend-up trend-up"></i>
                                    <?php elseif ($p['dir'] === 'down'): ?>
                                        <i class="fa-solid fa-arrow-trend-down trend-down"></i>
                                    <?php else: ?>
                                        <i class="fa-solid fa-minus trend-flat"></i>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>

                <div class="panel clickable-card" data-href="/aac/audit-overview.php" tabindex="0" role="link" aria-label="Cashier active status — go to Audit &amp; Access" id="cashierStatusCard">
                    <div class="panel-head">
                        <h3><i class="fa-solid fa-user-clock"></i> Cashier active status <span class="live-dot" title="Refreshes automatically"></span></h3>
                    </div>
                    <?php if (empty($cashiers)): ?>
                        <p class="empty-note" id="cashierStatusEmpty">No staff logins recorded yet.</p>
                    <?php else: ?>
                    <ul class="cashier-list" id="cashierStatusList">
                        <?php foreach ($cashiers as $c): ?>
                        <li>
                            <span class="cashier-avatar"><?= htmlspecialchars(strtoupper(substr($c['name'], 0, 1))) ?></span>
                            <div class="cashier-info">
                                <strong><?= htmlspecialchars($c['name']) ?></strong>
                                <span><?= htmlspecialchars($c['role']) ?></span>
                            </div>
                            <div class="cashier-status">
                                <span class="status-dot status-<?= $c['status'] ?>"></span>
                                <span class="status-text"><?= ucfirst($c['status']) ?></span>
                                <small><?= htmlspecialchars($c['note']) ?></small>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                </div>

                <div class="panel clickable-card" data-href="/pos/stock-monitoring.php" tabindex="0" role="link" aria-label="Low-stock products — go to Stock Monitoring">
                    <div class="panel-head">
                        <h3><i class="fa-solid fa-box-open"></i> Low-stock products</h3>
                    </div>
                    <?php if (empty($lowStock)): ?>
                        <p class="empty-note">Nothing below its reorder threshold right now.</p>
                    <?php else: ?>
                    <table class="low-stock-table">
                        <thead>
                            <tr><th>Product</th><th>Stock</th><th>Reorder at</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($lowStock as $ls): ?>
                            <tr>
                                <td><?= htmlspecialchars($ls['name']) ?></td>
                                <td><?= (int)$ls['stock'] ?></td>
                                <td><?= (int)$ls['reorder'] ?></td>
                                <td><span class="stock-badge stock-<?= $ls['status'] ?>"><?= htmlspecialchars($ls['label']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            </div>

            <p class="section-label">Your restock requests</p>
            <div class="panel">
                <div class="panel-head">
                    <h3><i class="fa-solid fa-dolly"></i> Your restock requests</h3>
                    <a href="/pr/restock.php" class="notif-view-all">View all <i class="fa-solid fa-arrow-right"></i></a>
                </div>
                <div class="restock-list" id="myRequestsList">
                    <?php if (empty($myRestockBatches)): ?>
                        <p class="empty-note">You haven't raised any restock requests yet.</p>
                    <?php else: ?>
                        <?php foreach ($myRestockBatches as $bid => $items): ?>
                            <?php
                                $overallStage = batch_overall_stage($items, $RESTOCK_STEPS);
                                $declinedCount = count(array_filter($items, fn($it) => $it['stage'] === 'declined'));
                                $firstFiled = $items[0]['created_at'];
                            ?>
                            <div class="restock-batch-card" data-batch-id="<?= htmlspecialchars($bid) ?>">
                                <button type="button" class="restock-batch-header restock-batch-toggle collapsed">
                                    <div class="restock-batch-meta">
                                        <strong><i class="fa-solid fa-chevron-down restock-batch-chevron"></i> <?= count($items) ?> item<?= count($items) === 1 ? '' : 's' ?> requested</strong>
                                        <span>Filed <?= htmlspecialchars(date('M j, g:i A', strtotime($firstFiled))) ?>
                                            <?php if ($declinedCount > 0): ?>
                                                &middot; <span class="restock-decline-note"><?= $declinedCount ?> item<?= $declinedCount === 1 ? '' : 's' ?> declined</span>
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                    <?= progress_bar_html($overallStage, $RESTOCK_STEPS, $RESTOCK_LABELS) ?>
                                </button>
                                <div class="restock-batch-items collapsed">
                                    <?php foreach ($items as $r): ?>
                                        <div class="restock-batch-item" data-request-id="<?= (int)$r['id'] ?>" data-stage="<?= htmlspecialchars($r['stage']) ?>">
                                            <span class="restock-batch-item-name"><?= htmlspecialchars($r['product_name'] ?? 'Unknown product') ?></span>
                                            <span class="restock-batch-item-qty">Qty <?= (int)$r['quantity_requested'] ?></span>
                                            <span class="restock-stage-badge stage-<?= htmlspecialchars($r['stage']) ?>">
                                                <?= htmlspecialchars($RESTOCK_LABELS[$r['stage']] ?? ucfirst($r['stage'])) ?>
                                            </span>
                                            <?php if ($r['stage'] === 'declined' && $r['decline_reason']): ?>
                                                <span class="restock-decline-note"><?= htmlspecialchars($r['decline_reason']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <p class="section-label">Daily transactions</p>
            <div class="panel">
                <div class="panel-head">
                    <h3><i class="fa-solid fa-receipt"></i> Today's transactions</h3>
                    <div class="panel-actions">
                        <button class="action-btn" title="Export CSV"><i class="fa-solid fa-file-export"></i> Export</button>
                        <button class="action-btn" title="Print"><i class="fa-solid fa-print"></i> Print</button>
                        <button class="action-btn" title="Settings"><i class="fa-solid fa-gear"></i> Settings</button>
                    </div>
                </div>
                <table class="transactions-table">
                    <thead>
                        <tr><th>Transaction ID</th><th>Date &amp; Time</th><th>Items</th><th>Total Amount</th><th>Profit</th></tr>
                    </thead>
                    <tbody>
                    <?php if (empty($transactions)): ?>
                        <tr class="empty-row"><td colspan="5">No transactions recorded yet today.</td></tr>
                    <?php else: foreach ($transactions as $t): ?>
                        <tr>
                            <td><?= htmlspecialchars($t['id']) ?></td>
                            <td><?= htmlspecialchars($t['time']) ?></td>
                            <td><?= htmlspecialchars($t['items']) ?></td>
                            <td><?= htmlspecialchars($t['amount']) ?></td>
                            <td><?= htmlspecialchars($t['profit']) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

            <p class="section-label">Store management modules</p>
            <div class="module-grid-compact">
                <?php foreach ($modules as $m): ?>
                <a class="module-chip" href="<?= htmlspecialchars($m['href']) ?>">
                    <span class="module-chip-icon"><i class="fa-solid <?= $m['icon'] ?>"></i></span>
                    <span><?= htmlspecialchars($m['title']) ?></span>
                    <i class="fa-solid fa-arrow-right"></i>
                </a>
                <?php endforeach; ?>
            </div>
        </main>
    </div>
</div>

<script>
window.SALES_CHART_DATA = <?= json_encode($salesChart, JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<?php include __DIR__ . '/ai-chatbot-widget.php'; ?>

<script src="/dashboard.js"></script>
<script src="/notif-bell.js"></script>
<script src="/idle-timeout.js"></script>
<script src="/sidebar.js"></script>
</body>
</html>