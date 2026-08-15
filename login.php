<?php
session_start();
date_default_timezone_set('Asia/Manila'); // store's local time - keeps "time in" accurate for shift monitoring
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/mailer.php';

const MAX_FAILED_ATTEMPTS = 5;
const LOCKOUT_MINUTES = 15;
const OTP_TTL_MINUTES = 5;
const OTP_MAX_ATTEMPTS = 5;

function respond(int $status, array $body): void {
    http_response_code($status);
    echo json_encode($body);
    exit;
}

function log_attempt(PDO $db, string $email, bool $success, string $reason): void {
    $stmt = $db->prepare('INSERT INTO login_audit (email, success, reason, ip_address, user_agent) VALUES (:email, :success, :reason, :ip, :ua)');
    $stmt->execute([
        ':email'   => strtolower($email),
        ':success' => $success ? 1 : 0,
        ':reason'  => $reason,
        ':ip'      => $_SERVER['REMOTE_ADDR'] ?? null,
        ':ua'      => $_SERVER['HTTP_USER_AGENT'] ?? null,
    ]);
}

function generate_otp_code(): string {
    // 6-digit, zero-padded, cryptographically random
    return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['ok' => false, 'message' => 'Method not allowed.']);
}

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$email = trim($input['email'] ?? '');
$password = trim($input['password'] ?? '');

$db = get_db_connection();

if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    log_attempt($db, $email, false, 'invalid_email_format');
    respond(400, ['ok' => false, 'message' => 'Please enter a valid email address.']);
}

$stmt = $db->prepare('SELECT id, email, password_hash, role, full_name, failed_attempts, locked_until FROM users WHERE email = :email LIMIT 1');
$stmt->execute([':email' => strtolower($email)]);
$user = $stmt->fetch();

if (!$user) {
    log_attempt($db, $email, false, 'user_not_found');
    respond(401, ['ok' => false, 'message' => 'Invalid email or password.']);
}

if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
    log_attempt($db, $email, false, 'account_locked');
    respond(423, ['ok' => false, 'message' => 'Account temporarily locked.']);
}

if (!password_verify($password, $user['password_hash'])) {
    $attempts = (int) $user['failed_attempts'] + 1;
    if ($attempts >= MAX_FAILED_ATTEMPTS) {
        $lockStmt = $db->prepare('UPDATE users SET failed_attempts = :a, locked_until = DATE_ADD(NOW(), INTERVAL :m MINUTE) WHERE id = :id');
        $lockStmt->execute([':a' => $attempts, ':m' => LOCKOUT_MINUTES, ':id' => $user['id']]);
    } else {
        $failStmt = $db->prepare('UPDATE users SET failed_attempts = :a WHERE id = :id');
        $failStmt->execute([':a' => $attempts, ':id' => $user['id']]);
    }
    log_attempt($db, $email, false, 'invalid_password');
    respond(401, ['ok' => false, 'message' => 'Invalid email or password.']);
}

// Password correct — don't fully log in yet. Issue an OTP and require verification.
$code = generate_otp_code();
$codeHash = password_hash($code, PASSWORD_DEFAULT);

// Invalidate any previous outstanding codes for this user, then insert a fresh one.
$db->prepare('DELETE FROM login_otp WHERE user_id = :uid')->execute([':uid' => $user['id']]);
$insertOtp = $db->prepare('INSERT INTO login_otp (user_id, code_hash, expires_at) VALUES (:uid, :hash, DATE_ADD(NOW(), INTERVAL :ttl MINUTE))');
$insertOtp->execute([':uid' => $user['id'], ':hash' => $codeHash, ':ttl' => OTP_TTL_MINUTES]);

$sent = send_otp_email($user['email'], $code);
if (!$sent) {
    log_attempt($db, $email, false, 'otp_send_failed');
    respond(500, ['ok' => false, 'message' => "Couldn't send verification code. Please try again."]);
}

// Reset failed_attempts now that password stage passed.
$db->prepare('UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = :id')->execute([':id' => $user['id']]);

// Temporary, pre-authentication session state — NOT a logged-in session yet.
session_regenerate_id(true);
$_SESSION['pending_user_id'] = $user['id'];
$_SESSION['pending_user_email'] = $user['email'];
$_SESSION['pending_otp_issued_at'] = time();
unset($_SESSION['user_id'], $_SESSION['user_email'], $_SESSION['user_role'], $_SESSION['logged_in_at']);

log_attempt($db, $email, true, 'otp_sent');

respond(200, [
    'ok' => true,
    'message' => 'Verification code sent to your email.',
    'needs_otp' => true,
    'redirect' => 'verify.php',
]);