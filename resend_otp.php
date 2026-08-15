<?php
session_start();
date_default_timezone_set('Asia/Manila');
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/mailer.php';

const OTP_TTL_MINUTES = 5;
const RESEND_COOLDOWN_SECONDS = 30;

function respond(int $status, array $body): void {
    http_response_code($status);
    echo json_encode($body);
    exit;
}

function generate_otp_code(): string {
    return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['ok' => false, 'message' => 'Method not allowed.']);
}

if (empty($_SESSION['pending_user_id'])) {
    respond(440, ['ok' => false, 'message' => 'Your session expired. Please log in again.', 'redirect' => 'login.html']);
}

$lastSent = (int) ($_SESSION['pending_otp_issued_at'] ?? 0);
if (time() - $lastSent < RESEND_COOLDOWN_SECONDS) {
    $wait = RESEND_COOLDOWN_SECONDS - (time() - $lastSent);
    respond(429, ['ok' => false, 'message' => "Please wait {$wait}s before requesting another code."]);
}

$userId = (int) $_SESSION['pending_user_id'];
$db = get_db_connection();

$userStmt = $db->prepare('SELECT id, email FROM users WHERE id = :id LIMIT 1');
$userStmt->execute([':id' => $userId]);
$user = $userStmt->fetch();
if (!$user) {
    respond(500, ['ok' => false, 'message' => 'Account no longer exists.']);
}

$code = generate_otp_code();
$codeHash = password_hash($code, PASSWORD_DEFAULT);

$db->prepare('DELETE FROM login_otp WHERE user_id = :uid')->execute([':uid' => $userId]);
$insertOtp = $db->prepare('INSERT INTO login_otp (user_id, code_hash, expires_at) VALUES (:uid, :hash, DATE_ADD(NOW(), INTERVAL :ttl MINUTE))');
$insertOtp->execute([':uid' => $userId, ':hash' => $codeHash, ':ttl' => OTP_TTL_MINUTES]);

$sent = send_otp_email($user['email'], $code);
if (!$sent) {
    respond(500, ['ok' => false, 'message' => "Couldn't send code. Try again shortly."]);
}

$_SESSION['pending_otp_issued_at'] = time();

respond(200, ['ok' => true, 'message' => 'New code sent.']);
