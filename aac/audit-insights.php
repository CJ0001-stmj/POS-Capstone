<?php
// AI Threat Read — Gemini 3.5 Flash reads recent login_audit failure
// patterns (grouped by IP and by targeted account) and flags likely
// brute-force / credential-stuffing activity. Called by audit-insights.js
// on page load and manual refresh (see #aiThreatCard in audit-overview.php).
//
// Same split as gemini-insights.php: raw counts (data.*) come straight
// from the DB and are never touched by the model; only risk labels /
// reasons / recommendations (insights.*) are Gemini's read on top.

require_once __DIR__ . '/../db.php';

session_start();
ini_set('display_errors', '0');
error_reporting(E_ALL);

header('Content-Type: application/json');

$userEmail = $_SESSION['user_email'] ?? null;
$userRole  = $_SESSION['user_role'] ?? 'cashier';

if (!$userEmail) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Not logged in.']);
    exit;
}
if (!in_array($userRole, ['admin', 'manager'], true)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Not available for this role.']);
    exit;
}

require_once __DIR__ . '/../env-loader.php';
$GEMINI_API_KEY = getenv('GEMINI_API_KEY') ?: '';
$GEMINI_MODEL   = 'gemini-3.5-flash';
$GEMINI_URL     = "https://generativelanguage.googleapis.com/v1beta/models/{$GEMINI_MODEL}:generateContent";

if ($GEMINI_API_KEY === '') {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'GEMINI_API_KEY is not configured on the server.']);
    exit;
}

// ---------------------------------------------------------------
// Cache — security data, shorter window than the sales dashboard's
// 15 min. 5 min keeps quota sane without sitting on a live attack.
// ---------------------------------------------------------------
$forceRefresh = isset($_GET['refresh']);
$cacheFile    = sys_get_temp_dir() . '/ramyum_audit_insights_' . date('Y-m-d_H') . '_' . floor(date('i') / 5) . '.json';

if (!$forceRefresh && is_file($cacheFile) && (time() - filemtime($cacheFile) < 300)) {
    echo file_get_contents($cacheFile);
    exit;
}

$WINDOW_HOURS = 24;

// IPs with repeated failed attempts in the window — the core brute-force
// signal. HAVING >=3 keeps one-off typo'd passwords out of the feed.
$bruteForceIps = [];
$res = $conn->query(
    "SELECT ip_address,
            COUNT(*) AS failed_count,
            COUNT(DISTINCT email) AS targeted_accounts,
            MIN(created_at) AS first_seen,
            MAX(created_at) AS last_seen
     FROM login_audit
     WHERE success = 0
       AND ip_address IS NOT NULL AND ip_address <> ''
       AND created_at >= DATE_SUB(NOW(), INTERVAL {$WINDOW_HOURS} HOUR)
     GROUP BY ip_address
     HAVING failed_count >= 3
     ORDER BY failed_count DESC
     LIMIT 20"
);
foreach ($res as $r) {
    $bruteForceIps[] = [
        'ip'               => $r['ip_address'],
        'failed_count'     => (int)$r['failed_count'],
        'targeted_accounts'=> (int)$r['targeted_accounts'],
        'first_seen'       => $r['first_seen'],
        'last_seen'        => $r['last_seen'],
    ];
}

// Did any of those IPs land a successful login after their failed run?
// That's the "did the brute-force actually get in" signal.
$ipList = array_column($bruteForceIps, 'ip');
$succeededAfter = [];
if (!empty($ipList)) {
    $placeholders = implode(',', array_fill(0, count($ipList), '?'));
    $types = str_repeat('s', count($ipList));
    $stmt = $conn->prepare(
        "SELECT ip_address, email, created_at
         FROM login_audit
         WHERE success = 1 AND ip_address IN ($placeholders)
           AND created_at >= DATE_SUB(NOW(), INTERVAL {$WINDOW_HOURS} HOUR)
         ORDER BY created_at DESC"
    );
    $stmt->bind_param($types, ...$ipList);
    $stmt->execute();
    $succRes = $stmt->get_result();
    foreach ($succRes as $r) {
        $succeededAfter[$r['ip_address']][] = ['email' => $r['email'], 'time' => $r['created_at']];
    }
}
foreach ($bruteForceIps as &$row) {
    $row['succeeded_after'] = $succeededAfter[$row['ip']] ?? [];
}
unset($row);

// Accounts taking the heaviest hit, regardless of IP spread (covers
// slow/distributed attempts a per-IP threshold alone would miss).
$targetedAccounts = [];
$res = $conn->query(
    "SELECT email,
            COUNT(*) AS failed_count,
            COUNT(DISTINCT ip_address) AS distinct_ips,
            MAX(created_at) AS last_attempt
     FROM login_audit
     WHERE success = 0
       AND email IS NOT NULL AND email <> ''
       AND created_at >= DATE_SUB(NOW(), INTERVAL {$WINDOW_HOURS} HOUR)
     GROUP BY email
     HAVING failed_count >= 3
     ORDER BY failed_count DESC
     LIMIT 15"
);
foreach ($res as $r) {
    $targetedAccounts[] = [
        'email'         => $r['email'],
        'failed_count'  => (int)$r['failed_count'],
        'distinct_ips'  => (int)$r['distinct_ips'],
        'last_attempt'  => $r['last_attempt'],
    ];
}

// Currently locked accounts — real, grounded, same as the stat card.
$lockedAccounts = [];
$res = $conn->query(
    "SELECT email, locked_until FROM users WHERE locked_until IS NOT NULL AND locked_until > NOW()"
);
foreach ($res as $r) {
    $lockedAccounts[] = ['email' => $r['email'], 'locked_until' => $r['locked_until']];
}

