<?php
/**
 * POST-only. Confirms a manager/admin's password to approve a cashier
 * action (right now: voiding a receipt on receipt-history.php) without
 * switching the current session to that supervisor's account.
 *
 * Caller must already be logged in as *some* user — this isn't a login
 * endpoint, it's a "someone with authority is standing here approving
 * this" check. Rate-limited per session to slow down guessing.
 *
 * POST { password }
 * Returns JSON: { ok, approver_id?, approver_name?, error? }
 */
session_start();
header('Content-Type: application/json');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Not logged in.']);
    exit;
}
require_once __DIR__ . '/../db.php';
$pdo = get_db_connection();

// Simple per-session throttle — 5 tries per 5 minutes, same idea as the
// cashier login lockout, scoped to this approval flow only.
$_SESSION['supervisor_attempts'] = $_SESSION['supervisor_attempts'] ?? [];
$_SESSION['supervisor_attempts'] = array_filter(
    $_SESSION['supervisor_attempts'],
    fn($t) => $t > time() - 300
);
if (count($_SESSION['supervisor_attempts']) >= 5) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'Too many attempts. Wait a few minutes and try again.']);
    exit;
}

$password = (string) ($_POST['password'] ?? '');
if ($password === '') {
    echo json_encode(['ok' => false, 'error' => 'Password is required.']);
    exit;
}

// No email up front — check the password against every manager/admin
// account and take whichever one it matches. Fine at this store's scale
// (handful of supervisor accounts); password_verify is the slow step
// either way, so this doesn't meaningfully change the cost of guessing.
$stmt = $pdo->query("SELECT id, full_name, email, password_hash FROM users WHERE role IN ('admin','manager')");
$approver = null;
foreach ($stmt->fetchAll() as $u) {
    if (password_verify($password, $u['password_hash'])) {
        $approver = $u;
        break;
    }
}

if (!$approver) {
    $_SESSION['supervisor_attempts'][] = time();
    echo json_encode(['ok' => false, 'error' => 'Password did not match any manager/admin account.']);
    exit;
}

// Successful check clears the throttle window.
$_SESSION['supervisor_attempts'] = [];

echo json_encode([
    'ok' => true,
    'approver_id' => (int) $approver['id'],
    'approver_name' => $approver['full_name'] ?: explode('@', $approver['email'])[0],
]);