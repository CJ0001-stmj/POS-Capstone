<?php
// Admin AI Chatbot — free-form Q&A over the store's current numbers
// (sales/profit, stock, order & reservation queue, restock requests,
// staff/security). Same split as gemini-insights.php / audit-insights.php:
// the JSON snapshot handed to Gemini is 100% DB-sourced; Gemini only
// supplies the natural-language reply on top of it, never the numbers
// themselves. Called by ai-chatbot.js from the chat widget on
// ai-dashboard.php.

session_start();
require_once __DIR__ . '/db.php';
date_default_timezone_set('Asia/Manila');

ini_set('display_errors', '0');
error_reporting(E_ALL);
header('Content-Type: application/json');

function respond_chat(int $status, array $body): void {
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

if (empty($_SESSION['user_id']) || empty($_SESSION['user_email'])) {
    respond_chat(401, ['ok' => false, 'error' => 'Not logged in.']);
}
$userRole = $_SESSION['user_role'] ?? 'cashier';
if (!in_array($userRole, ['admin', 'manager'], true)) {
    respond_chat(403, ['ok' => false, 'error' => 'Not available for this role.']);
}
$userId = (int) $_SESSION['user_id'];
$pdo = get_db_connection();

// GET = load saved history for this user (used on page load / panel
// open so refresh or a later login doesn't lose the conversation).
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->prepare(
        "SELECT role, message, created_at FROM ai_chat_history
         WHERE user_id = :uid ORDER BY created_at ASC LIMIT 200"
    );
    $stmt->execute(['uid' => $userId]);
    respond_chat(200, [
        'ok'      => true,
        'history' => array_map(
            fn($r) => ['role' => $r['role'], 'text' => $r['message']],
            $stmt->fetchAll()
        ),
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond_chat(405, ['ok' => false, 'error' => 'Method not allowed.']);
}

$input   = json_decode(file_get_contents('php://input'), true) ?? [];
$message = trim((string)($input['message'] ?? ''));
$history = is_array($input['history'] ?? null) ? $input['history'] : [];

if ($message === '') {
    respond_chat(400, ['ok' => false, 'error' => 'Type a question first.']);
}
if (mb_strlen($message) > 800) {
    respond_chat(400, ['ok' => false, 'error' => 'Question is too long — keep it under 800 characters.']);
}

// Keep only the last 8 turns, and only the shape we trust (role + text,
// both strings) — never forward anything else the client might send.
$cleanHistory = [];
foreach (array_slice($history, -8) as $turn) {
    $role = ($turn['role'] ?? '') === 'assistant' ? 'model' : 'user';
    $text = trim((string)($turn['text'] ?? ''));
    if ($text === '') continue;
    $cleanHistory[] = ['role' => $role, 'text' => mb_substr($text, 0, 800)];
}

require_once __DIR__ . '/env-loader.php';
$GEMINI_API_KEY = getenv('GEMINI_API_KEY') ?: '';
$GEMINI_MODEL   = 'gemini-3.5-flash';
$GEMINI_URL     = "https://generativelanguage.googleapis.com/v1beta/models/{$GEMINI_MODEL}:generateContent";

if ($GEMINI_API_KEY === '') {
    respond_chat(500, ['ok' => false, 'error' => 'GEMINI_API_KEY is not configured on the server.']);
}

function peso_c($n): string { return '₱' . number_format((float)$n, 2); }

function summary_c(PDO $pdo, string $start, string $end): array {
    $sql = "SELECT COALESCE(SUM(s.total), 0) AS sales,
                   COALESCE(SUM(ip.profit), 0) AS profit,
                   COUNT(s.id) AS trans_count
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
    return $stmt->fetch() ?: ['sales' => 0, 'profit' => 0, 'trans_count' => 0];
}

$now        = new DateTime();
$todayStart = (clone $now)->setTime(0, 0, 0);
$monthStart = (clone $now)->modify('first day of this month')->setTime(0, 0, 0);
$weekStart  = (clone $todayStart)->modify('-6 days');
$prevWeekStart = (clone $weekStart)->modify('-7 days');
$prevWeekEnd   = (clone $weekStart)->modify('-1 second');
$fmt = 'Y-m-d H:i:s';

$today     = summary_c($pdo, $todayStart->format($fmt), $now->format($fmt));
$month     = summary_c($pdo, $monthStart->format($fmt), $now->format($fmt));
$thisWeek  = summary_c($pdo, $weekStart->format($fmt), $now->format($fmt));
$prevWeek  = summary_c($pdo, $prevWeekStart->format($fmt), $prevWeekEnd->format($fmt));

// Top products, all-time completed sales
$topProducts = array_map(
    fn($p) => ['name' => $p['name'], 'units' => (int)$p['units'], 'revenue' => round((float)$p['revenue'], 2)],
    $pdo->query(
        "SELECT si.product_name AS name, SUM(si.quantity) AS units, SUM(si.line_total) AS revenue
         FROM sale_items si JOIN sales s ON s.id = si.sale_id
         WHERE s.status = 'completed'
         GROUP BY si.product_name ORDER BY revenue DESC LIMIT 8"
    )->fetchAll()
);

// Low stock
$lowStock = array_map(
    fn($r) => ['name' => $r['name'], 'stock' => (int)$r['stock_qty'], 'reorder' => (int)$r['low_stock_threshold']],
    $pdo->query(
        "SELECT name, stock_qty, low_stock_threshold FROM products
         WHERE is_active = 1 AND stock_qty <= low_stock_threshold
         ORDER BY stock_qty ASC LIMIT 15"
    )->fetchAll()
);

// Orders & reservations queue right now
$queueCounts = $pdo->query(
    "SELECT
        (SELECT COUNT(*) FROM pending_orders WHERE status = 'pending')   AS orders_pending,
        (SELECT COUNT(*) FROM pending_orders WHERE status = 'preparing') AS orders_preparing,
        (SELECT COUNT(*) FROM reservations   WHERE status = 'reserved')  AS reservations_waiting,
        (SELECT COUNT(*) FROM reservations   WHERE status = 'preparing') AS reservations_preparing"
)->fetch();

// Restock / purchase requests, grouped by stage
$restockCounts = [];
foreach ($pdo->query("SELECT stage, COUNT(*) c FROM purchase_requests GROUP BY stage")->fetchAll() as $r) {
    $restockCounts[$r['stage']] = (int)$r['c'];
}

// Staff / security snapshot
$staffCounts = [];
foreach ($pdo->query("SELECT role, COUNT(*) c FROM users GROUP BY role")->fetchAll() as $r) {
    $staffCounts[$r['role']] = (int)$r['c'];
}
$lockedCount = (int)$pdo->query(
    "SELECT COUNT(*) c FROM users WHERE locked_until IS NOT NULL AND locked_until > NOW()"
)->fetch()['c'];
$failedLogins24h = (int)$pdo->query(
    "SELECT COUNT(*) c FROM login_audit WHERE success = 0 AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)"
)->fetch()['c'];

// Voided sales — overall this month, plus which products get voided most,
// so "how many voids today", "what gets voided most" are answerable.
$voidedStmt = $pdo->prepare("SELECT COUNT(*) c FROM sales WHERE status = 'voided' AND created_at >= :monthStart");
$voidedStmt->execute(['monthStart' => $monthStart->format($fmt)]);
$voidedThisMonth = (int) $voidedStmt->fetch()['c'];

$voidedProducts = array_map(
    fn($r) => ['name' => $r['name'], 'units_voided' => (int)$r['units_voided'], 'void_count' => (int)$r['void_count']],
    $pdo->query(
        "SELECT si.product_name AS name, SUM(si.quantity) AS units_voided, COUNT(DISTINCT s.id) AS void_count
         FROM sale_items si
         JOIN sales s ON s.id = si.sale_id AND s.status = 'voided'
         GROUP BY si.product_name
         ORDER BY units_voided DESC LIMIT 8"
    )->fetchAll()
);

// Per-staff voided count this month — merged into staff_performance below
// so "which cashier voids the most" is answerable per-person.
$voidedByStaff = [];
try {
    $voidedStaffStmt = $pdo->prepare(
        "SELECT staff_id, COUNT(*) c FROM sales WHERE status = 'voided' AND created_at >= :monthStart GROUP BY staff_id"
    );
    $voidedStaffStmt->execute(['monthStart' => $monthStart->format($fmt)]);
    foreach ($voidedStaffStmt->fetchAll() as $r) {
        $voidedByStaff[(int)$r['staff_id']] = (int)$r['c'];
    }
} catch (Throwable $e) {
    error_log('ai-chatbot voided_by_staff query failed: ' . $e->getMessage());
}

// Per-staff assessment data: sales performance this month + recent
// login activity, so the assistant can answer "how's cashier X doing",
// "who's been locked out", "who hasn't logged in", etc.
// NOTE: assumes sales has a staff_id col, users has last_login_at —
// wrapped in try/catch since a column mismatch shouldn't 500 the
// whole endpoint. Check error_log if this stays empty and fix the
// column names below to match your actual schema.
$staffPerformance = [];
try {
    $staffPerfStmt = $pdo->prepare(
        "SELECT u.id, u.name, u.email, u.role,
                COUNT(s.id) AS trans_count,
                COALESCE(SUM(s.total), 0) AS sales_total,
                u.locked_until,
                u.last_login_at
         FROM users u
         LEFT JOIN sales s ON s.staff_id = u.id AND s.status = 'completed' AND s.created_at >= :monthStart
         GROUP BY u.id, u.name, u.email, u.role, u.locked_until, u.last_login_at
         ORDER BY sales_total DESC"
    );
    $staffPerfStmt->execute(['monthStart' => $monthStart->format($fmt)]);
    $staffPerformance = array_map(function ($r) use ($voidedByStaff) {
        return [
            'name'          => $r['name'],
            'email'         => $r['email'],
            'role'          => $r['role'],
            'trans_this_month' => (int)$r['trans_count'],
            'sales_this_month' => round((float)$r['sales_total'], 2),
            'voided_this_month' => $voidedByStaff[(int)$r['id']] ?? 0,
            'currently_locked' => !empty($r['locked_until']) && strtotime($r['locked_until']) > time(),
            'last_login'    => $r['last_login_at'] ?? null,
        ];
    }, $staffPerfStmt->fetchAll());
} catch (Throwable $e) {
    error_log('ai-chatbot staff_performance query failed (check column names): ' . $e->getMessage());
}

// Recent failed-login attempts, so "who's been trying to log in" is
// answerable, not just a count. Same defensive wrap.
$recentFailedLogins = [];
try {
    $recentFailedLogins = array_map(
        fn($r) => ['email' => $r['email'] ?? $r['attempted_email'] ?? null, 'at' => $r['created_at']],
        $pdo->query(
            "SELECT * FROM login_audit WHERE success = 0
             ORDER BY created_at DESC LIMIT 10"
        )->fetchAll()
    );
} catch (Throwable $e) {
    error_log('ai-chatbot recent_failed_logins query failed: ' . $e->getMessage());
}

// Static description of how the system actually works, so process
// questions ("how does a reservation become a sale", "what happens on
// cancel") get real answers instead of "I don't have that data".
$systemProcesses = <<<TXT
- Order flow: customer checks out on the public shop -> row lands in
  pending_orders (status "pending"), stock is deducted immediately so
  the catalog can't oversell. Staff collects cash + finalizes at the
  counter (Orders & Reservations page).
- Reservation flow: same as order but lands in reservations (status
  "reserved"), stock still deducted right away, customer pays/picks up
  later. Staff settles it later from the same Orders & Reservations page.
- Cancelling a pending order or reservation restores the deducted stock.
- Prices shown to customers are VAT-inclusive (12% PH VAT); totals are
  split into net sale + VAT for records, nothing is added on top.
- Promotions: best-of (product-specific promo vs. storewide promo) wins
  per line item, applied server-side under a row lock at checkout time —
  what's shown on the shop page is display-only.
- Restock requests move through stages tracked in purchase_requests
  (grouped by "stage" in the data above).
- Voiding a sale (Receipt History page) marks it status="voided" and
  restores the stock that sale had deducted. Voided sales are excluded
  from all revenue/profit numbers above; see the "voided" section for
  void-specific counts.
- Security: accounts can be locked (locked_until) after repeated failed
  logins, tracked in login_audit. Roles are admin / manager / cashier;
  only admin and manager get this chat widget.
TXT;

$snapshot = [
    'generated_at' => $now->format('M j, Y g:i A'),
    'sales' => [
        'today'      => ['sales' => round((float)$today['sales'], 2), 'profit' => round((float)$today['profit'], 2), 'transactions' => (int)$today['trans_count']],
        'this_month' => ['sales' => round((float)$month['sales'], 2), 'profit' => round((float)$month['profit'], 2), 'transactions' => (int)$month['trans_count']],
        'this_week'  => ['sales' => round((float)$thisWeek['sales'], 2), 'profit' => round((float)$thisWeek['profit'], 2)],
        'previous_week' => ['sales' => round((float)$prevWeek['sales'], 2), 'profit' => round((float)$prevWeek['profit'], 2)],
    ],
    'top_products' => $topProducts,
    'low_stock'    => $lowStock,
    'queue'        => $queueCounts,
    'restock_requests_by_stage' => $restockCounts,
    'voided' => [
        'count_this_month' => $voidedThisMonth,
        'top_voided_products' => $voidedProducts,
    ],
    'staff' => [
        'counts_by_role'    => $staffCounts,
        'locked_accounts'   => $lockedCount,
        'failed_logins_24h' => $failedLogins24h,
        'performance'       => $staffPerformance,
        'recent_failed_logins' => $recentFailedLogins,
    ],
];

// ---------------------------------------------------------------
// Prompt — snapshot + short rolling history, strict JSON back so the
// widget never has to guess at formatting.
// ---------------------------------------------------------------
$historyText = '';
foreach ($cleanHistory as $turn) {
    $historyText .= ($turn['role'] === 'model' ? 'Assistant' : 'Admin') . ': ' . $turn['text'] . "\n";
}

$prompt = <<<'PROMPT'
You are an internal operations assistant embedded in a small retail
store's admin dashboard (RAM-YUM STORE). The admin can ask you about
sales, profit, stock, voided sales, the order/reservation queue, restock
requests, staff performance/security, or how the system's processes work —
anything covered by the data snapshot or process notes below.

How the system works (accurate, static reference):
{$this_processes}

Current data snapshot (100% real, pulled from the database just now):
{$this_json}

Recent conversation so far (may be empty):
{$this_history}

The admin's new question:
"{$this_message}"

Respond with STRICT JSON (no markdown fences, no commentary outside
the JSON) matching exactly this shape:

{
  "reply": "a clear, concise answer in plain text, 1-6 short sentences or a short bullet list using \n and \"- \" for bullets"
}

Rules:
- Answer from the process notes and data snapshot above, plus ordinary
  retail-ops reasoning on top of it (e.g. noticing a trend, assessing a
  staff member's activity, suggesting a next step). Never invent a
  number, name, or process detail that isn't in the material above.
- If the question needs something genuinely absent from both the
  process notes and the snapshot (e.g. a specific customer's order, a
  name not present anywhere), say plainly that you don't have that
  data here and, if relevant, name which admin page would have it
  (Orders & Reservations, Purchase Requests, Audit & Access, POS
  receipt history).
- Use pesos (₱) for currency, keep numbers as given, don't add false
  precision.
- Keep tone direct and useful, like a sharp ops analyst — no filler,
  no "As an AI" disclaimers.
- If the admin is just greeting you or making small talk, respond
  briefly and naturally without forcing in unrelated data.
PROMPT;
$prompt = str_replace('{$this_processes}', $systemProcesses, $prompt);
$prompt = str_replace('{$this_json}', json_encode($snapshot, JSON_UNESCAPED_UNICODE), $prompt);
$prompt = str_replace('{$this_history}', $historyText !== '' ? $historyText : '(none yet)', $prompt);
$prompt = str_replace('{$this_message}', $message, $prompt);

$body = json_encode([
    'contents' => [
        ['role' => 'user', 'parts' => [['text' => $prompt]]]
    ],
    'generationConfig' => [
        'temperature'      => 0.3,
        'responseMimeType' => 'application/json',
    ],
]);

function call_gemini_chat(string $url, string $body, int $timeout = 20): array {
    for ($attempt = 0; $attempt < 2; $attempt++) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => 5,
        ]);
        $raw      = curl_exec($ch);
        $errno    = curl_errno($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (!$errno && $httpCode < 400) {
            return [$raw, $errno, $httpCode];
        }
        if (($httpCode === 503 || $httpCode === 0) && $attempt === 0) {
            usleep(500000);
            continue;
        }
        return [$raw, $errno, $httpCode];
    }
    return [$raw, $errno, $httpCode];
}

[$raw, $errno, $httpCode] = call_gemini_chat($GEMINI_URL . '?key=' . urlencode($GEMINI_API_KEY), $body);

if ($errno || $httpCode >= 400 || $raw === false) {
    error_log('Gemini ai-chatbot error (HTTP ' . $httpCode . '): ' . $raw);
    $msg = $httpCode === 429
        ? 'Gemini is rate-limited right now — try again in a bit.'
        : 'Could not reach Gemini right now. Try again in a bit.';
    respond_chat(502, ['ok' => false, 'error' => $msg]);
}

$decoded = json_decode($raw, true);
$text    = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? null;
if (!$text) {
    respond_chat(502, ['ok' => false, 'error' => 'Gemini returned no content.']);
}

$parsed = json_decode($text, true);
if (!is_array($parsed) || !isset($parsed['reply'])) {
    respond_chat(502, ['ok' => false, 'error' => 'Could not parse Gemini response.']);
}
$replyText = (string)$parsed['reply'];

// Persist both turns so a refresh or later re-login can pull the
// conversation back up. Best-effort — a save failure shouldn't block
// the reply the admin is waiting on.
try {
    $saveStmt = $pdo->prepare(
        "INSERT INTO ai_chat_history (user_id, role, message) VALUES (:uid, :role, :msg)"
    );
    $saveStmt->execute(['uid' => $userId, 'role' => 'user', 'msg' => $message]);
    $saveStmt->execute(['uid' => $userId, 'role' => 'assistant', 'msg' => $replyText]);
} catch (Throwable $e) {
    error_log('ai-chatbot history save failed: ' . $e->getMessage());
}

respond_chat(200, [
    'ok'    => true,
    'reply' => $replyText,
]);