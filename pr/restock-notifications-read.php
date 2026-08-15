<?php
/**
 * POST-only, called from notif-bell.js when the user opens the
 * "Restock Updates" tab. Marks all of that user's restock_notifications
 * as read so the badge count clears.
 */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Not logged in.']);
    exit;
}
if (!isset($pdo) || !($pdo instanceof PDO)) {
    require_once __DIR__ . '/../db.php';
    $pdo = get_db_connection();
}

$stmt = $pdo->prepare("UPDATE restock_notifications SET is_read = 1 WHERE user_id = :uid AND is_read = 0");
$stmt->execute([':uid' => (int) $_SESSION['user_id']]);

echo json_encode(['ok' => true]);
