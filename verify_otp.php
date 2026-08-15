<?php
session_start();
date_default_timezone_set('Asia/Manila');
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';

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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['ok' => false, 'message' => 'Method not allowed.']);
}

if (empty($_SESSION['pending_user_id'])) {
    respond(440, ['ok' => false, 'message' => 'Your session expired. Please log in again.', 'redirect' => 'login.html']);
}

$userId = (int) $_SESSION['pending_user_id'];
$pendingEmail = (string) ($_SESSION['pending_user_email'] ?? '');

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$code = trim($input['code'] ?? '');

$db = get_db_connection();

if ($code === '' || !preg_match('/^\d{6}$/', $code)) {
    respond(400, ['ok' => false, 'message' => 'Enter the 6-digit code.']);
}

$stmt = $db->prepare('SELECT id, code_hash, expires_at, attempts FROM login_otp WHERE user_id = :uid ORDER BY id DESC LIMIT 1');
$stmt->execute([':uid' => $userId]);
$otp = $stmt->fetch();

if (!$otp) {
    log_attempt($db, $pendingEmail, false, 'otp_not_found');
    respond(400, ['ok' => false, 'message' => 'No active code. Please request a new one.']);
}

if ($otp['attempts'] >= OTP_MAX_ATTEMPTS) {
    log_attempt($db, $pendingEmail, false, 'otp_too_many_attempts');
    $db->prepare('DELETE FROM login_otp WHERE id = :id')->execute([':id' => $otp['id']]);
    unset($_SESSION['pending_user_id'], $_SESSION['pending_user_email'], $_SESSION['pending_otp_issued_at']);
    respond(429, ['ok' => false, 'message' => 'Too many attempts. Please log in again.', 'redirect' => 'login.html']);
}

if (strtotime($otp['expires_at']) < time()) {
    log_attempt($db, $pendingEmail, false, 'otp_expired');
    respond(400, ['ok' => false, 'message' => 'Code expired. Please request a new one.']);
}

if (!password_verify($code, $otp['code_hash'])) {
    $db->prepare('UPDATE login_otp SET attempts = attempts + 1 WHERE id = :id')->execute([':id' => $otp['id']]);
    log_attempt($db, $pendingEmail, false, 'otp_mismatch');
    respond(401, ['ok' => false, 'message' => 'Incorrect code.']);
}

// Code correct — pull fresh user row and complete login.
$userStmt = $db->prepare('SELECT id, email, role, full_name FROM users WHERE id = :id LIMIT 1');
$userStmt->execute([':id' => $userId]);
$user = $userStmt->fetch();

if (!$user) {
    respond(500, ['ok' => false, 'message' => 'Account no longer exists.']);
}

$db->prepare('DELETE FROM login_otp WHERE user_id = :uid')->execute([':uid' => $userId]);
log_attempt($db, $user['email'], true, 'otp_verified');

session_regenerate_id(true);
unset($_SESSION['pending_user_id'], $_SESSION['pending_user_email'], $_SESSION['pending_otp_issued_at']);
$_SESSION['user_id'] = $user['id'];
$_SESSION['user_email'] = $user['email'];
$_SESSION['user_role'] = $user['role'];
$_SESSION['user_full_name'] = $user['full_name'] ?? '';
$_SESSION['logged_in_at'] = time();

respond(200, [
    'ok' => true,
    'message' => 'Verified.',
    'redirect' => 'dashboard.php',
]);