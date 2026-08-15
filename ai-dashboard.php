<?php
session_start();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
require_once __DIR__ . '/db.php';

$SESSION_IDLE_LIMIT = 600;
if (!empty($_SESSION['user_id']) && isset($_SESSION['last_activity'])) {
    if (time() - $_SESSION['last_activity'] > $SESSION_IDLE_LIMIT) {
        $_SESSION = [];
        session_destroy();
        header('Location: /index.php?timeout=1');
        exit;
    }
}
$_SESSION['last_activity'] = time();

if (empty($_SESSION['user_id']) || empty($_SESSION['user_email'])) {
    header('Location: /index.php');
    exit;
}

$userEmail = $_SESSION['user_email'];
$userRole  = $_SESSION['user_role'] ?? 'cashier';
$displayName = trim($_SESSION['user_full_name'] ?? '') !== ''
    ? $_SESSION['user_full_name']
    : explode('@', $userEmail)[0];
$initials  = strtoupper(substr($displayName, 0, 1));

// AI dashboard is a manager/admin tool, same as the main dashboard's
// analytics view — cashiers get bounced back to their own shift view.
if ($userRole === 'cashier') {
    header('Location: /dashboard.php');
    exit;
}

$pdo = get_db_connection();

function peso_ai(string|float|int $n): string {
    return '₱' . number_format((float)$n, 0);
}

