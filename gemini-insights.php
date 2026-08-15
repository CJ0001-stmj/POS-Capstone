<?php
// AI Insights panel — Gemini 3.5 Flash reads recent sales/profit/stock
// data and returns a short product-status read, a sales-performance
// read, and a 7-day forecast. Called by dashboard.js on page load and
// on manual refresh (see #aiInsightsCard in dashboard.php).

session_start();
error_log('[ai-insights-debug] server_tz=' . date_default_timezone_get()
    . ' php_time=' . date('Y-m-d H:i:s')
    . ' php_time_utc=' . gmdate('Y-m-d H:i:s')
    . ' php_time_manila=' . (new DateTime('now', new DateTimeZone('Asia/Manila')))->format('Y-m-d H:i:s'));
date_default_timezone_set('Asia/Manila');
require_once __DIR__ . '/db.php';

// Never let a stray warning/notice get echoed into the JSON body —
// this endpoint's output must always be valid JSON.
ini_set('display_errors', '0');
error_reporting(E_ALL);

header('Content-Type: application/json');

if (empty($_SESSION['user_id']) || empty($_SESSION['user_email'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Not logged in.']);
    exit;
}
$userRole = $_SESSION['user_role'] ?? 'cashier';
if ($userRole === 'cashier') {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Not available for this role.']);
    exit;
}

// ---------------------------------------------------------------
// Config — key lives in .env (see env-loader.php), not in a PHP
// file, so it never gets swept up in a git add / git push.
// ---------------------------------------------------------------
require_once __DIR__ . '/env-loader.php';
$GEMINI_API_KEY = getenv('GEMINI_API_KEY') ?: '';
$GEMINI_MODEL   = 'gemini-3.5-flash';
$GEMINI_URL     = "https://generativelanguage.googleapis.com/v1beta/models/{$GEMINI_MODEL}:generateContent";

if ($GEMINI_API_KEY === '') {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'GEMINI_API_KEY is not configured on the server.']);
    exit;
}

$pdo = get_db_connection();

// ---------------------------------------------------------------
// Cheap file cache — one Gemini call per 15 min is plenty for a
// dashboard widget; avoids burning quota on every refresh/page load.
// ---------------------------------------------------------------
$forceRefresh = isset($_GET['refresh']);
$cacheFile    = sys_get_temp_dir() . '/ramyum_ai_insights_' . date('Y-m-d_H') . '_' . floor(date('i') / 15) . '.json';

if (!$forceRefresh && is_file($cacheFile) && (time() - filemtime($cacheFile) < 900)) {
    echo file_get_contents($cacheFile);
    exit;
}

function peso_i($n): string {
    return '₱' . number_format((float)$n, 0);
}

// Today + this month sales/profit (same shape as dashboard.php's KPIs)
function summary_i(PDO $pdo, string $start, string $end): array {
    $sql = "SELECT COALESCE(SUM(s.total), 0) AS sales,
                   COALESCE(SUM(ip.profit), 0) AS profit
            FROM sales s
            LEFT JOIN (
                SELECT si.sale_id,
                       SUM((si.unit_price - COALESCE(p.cost, 0)) * si.quantity) AS profit
                FROM sale_items si
                LEFT JOIN products p ON p.id = si.product_id
                GROUP BY si.sale_id
            ) ip ON ip.sale_id = s.id
            WHERE s.status = 'completed' AND s.created_at BETWEEN :start AND :end";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['start' => $start, 'end' => $end]);
    return $stmt->fetch() ?: ['sales' => 0, 'profit' => 0];
}

$now        = new DateTime();
$todayStart = (clone $now)->setTime(0, 0, 0);
$monthStart = (clone $now)->modify('first day of this month')->setTime(0, 0, 0);
$chartStart = (clone $todayStart)->modify('-6 days');
$fmt        = 'Y-m-d H:i:s';

$today = summary_i($pdo, $todayStart->format($fmt), $now->format($fmt));
$month = summary_i($pdo, $monthStart->format($fmt), $now->format($fmt));

