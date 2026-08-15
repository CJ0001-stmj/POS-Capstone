<?php
/**
 * Purchase Requests > Analytics — manager/admin only.
 * Monitors status of every restock/purchase-request transaction: stage
 * breakdown, value moving through the pipeline, decline rate, average
 * time-to-deliver, and a filterable table of every transaction.
 *
 * Sibling sub-modules under Purchase Requests:
 *   restock.php          — raise requests (requester-facing)
 *   restock-review.php   — advance/decline queue (reviewer-facing)
 *   restock-analytics.php — this page (monitoring/reporting)
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    header('Location: /index.php');
    exit;
}

$SESSION_IDLE_LIMIT = 600;
if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > $SESSION_IDLE_LIMIT) {
    $_SESSION = [];
    session_destroy();
    header('Location: /index.php?timeout=1');
    exit;
}
$_SESSION['last_activity'] = time();

$userRole = $userRole ?? ($_SESSION['user_role'] ?? 'cashier');
if (!in_array($userRole, ['admin', 'manager'], true)) {
    http_response_code(403);
    exit('Managers/admins only.');
}
if (!isset($pdo) || !($pdo instanceof PDO)) {
    require_once __DIR__ . '/../db.php';
    $pdo = get_db_connection();
}
if (!function_exists('peso')) {
    function peso($n): string { return '₱' . number_format((float)$n, 0); }
}

$userEmail = $userEmail ?? ($_SESSION['user_email'] ?? '');
$initials  = $initials  ?? (isset($userEmail[0]) ? strtoupper(substr($userEmail, 0, 1)) : '');

$STAGE_LABELS = [
    'requested'        => 'Requested',
    'reviewed'         => 'Reviewed',
    'sent_to_supplier' => 'Sent to Supplier',
    'delivered'        => 'Delivered',
    'declined'         => 'Declined',
];

// ---------------------------------------------------------------
// Filters — range / status / requester, same pattern as receipt-history.php
// ---------------------------------------------------------------
$allowedRanges = ['7d' => 'Last 7 Days', '30d' => 'Last 30 Days', '90d' => 'Last 90 Days', 'all' => 'All Time'];
$range = $_GET['range'] ?? '30d';
if (!array_key_exists($range, $allowedRanges)) $range = '30d';

$allowedStatuses = ['all' => 'All Stages'] + $STAGE_LABELS;
$stageFilter = $_GET['stage'] ?? 'all';
if (!array_key_exists($stageFilter, $allowedStatuses)) $stageFilter = 'all';

$now = new DateTime();
$fmt = 'Y-m-d H:i:s';
switch ($range) {
    case '7d':  $start = (clone $now)->modify('-6 days')->setTime(0,0,0)->format($fmt); break;
    case '90d': $start = (clone $now)->modify('-89 days')->setTime(0,0,0)->format($fmt); break;
    case 'all': $start = '1970-01-01 00:00:00'; break;
    case '30d':
    default:    $start = (clone $now)->modify('-29 days')->setTime(0,0,0)->format($fmt); break;
}

$where  = "WHERE pr.created_at >= :start";
$params = ['start' => $start];
if ($stageFilter !== 'all') {
    $where .= " AND pr.stage = :stage";
    $params['stage'] = $stageFilter;
}

// ---------------------------------------------------------------
// KPIs over the filtered window
// ---------------------------------------------------------------
$kpiStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total_count,
        SUM(CASE WHEN pr.stage = 'delivered' THEN 1 ELSE 0 END) AS delivered_count,
        SUM(CASE WHEN pr.stage = 'declined' THEN 1 ELSE 0 END) AS declined_count,
        SUM(CASE WHEN pr.stage NOT IN ('delivered','declined') THEN 1 ELSE 0 END) AS pending_count,
        SUM(CASE WHEN pr.stage = 'delivered' THEN pr.quantity_received * COALESCE(p.cost,0) ELSE 0 END) AS delivered_value,
        SUM(CASE WHEN pr.stage NOT IN ('delivered','declined') THEN pr.quantity_requested * COALESCE(p.cost,0) ELSE 0 END) AS pending_value,
        AVG(CASE WHEN pr.stage = 'delivered' THEN TIMESTAMPDIFF(HOUR, pr.created_at, pr.delivered_at) ELSE NULL END) AS avg_hours_to_deliver
     FROM purchase_requests pr
     LEFT JOIN products p ON p.id = pr.product_id
     $where"
);
$kpiStmt->execute($params);
$kpi = $kpiStmt->fetch();

$totalCount      = (int) ($kpi['total_count'] ?? 0);
$deliveredCount  = (int) ($kpi['delivered_count'] ?? 0);
$declinedCount   = (int) ($kpi['declined_count'] ?? 0);
$pendingCount    = (int) ($kpi['pending_count'] ?? 0);
$deliveredValue  = (float) ($kpi['delivered_value'] ?? 0);
$pendingValue    = (float) ($kpi['pending_value'] ?? 0);
$avgHours        = $kpi['avg_hours_to_deliver'] !== null ? (float) $kpi['avg_hours_to_deliver'] : null;
$declineRate     = $totalCount > 0 ? ($declinedCount / $totalCount) * 100 : 0.0;

function format_hours(?float $h): string {
    if ($h === null) return '—';
    if ($h < 24) return round($h, 1) . ' hrs';
    return round($h / 24, 1) . ' days';
}

// ---------------------------------------------------------------
// Stage breakdown (ignores the stage filter itself, respects range only,
// so the bar always shows the full pipeline distribution)
// ---------------------------------------------------------------
$stageStmt = $pdo->prepare(
    "SELECT pr.stage, COUNT(*) AS c
     FROM purchase_requests pr
     WHERE pr.created_at >= :start
     GROUP BY pr.stage"
);
$stageStmt->execute(['start' => $start]);
$stageCounts = array_fill_keys(array_keys($STAGE_LABELS), 0);
foreach ($stageStmt->fetchAll() as $row) {
    $stageCounts[$row['stage']] = (int) $row['c'];
}
$stageTotal = max(1, array_sum($stageCounts));

// ---------------------------------------------------------------
// Transaction table (filtered)
// ---------------------------------------------------------------
$txStmt = $pdo->prepare(
    "SELECT pr.id, pr.batch_id, pr.stage, pr.quantity_requested, pr.quantity_received,
            pr.created_at, pr.reviewed_at, pr.sent_at, pr.delivered_at, pr.decline_reason,
            p.name AS product_name, p.cost,
            u.email AS requester_email, u.role AS requester_role,
            au.email AS actioned_by_email
     FROM purchase_requests pr
     LEFT JOIN products p ON p.id = pr.product_id
     LEFT JOIN users u ON u.id = pr.requested_by_id
     LEFT JOIN users au ON au.id = pr.last_actioned_by_id
     $where
     ORDER BY pr.created_at DESC
     LIMIT 200"
);
$txStmt->execute($params);
$transactions = $txStmt->fetchAll();

function build_query(array $overrides, array $current): string {
    $merged = array_filter(array_merge($current, $overrides), fn($v) => $v !== null && $v !== '');
    return htmlspecialchars('restock-analytics.php?' . http_build_query($merged));
}
$currentParams = ['range' => $range, 'stage' => $stageFilter !== 'all' ? $stageFilter : null];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Request Analytics - RAM-YUM STORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="/dashboard.css">
    <link rel="stylesheet" href="/spas/analytics.css">
    <link rel="stylesheet" href="/idle-timeout.css">
    <link rel="stylesheet" href="/pr/restock.css">
    <link rel="stylesheet" href="/ai-chatbot.css">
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
                    <h1>Purchase Request Analytics</h1>
                    <p>Monitor the status and performance of every restock transaction.</p>
                </div>
            </div>
            <div class="topbar-actions">
                <?php include __DIR__ . '/../notif-bell.php'; ?>
                <div class="user-chip">
                    <div class="avatar"><?= htmlspecialchars($initials) ?></div>
                    <div class="who">
                        <strong><?= htmlspecialchars(explode('@', $userEmail)[0]) ?></strong>
                        <span><?= htmlspecialchars(ucfirst($userRole)) ?></span>
                    </div>
                    <a href="/logout.php" class="logout-link" title="Log out"><i class="fa-solid fa-right-from-bracket"></i></a>
                </div>
            </div>
        </header>

        <main class="content">

            <!-- ===== Filter bar ===== -->
            <form method="get" class="filter-bar" style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:18px;">
                <select name="range" class="filter-select" onchange="this.form.submit()">
                    <?php foreach ($allowedRanges as $val => $label): ?>
                    <option value="<?= htmlspecialchars($val) ?>" <?= $range === $val ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="stage" class="filter-select" onchange="this.form.submit()">
                    <?php foreach ($allowedStatuses as $val => $label): ?>
                    <option value="<?= htmlspecialchars($val) ?>" <?= $stageFilter === $val ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </form>

            <!-- ===== KPI cards ===== -->
            <div class="stat-cards" style="display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:16px; margin-bottom:26px;">
                <div class="kpi-card stat-card"><div class="kpi-value"><?= $totalCount ?></div><div class="kpi-label">Total transactions</div></div>
                <div class="kpi-card stat-card"><div class="kpi-value"><?= $deliveredCount ?></div><div class="kpi-label">Delivered</div></div>
                <div class="kpi-card stat-card"><div class="kpi-value"><?= $pendingCount ?></div><div class="kpi-label">Pending / in pipeline</div></div>
                <div class="kpi-card stat-card"><div class="kpi-value"><?= $declinedCount ?></div><div class="kpi-label">Declined (<?= number_format($declineRate, 1) ?>%)</div></div>
                <div class="kpi-card stat-card"><div class="kpi-value"><?= peso($deliveredValue) ?></div><div class="kpi-label">Delivered value</div></div>
                <div class="kpi-card stat-card"><div class="kpi-value"><?= peso($pendingValue) ?></div><div class="kpi-label">Value in pipeline</div></div>
                <div class="kpi-card stat-card"><div class="kpi-value"><?= htmlspecialchars(format_hours($avgHours)) ?></div><div class="kpi-label">Avg time to deliver</div></div>
            </div>

            <!-- ===== Stage breakdown ===== -->
            <p class="section-label">Pipeline stage breakdown</p>
            <div class="an-panel">
                <div class="an-stock-bar">
                    <?php foreach ($stageCounts as $stage => $c): if ($c === 0) continue; ?>
                        <span class="seg stage-seg-<?= htmlspecialchars($stage) ?>"
                              style="width:<?= round($c / $stageTotal * 100, 2) ?>%; background:<?php
                                echo match($stage) {
                                    'requested' => '#8a7a5c',
                                    'reviewed' => '#f9e076',
                                    'sent_to_supplier' => '#b8790b',
                                    'delivered' => '#2e7d4f',
                                    'declined' => '#b3261e',
                                    default => '#ccc',
                                };
                              ?>;"></span>
                    <?php endforeach; ?>
                </div>
                <div class="an-stock-legend">
                    <?php foreach ($STAGE_LABELS as $stage => $label): ?>
                        <span><span class="restock-stage-badge stage-<?= htmlspecialchars($stage) ?>"><?= htmlspecialchars($label) ?></span> <?= $stageCounts[$stage] ?></span>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- ===== Transaction table ===== -->
            <p class="section-label">All transactions <?= $stageFilter !== 'all' ? '— ' . htmlspecialchars($STAGE_LABELS[$stageFilter]) : '' ?></p>
            <div class="an-panel">
                <div class="an-rank-table-wrap">
                    <table class="an-rank-table">
                        <thead>
                            <tr>
                                <th>Product</th><th>Requester</th><th>Qty req.</th><th>Qty recv.</th>
                                <th>Stage</th><th>Filed</th><th>Last actioned by</th><th>Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($transactions)): ?>
                            <tr><td colspan="8" class="an-empty-cell">No transactions match this filter.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($transactions as $t): ?>
                            <tr>
                                <td><span class="rt-name"><?= htmlspecialchars($t['product_name'] ?? 'Unknown product') ?></span></td>
                                <td><?= htmlspecialchars(explode('@', $t['requester_email'] ?? '')[0] ?: '—') ?>
                                    <span class="restock-role-badge role-<?= htmlspecialchars($t['requester_role'] ?? 'unknown') ?>"><?= htmlspecialchars(ucfirst($t['requester_role'] ?? '—')) ?></span></td>
                                <td><?= (int)$t['quantity_requested'] ?></td>
                                <td><?= $t['quantity_received'] !== null ? (int)$t['quantity_received'] : '—' ?></td>
                                <td><span class="restock-stage-badge stage-<?= htmlspecialchars($t['stage']) ?>"><?= htmlspecialchars($STAGE_LABELS[$t['stage']] ?? ucfirst($t['stage'])) ?></span>
                                    <?php if ($t['stage'] === 'declined' && $t['decline_reason']): ?>
                                        <div class="restock-decline-note" style="white-space:normal; font-size:0.7rem;"><?= htmlspecialchars($t['decline_reason']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars((new DateTime($t['created_at']))->format('M j, Y g:i A')) ?></td>
                                <td><?= htmlspecialchars($t['actioned_by_email'] ? explode('@', $t['actioned_by_email'])[0] : '—') ?></td>
                                <td><?= peso(($t['quantity_received'] ?? $t['quantity_requested']) * (float)($t['cost'] ?? 0)) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>
</div>

<script src="/sidebar.js"></script>
<script src="/notif-bell.js"></script>
<script src="/idle-timeout.js"></script>
<?php include __DIR__ . '/../ai-chatbot-widget.php'; ?>
</body>
</html>