function pct_trend_ai(float $current, float $previous): array {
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

function sales_summary_ai(PDO $pdo, string $start, string $end): array {
    $sql = "SELECT COALESCE(SUM(s.total), 0) AS sales,
                   COALESCE(SUM(ip.profit), 0) AS profit,
                   COALESCE(SUM(ip.cost), 0) AS cost
            FROM sales s
            LEFT JOIN (
                SELECT si.sale_id,
                       SUM((si.unit_price - COALESCE(p.cost, 0)) * si.quantity) AS profit,
                       SUM(si.quantity * COALESCE(p.cost, 0)) AS cost
                FROM sale_items si
                LEFT JOIN products p ON p.id = si.product_id
                GROUP BY si.sale_id
            ) ip ON ip.sale_id = s.id
            WHERE s.status = 'completed' AND s.created_at BETWEEN :start AND :end";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['start' => $start, 'end' => $end]);
    return $stmt->fetch() ?: ['sales' => 0, 'profit' => 0, 'cost' => 0];
}

$now        = new DateTime();
$todayStart = (clone $now)->setTime(0, 0, 0);
$todayEnd   = (clone $now)->setTime(23, 59, 59);
$yesterdayStart = (clone $todayStart)->modify('-1 day');
$yesterdayEnd   = (clone $todayEnd)->modify('-1 day');

$monthStart      = (clone $now)->modify('first day of this month')->setTime(0, 0, 0);
$dayOfMonth      = (int)$now->format('j');
$lastMonthStart  = (clone $monthStart)->modify('-1 month');
$lastMonthMtdEnd = (clone $lastMonthStart)->modify('+' . ($dayOfMonth - 1) . ' days')->setTime(23, 59, 59);

$fmt        = 'Y-m-d H:i:s';

$today     = sales_summary_ai($pdo, $todayStart->format($fmt), $todayEnd->format($fmt));
$yesterday = sales_summary_ai($pdo, $yesterdayStart->format($fmt), $yesterdayEnd->format($fmt));
$month     = sales_summary_ai($pdo, $monthStart->format($fmt), $now->format($fmt));
$lastMonth = sales_summary_ai($pdo, $lastMonthStart->format($fmt), $lastMonthMtdEnd->format($fmt));

$todaySalesTrend  = pct_trend_ai((float)$today['sales'], (float)$yesterday['sales']);
$todayProfitTrend = pct_trend_ai((float)$today['profit'], (float)$yesterday['profit']);
$todayCostTrend   = pct_trend_ai((float)$today['cost'], (float)$yesterday['cost']);
$monthSalesTrend  = pct_trend_ai((float)$month['sales'], (float)$lastMonth['sales']);
$monthProfitTrend = pct_trend_ai((float)$month['profit'], (float)$lastMonth['profit']);

$kpis = [
    ['icon' => 'fa-cash-register', 'label' => "Today's Sales",     'value' => peso_ai($today['sales']),  'trend' => $todaySalesTrend['label'],  'dir' => $todaySalesTrend['dir'],  'card' => 'today-card'],
    ['icon' => 'fa-sack-dollar',   'label' => "Today's Profit",    'value' => peso_ai($today['profit']), 'trend' => $todayProfitTrend['label'], 'dir' => $todayProfitTrend['dir'], 'card' => 'profit-card'],
    // cost trend inverted for coloring — a cost *increase* should read as 'down' (bad), same as a profit drop.
    ['icon' => 'fa-file-invoice-dollar', 'label' => "Today's Cost", 'value' => peso_ai($today['cost']), 'trend' => $todayCostTrend['label'], 'dir' => $todayCostTrend['dir'] === 'up' ? 'down' : ($todayCostTrend['dir'] === 'down' ? 'up' : 'flat'), 'card' => 'today-cost-card'],
    ['icon' => 'fa-calendar-days', 'label' => 'This Month Sales',  'value' => peso_ai($month['sales']),  'trend' => $monthSalesTrend['label'],  'dir' => $monthSalesTrend['dir'],  'card' => 'month-card'],
    ['icon' => 'fa-coins',         'label' => 'This Month Profit', 'value' => peso_ai($month['profit']), 'trend' => $monthProfitTrend['label'], 'dir' => $monthProfitTrend['dir'], 'card' => 'month-profit-card'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Dashboard - RAM-YUM STORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="/dashboard.css">
    <link rel="stylesheet" href="/idle-timeout.css">
    <link rel="stylesheet" href="/ai-chatbot.css">
    <style>
        .ai-wow-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 12px;
            margin: 14px 0;
        }
        .ai-wow-card {
            background: rgba(117,11,29,0.04);
            border: 1px solid rgba(117,11,29,0.1);
            border-radius: 10px;
            padding: 12px 14px;
        }
        .ai-wow-card.ai-wow-muted { opacity: 0.75; }
        .ai-wow-label { font-size: 0.75rem; color: var(--ram-muted, #8a7a5c); margin-bottom: 4px; }
        .ai-wow-value { font-size: 1.15rem; font-weight: 700; margin-bottom: 6px; }
        .ai-forecast-total td {
            font-weight: 700;
            border-top: 2px solid rgba(117,11,29,0.2);
        }
        .ai-period-switcher {
            display: flex;
            gap: 8px;
            margin: 14px 0 10px;
            flex-wrap: wrap;
        }
        .ai-period-btn {
            background: #fff;
            border: 1px solid rgba(117,11,29,0.2);
            border-radius: 8px;
            padding: 6px 12px;
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--ram-red, #750b1d);
            cursor: pointer;
            display: flex;
            flex-direction: column;
            align-items: center;
            line-height: 1.3;
        }
        .ai-period-btn.active {
            background: var(--ram-red, #750b1d);
            color: #fff;
            border-color: var(--ram-red, #750b1d);
        }
        .ai-period-btn.disabled {
            opacity: 0.4;
            cursor: not-allowed;
            background: #f2ede1;
        }
        .ai-period-range {
            font-size: 0.7rem;
            font-weight: 400;
            opacity: 0.8;
        }
        .ai-category-list {
            margin-top: 10px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .ai-category-details {
            border: 2px solid rgba(117,11,29,0.12);
            border-radius: 8px;
            padding: 8px 12px;
            background: var(--ram-cream);
        }
        .ai-category-details summary {
            cursor: pointer;
            list-style: none;
            display: flex;
            gap: 16px;
            align-items: center;
            font-weight: 600;
        }
        .ai-category-details summary::-webkit-details-marker { display: none; }
        .ai-category-details summary::before {
            content: '▸';
            margin-right: 2px;
            transition: transform 0.15s ease;
        }
        .ai-category-details[open] summary::before {
            transform: rotate(90deg);
        }
        .ai-cat-name { 
            flex: 1; 
        }
        .ai-cat-stat { 
            font-size: 0.85rem; 
        font-weight: 500; 
        color: var(--ram-muted, #8a7a5c); 
        }
        .ai-cat-share { 
            min-width: 3.5em; 
        text-align: right; 
        }
        .ai-product-table {
            margin-top: 8px;
        }
        .ai-recommend-list {
            list-style: none;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .ai-recommend-card {
            border: 2px solid rgba(117,11,29,0.12);
            border-radius: 10px;
            padding: 12px 14px;
            background: var(--ram-cream);
        }
        .ai-recommend-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 4px;
        }
        .ai-recommend-title { font-size: 0.95rem; }
        .ai-effort-badge {
            flex-shrink: 0;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .03em;
            padding: 2px 9px;
            border-radius: 999px;
            background: #f2ede1;
            color: var(--ram-muted, #8a7a5c);
        }
        .ai-effort-low  { 
            background: #e4f1ea; 
            color: #2f7d5c; 
        }
        .ai-effort-medium { 
            background: #fbedd6; 
            color: #b8720a; 
        }
        .ai-effort-high { 
            background: #fbe6e2; 
            color: #c1392b; 
        }
        .ai-recommend-detail {
            font-size: 0.85rem;
            color: #4a4038;
            margin: 0 0 10px;
            line-height: 1.5;
        }
        .ai-recommend-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .ai-recommend-impact {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--ram-red, #750b1d);
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .ai-success-rate {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--ram-muted, #8a7a5c);
        }
        .ai-success-bar {
            width: 70px;
            height: 6px;
            border-radius: 999px;
            background: #f2ede1;
            overflow: hidden;
        }
        .ai-success-fill { display: block; height: 100%; border-radius: 999px; }
        .ai-rate-high .ai-success-fill { background: #2f7d5c; }
        .ai-rate-high { color: #2f7d5c; }
        .ai-rate-mid .ai-success-fill { background: #b8720a; }
        .ai-rate-mid { color: #b8720a; }
        .ai-rate-low .ai-success-fill { background: #c1392b; }
        .ai-rate-low { color: #c1392b; }
        @media print {
            body.ai-print-mode .topbar,
            body.ai-print-mode .sidebar,
            body.ai-print-mode .kpi-strip,
            body.ai-print-mode .panel-actions,
            body.ai-print-mode .content > .section-label:first-of-type {
                display: none !important;
            }
            body.ai-print-mode #aiInsightsCard {
                box-shadow: none;
                border: none;
            }
        }
    </style></head>
<body>
<div class="app-shell">

    <?php include __DIR__ . '/sidebar.php'; ?>

    <div class="main-area">
        <header class="topbar">
            <div style="display:flex; align-items:center; gap:14px;">
                <button class="icon-btn menu-toggle" id="menuToggle" aria-label="Toggle menu">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div class="topbar-greet">
                    <h1><i class="fa-solid fa-wand-magic-sparkles"></i> AI Dashboard</h1>
                    <p>Gemini-powered sales analytics, product performance, trend analytics, and a 7-day business forecast — with tables and charts to help you decide.</p>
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
                <div class="kpi-card stat-card <?= $k['card'] ?>">
                    <div class="kpi-top">
                        <div class="kpi-icon"><i class="fa-solid <?= $k['icon'] ?>"></i></div>
                        <span class="kpi-trend <?= $k['dir'] ?>"><?= htmlspecialchars($k['trend']) ?></span>
                    </div>
                    <div class="kpi-value stat-value"><?= htmlspecialchars($k['value']) ?></div>
                    <div class="kpi-label">
                        <?= htmlspecialchars($k['label']) ?>
                        <?php if ($k['card'] === 'today-card'): ?>
                            &middot; <span id="profit-margin">calculating…</span>
                        <?php elseif ($k['card'] === 'today-cost-card'): ?>
                            &middot; <span id="cost-impact">calculating…</span>
                        <?php elseif ($k['card'] === 'month-card'): ?>
                            &middot; <span id="month-margin">calculating…</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <p class="section-label">AI insights</p>
            <div class="panel ai-insights-panel" id="aiInsightsCard">
                <div class="panel-head">
                    <h3><i class="fa-solid fa-wand-magic-sparkles"></i> Gemini read <span class="ai-badge">Gemini 3.5 Flash</span></h3>
                    <div class="panel-actions">
                        <span class="ai-updated" id="aiInsightsUpdated"></span>
                        <button type="button" class="action-btn" id="aiInsightsPrint" title="Print insights"><i class="fa-solid fa-print"></i> Print</button>
                        <button type="button" class="action-btn" id="aiInsightsDownload" title="Download insights"><i class="fa-solid fa-download"></i> Download</button>
                        <button type="button" class="action-btn" id="aiInsightsRefresh" title="Refresh insights"><i class="fa-solid fa-rotate"></i> Refresh</button>
                    </div>
                </div>
                <div class="ai-insights-body" id="aiInsightsBody">
                    <p class="empty-note">Loading insights…</p>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include __DIR__ . '/ai-chatbot-widget.php'; ?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script src="/ai-dashboard.js"></script>
<script src="/notif-bell.js"></script>
<script src="/idle-timeout.js"></script>
<script src="/sidebar.js"></script>
</body>
</html>