// Last 7 days, day by day
$stmt = $pdo->prepare(
    "SELECT DATE(s.created_at) AS d, SUM(s.total) AS sales,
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
foreach ($stmt->fetchAll() as $row) { $byDay[$row['d']] = $row; }
$last7 = [];
for ($i = 6; $i >= 0; $i--) {
    $d = (clone $todayStart)->modify("-$i days");
    $k = $d->format('Y-m-d');
    $last7[] = [
        'date'   => $k,
        'sales'  => isset($byDay[$k]) ? round((float)$byDay[$k]['sales'], 2) : 0,
        'profit' => isset($byDay[$k]) ? round((float)$byDay[$k]['profit'], 2) : 0,
    ];
}

// Top products by revenue, all-time completed sales
$stmt = $pdo->query(
    "SELECT si.product_name AS name, SUM(si.quantity) AS units, SUM(si.line_total) AS revenue
     FROM sale_items si
     JOIN sales s ON s.id = si.sale_id
     WHERE s.status = 'completed'
     GROUP BY si.product_name
     ORDER BY revenue DESC
     LIMIT 8"
);
$topProducts = array_map(fn($p) => [
    'name'    => $p['name'],
    'units'   => (int)$p['units'],
    'revenue' => round((float)$p['revenue'], 2),
], $stmt->fetchAll());

// Low-stock products
$stmt = $pdo->query(
    "SELECT name, stock_qty, low_stock_threshold
     FROM products
     WHERE is_active = 1 AND stock_qty <= low_stock_threshold
     ORDER BY stock_qty ASC
     LIMIT 15"
);
$lowStock = array_map(fn($r) => [
    'name'    => $r['name'],
    'stock'   => (int)$r['stock_qty'],
    'reorder' => (int)$r['low_stock_threshold'],
], $stmt->fetchAll());

// Category revenue for a date range, WITH the products inside each
// category nested underneath — powers the expandable trend-analytics
// breakdown on the front end. One query, grouped in PHP (cheaper than
// N+1 per-category product lookups).
function category_breakdown_i(PDO $pdo, string $start, string $end): array {
    $stmt = $pdo->prepare(
        "SELECT c.name AS category, p.name AS product,
                SUM(si.line_total) AS revenue, SUM(si.quantity) AS units
         FROM sale_items si
         JOIN sales s ON s.id = si.sale_id
         JOIN products p ON p.id = si.product_id
         JOIN categories c ON c.id = p.category_id
         WHERE s.status = 'completed' AND s.created_at BETWEEN :start AND :end
         GROUP BY c.name, p.name"
    );
    $stmt->execute(['start' => $start, 'end' => $end]);

    $grouped = [];
    foreach ($stmt->fetchAll() as $r) {
        $cat = $r['category'];
        if (!isset($grouped[$cat])) {
            $grouped[$cat] = ['category' => $cat, 'revenue' => 0.0, 'units' => 0, 'products' => []];
        }
        $grouped[$cat]['revenue'] += (float)$r['revenue'];
        $grouped[$cat]['units']   += (int)$r['units'];
        $grouped[$cat]['products'][] = [
            'name'    => $r['product'],
            'revenue' => round((float)$r['revenue'], 2),
            'units'   => (int)$r['units'],
        ];
    }
    $out = array_values($grouped);
    foreach ($out as &$c) {
        $c['revenue'] = round($c['revenue'], 2);
        usort($c['products'], fn($a, $b) => $b['revenue'] <=> $a['revenue']);
    }
    unset($c);
    usort($out, fn($a, $b) => $b['revenue'] <=> $a['revenue']);
    return $out;
}

// Revenue by category, last 30 days — real numbers, feeds both the
// prompt and the actual (non-AI) category chart on the front end.
$categoryStart = (clone $todayStart)->modify('-29 days');
$weekStart     = (clone $todayStart)->modify('-6 days');
$yearStart     = (clone $todayStart)->modify('-364 days');

// The "year" period claims to cover the last 12 months, but if the
// store's actual sales history is younger than that, the number is
// really just "however many days/weeks of data exist" mislabeled as a
// year — not a real yearly trend. Check the earliest completed sale so
// the front end can grey the Year tab out instead of showing a
// year-over-year read built on a few weeks of real data.
$earliestSale = $pdo->query(
    "SELECT MIN(created_at) AS first_sale FROM sales WHERE status = 'completed'"
)->fetch();
$firstSaleAt   = $earliestSale['first_sale'] ?? null;
$yearDataDays  = $firstSaleAt ? $todayStart->diff(new DateTime($firstSaleAt))->days : 0;
$yearSufficient = $firstSaleAt !== null && $yearDataDays >= 364;

$categoryPerformance = [
    'week' => [
        'range'      => ['start' => $weekStart->format('M j'), 'end' => $now->format('M j, Y')],
        'categories' => category_breakdown_i($pdo, $weekStart->format($fmt), $now->format($fmt)),
    ],
    'month' => [
        'range'      => ['start' => $categoryStart->format('M j'), 'end' => $now->format('M j, Y')],
        'categories' => category_breakdown_i($pdo, $categoryStart->format($fmt), $now->format($fmt)),
    ],
    'year' => [
        'range'      => ['start' => $yearStart->format('M j, Y'), 'end' => $now->format('M j, Y')],
        'categories' => category_breakdown_i($pdo, $yearStart->format($fmt), $now->format($fmt)),
        'sufficient' => $yearSufficient,
        'data_days'  => $yearDataDays,
    ],
];

// Slim version (no per-product nesting) just for the Gemini prompt —
// keeps token usage down; the full nested version above goes to the
// front end untouched in "data".
$categoryPerformanceForPrompt = array_map(
    fn($c) => ['category' => $c['category'], 'revenue' => $c['revenue'], 'units' => $c['units']],
    $categoryPerformance['month']['categories']
);

// This week vs previous week — gives Gemini something concrete to
// compute a % change against for trend_analytics.metrics.
$thisWeekStart = (clone $todayStart)->modify('-6 days');
$prevWeekStart = (clone $thisWeekStart)->modify('-7 days');
$prevWeekEnd   = (clone $thisWeekStart)->modify('-1 second');
$thisWeek = summary_i($pdo, $thisWeekStart->format($fmt), $now->format($fmt));
$prevWeek = summary_i($pdo, $prevWeekStart->format($fmt), $prevWeekEnd->format($fmt));

$payload = [
    'today_sales'         => round((float)$today['sales'], 2),
    'today_profit'        => round((float)$today['profit'], 2),
    'month_sales'         => round((float)$month['sales'], 2),
    'month_profit'        => round((float)$month['profit'], 2),
    'last_7_days'         => $last7,
    'top_products'        => $topProducts,
    'low_stock'           => $lowStock,
    'category_performance' => $categoryPerformanceForPrompt,
    'week_over_week' => [
        'this_week'     => ['sales' => round((float)$thisWeek['sales'], 2), 'profit' => round((float)$thisWeek['profit'], 2)],
        'previous_week' => ['sales' => round((float)$prevWeek['sales'], 2), 'profit' => round((float)$prevWeek['profit'], 2)],
    ],
];

// ---------------------------------------------------------------
// Prompt — force strict JSON back so the front end never has to
// parse free-form prose.
// ---------------------------------------------------------------
$prompt = <<<'PROMPT'
You are a retail analyst for a small Filipino store's sales dashboard.
Here is this store's current data as JSON:

{$this_json}

Based ONLY on this data, respond with STRICT JSON (no markdown fences,
no commentary outside the JSON) matching exactly this shape:

{
  "sales_analytics": {
    "summary": "2-3 sentence read on how sales and profit are trending right now",
    "metrics": [
      {"label": "Today vs Yesterday", "value": "+12%"},
      {"label": "This Week vs Last Week", "value": "-3%"}
    ]
  },
  "product_performance": {
    "summary": "1-2 sentence overview of which products are carrying the store vs dragging",
    "rows": [
      {"product": "name", "status": "Best seller | Slow mover | Low stock", "note": "short reason"}
    ]
  },
  "trend_analytics": {
    "summary": "2-3 sentence read on category mix and week-over-week movement",
    "metrics": [
      {"label": "Top Category", "value": "Snacks (₱4,200)"},
      {"label": "Week-over-Week Sales", "value": "+8%"}
    ]
  },
  "forecast": {
    "summary": "2-3 sentence forecast for the next 7 days of sales and profit",
    "days": [
      {"date": "Jul 28", "projected_sales": 12000, "projected_profit": 3000}
    ]
  },
  "recommendations": [
    {
      "title": "short, concrete action (e.g. 'Restock Samyang Buldak before Friday')",
      "detail": "2-3 sentences: what to do, why it matters right now, and how to execute it — grounded in the specific numbers above, not generic advice",
      "expected_impact": "short, concrete estimate of the payoff, e.g. '+₱1,800/week est.' or 'Cuts stockout risk on your #2 seller'",
      "effort": "Low | Medium | High",
      "success_rate": 78
    }
  ],
  "trending_picks": {
    "summary": "1-2 sentence note on why these picks fit this store's customers right now",
    "picks": [
      {"product": "name", "category": "Korean | Japanese", "reason": "short reason tied to boosting sales or customer satisfaction"}
    ]
  }
}

Rules:
- "product_performance.rows" should have 3-6 rows covering best sellers,
  any slow movers, and any low-stock risks worth flagging. One row per
  product.
- "sales_analytics.metrics" and "trend_analytics.metrics" should each
  have 2-4 short label/value pairs (percent changes or peso deltas),
  computed from the data given — use week_over_week and
  category_performance for trend_analytics specifically.
- "forecast.days" must have exactly 7 entries, one per day starting
  tomorrow, with plain numbers (no ₱ symbol, no commas) for
  projected_sales and projected_profit.
- "recommendations" should have 3-5 items, each a structured object (not
  a bare string) per the shape above: a short action title, a
  data-grounded detail explaining what to do and why, a concrete
  expected_impact estimate, an effort level, and a success_rate.
  "success_rate" is an integer 0-100 estimating how likely this specific
  action is to work AS DESCRIBED for THIS store, based on how strong
  the supporting data is — e.g. a restock call backed by a clear
  low-stock + high-velocity combo should score high (80-95); a
  promo/staffing suggestion inferred from thinner or noisier data
  should score lower (50-70). Do not default every item to the same
  number, and never claim above 95 — real retail outcomes always carry
  some uncertainty. Base it on data strength/consistency only, not on
  how good the idea sounds.
- "trending_picks.picks" should have 3-5 popular Korean or Japanese
  instant-food items (ramen, snacks, sauces, drinks) worth adding or
  pushing soon — general market knowledge, not limited to what's
  already in top_products. Skip any name that already appears in
  top_products so this stays fresh, not a repeat of best sellers
  already stocked. Each reason should tie back to boosting this
  store's sales or customer satisfaction, not a generic blurb.
- Keep all other currency text in Philippine pesos (₱), values already
  rounded, do not add fake precision.
- If data is too sparse to forecast confidently, say so plainly in
  "forecast.summary" and still return a flat/zero "days" series rather
  than inventing dramatic numbers.
PROMPT;
$prompt = str_replace('{$this_json}', json_encode($payload, JSON_UNESCAPED_UNICODE), $prompt);

$body = json_encode([
    'contents' => [
        ['role' => 'user', 'parts' => [['text' => $prompt]]]
    ],
    'generationConfig' => [
        'temperature'      => 0.4,
        'responseMimeType' => 'application/json',
    ],
]);

function call_gemini_i(string $url, string $body, int $timeout = 20): array {
    for ($attempt = 0; $attempt < 2; $attempt++) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_TIMEOUT        => $timeout,
        ]);
        $raw      = curl_exec($ch);
        $errno    = curl_errno($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (!$errno && $httpCode < 400) {
            return [$raw, $errno, $httpCode];
        }
        if ($httpCode === 503 && $attempt === 0) {
            usleep(500000); // 0.5s backoff, one retry only
            continue;
        }
        return [$raw, $errno, $httpCode];
    }
    return [$raw, $errno, $httpCode];
}