$totals = $conn->query(
    "SELECT
        SUM(CASE WHEN success = 0 THEN 1 ELSE 0 END) AS failed_total,
        SUM(CASE WHEN success = 1 THEN 1 ELSE 0 END) AS success_total
     FROM login_audit
     WHERE created_at >= DATE_SUB(NOW(), INTERVAL {$WINDOW_HOURS} HOUR)"
)->fetch_assoc();

$payload = [
    'window_hours'       => $WINDOW_HOURS,
    'failed_total'       => (int)($totals['failed_total'] ?? 0),
    'success_total'       => (int)($totals['success_total'] ?? 0),
    'brute_force_ips'    => $bruteForceIps,
    'targeted_accounts'  => $targetedAccounts,
    'locked_accounts'    => $lockedAccounts,
];

// ---------------------------------------------------------------
// Prompt — strict JSON back, IPs/emails must be copied verbatim from
// the payload so the front end can join AI risk labels back onto the
// real rows rather than trusting invented identifiers.
// ---------------------------------------------------------------
$prompt = <<<'PROMPT'
You are a security analyst reviewing login activity for a small retail
store's staff login system. Here is the last {$window_hours} hours of
login_audit data as JSON:

{$this_json}

Based ONLY on this data, respond with STRICT JSON (no markdown fences,
no commentary outside the JSON) matching exactly this shape:

{
  "summary": "2-3 sentence read on whether this looks like normal staff
              mistypes or an actual brute-force/credential-stuffing pattern",
  "overall_risk": "low | medium | high | critical",
  "flagged_ips": [
    {"ip": "must exactly match an ip in brute_force_ips", "risk": "low | medium | high | critical", "reason": "short reason, mention if it succeeded_after"}
  ],
  "flagged_accounts": [
    {"email": "must exactly match an email in targeted_accounts", "risk": "low | medium | high | critical", "reason": "short reason"}
  ],
  "recommendations": [
    "short, concrete, actionable next step for the admin (e.g. lock an account, block an IP, force password reset, enable MFA)"
  ]
}

Rules:
- Only include IPs in "flagged_ips" that appear in brute_force_ips, and
  only emails in "flagged_accounts" that appear in targeted_accounts —
  copy the string exactly, do not invent or guess any IP or email.
- Treat any IP in brute_force_ips whose "succeeded_after" array is
  non-empty as at least "high" risk — a failed-then-succeeded pattern
  is the strongest signal of a real compromise, not a typo.
- If failed_total is low relative to success_total and no IP/account
  crosses the brute_force_ips / targeted_accounts thresholds, say so
  plainly and return "overall_risk": "low" with empty flagged arrays
  rather than manufacturing concern.
- "recommendations" should have 2-5 items, specific to the flagged
  IPs/accounts above — not generic security advice.
PROMPT;
$prompt = str_replace('{$window_hours}', (string)$WINDOW_HOURS, $prompt);
$prompt = str_replace('{$this_json}', json_encode($payload, JSON_UNESCAPED_UNICODE), $prompt);

$body = json_encode([
    'contents' => [
        ['role' => 'user', 'parts' => [['text' => $prompt]]]
    ],
    'generationConfig' => [
        'temperature'      => 0.2,
        'responseMimeType' => 'application/json',
    ],
]);

function call_gemini_audit(string $url, string $body, int $timeout = 20): array {
    $curlErr = '';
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
        $curlErr  = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (!$errno && $httpCode < 400) {
            return [$raw, $errno, $httpCode, $curlErr];
        }
        // errno set + httpCode 0 = never got a response (DNS/connect/
        // TLS/timeout) — worth one retry same as a 503.
        if (($httpCode === 503 || $httpCode === 0) && $attempt === 0) {
            usleep(500000);
            continue;
        }
        return [$raw, $errno, $httpCode, $curlErr];
    }
    return [$raw, $errno, $httpCode, $curlErr];
}

[$raw, $errno, $httpCode, $curlErr] = call_gemini_audit($GEMINI_URL . '?key=' . urlencode($GEMINI_API_KEY), $body);

if ($errno || $httpCode >= 400 || $raw === false) {
    error_log('Gemini audit-insights error (HTTP ' . $httpCode . ', curl errno ' . $errno . ' ' . $curlErr . '): ' . $raw);

    // Rate-limited, server-side, or connection-level failure — better
    // to hand back the last good read than a hard failure. Still marks
    // it clearly as stale so the front end/admin knows it's not live.
    if ($httpCode === 429 || $httpCode === 503 || $httpCode === 0 || $httpCode >= 500) {
        $latest = null;
        $latestMtime = 0;
        foreach (glob(sys_get_temp_dir() . '/ramyum_audit_insights_*.json') ?: [] as $f) {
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
    $errMsg = $httpCode > 0
        ? 'Gemini request failed (HTTP ' . $httpCode . ').'
        : 'Gemini request failed (connection error' . ($curlErr ? ': ' . $curlErr : '') . ').';
    echo json_encode(['ok' => false, 'error' => $errMsg]);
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
if (!is_array($insights) || !isset($insights['overall_risk'])) {
    http_response_code(502);
    echo json_encode(['ok' => false, 'error' => 'Could not parse Gemini response.']);
    exit;
}

$out = json_encode([
    'ok'            => true,
    'model'         => $GEMINI_MODEL,
    'generated_at'  => (new DateTime())->format('M j, g:i A'),
    // Real, DB-sourced rows — the front end renders these tables as-is
    // and only overlays Gemini's risk badge/reason where it matched.
    'data' => [
        'brute_force_ips'   => $bruteForceIps,
        'targeted_accounts' => $targetedAccounts,
        'locked_accounts'   => $lockedAccounts,
    ],
    'insights' => $insights,
], JSON_UNESCAPED_UNICODE);

@file_put_contents($cacheFile, $out);
echo $out;