[$raw, $errno, $httpCode] = call_gemini_i($GEMINI_URL . '?key=' . urlencode($GEMINI_API_KEY), $body);

if ($errno || $httpCode >= 400 || $raw === false) {
    error_log('Gemini gemini-insights error (HTTP ' . $httpCode . '): ' . $raw);

    if ($httpCode === 429 || $httpCode === 503 || $httpCode >= 500) {
        $latest = null;
        $latestMtime = 0;
        foreach (glob(sys_get_temp_dir() . '/ramyum_ai_insights_*.json') ?: [] as $f) {
            $m = filemtime($f);
            if ($m > $latestMtime) { $latestMtime = $m; $latest = $f; }
        }
        if ($latest) {
            $stale = json_decode(file_get_contents($latest), true);
            if (is_array($stale)) {
                $stale['stale'] = true;
                echo json_encode($stale, JSON_UNESCAPED_UNICODE);
                exit;
            }
        }
    }

    http_response_code(502);
    echo json_encode(['ok' => false, 'error' => 'Gemini request failed (HTTP ' . $httpCode . ').']);
    exit;
}

$decoded = json_decode($raw, true);
$text    = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? null;

if (!$text) {
    http_response_code(502);
    echo json_encode(['ok' => false, 'error' => 'Gemini returned no content.']);
    exit;
}

$insights = json_decode($text, true);
if (!is_array($insights) || !isset($insights['sales_analytics'])) {
    http_response_code(502);
    echo json_encode(['ok' => false, 'error' => 'Could not parse Gemini response.']);
    exit;
}

$out = json_encode([
    'ok'         => true,
    'model'      => $GEMINI_MODEL,
    'generated_at' => (new DateTime())->format('M j, g:i A'),
    // Real, DB-sourced series for the two grounded-in-fact charts —
    // kept separate from "insights" (Gemini's prose/forecast), so the
    // front end never renders a chart on numbers the model invented.
    'data' => [
        'sales_trend'          => $last7,
        'category_performance' => $categoryPerformance,
        'week_over_week'       => [
            'this_week'     => ['sales' => round((float)$thisWeek['sales'], 2), 'profit' => round((float)$thisWeek['profit'], 2)],
            'previous_week' => ['sales' => round((float)$prevWeek['sales'], 2), 'profit' => round((float)$prevWeek['profit'], 2)],
        ],
    ],
    'insights'   => $insights,
], JSON_UNESCAPED_UNICODE);

@file_put_contents($cacheFile, $out);
echo $out;