<?php
require_once __DIR__ . '/db.php';
session_start();
header('Content-Type: application/json');

// Only admins/managers see early out requests
$userRole = $_SESSION['user_role'] ?? 'cashier';
if (!in_array($userRole, ['admin', 'manager'], true)) {
    echo json_encode(['ok' => false, 'error' => 'unauthorized']);
    exit;
}

$pdo = get_db_connection();

$stmt = $pdo->query(
    "SELECT r.id, u.full_name, u.email, r.scheduled_end, r.reason, r.requested_at
     FROM early_out_requests r
     JOIN users u ON u.id = r.user_id
     WHERE r.status = 'pending'
     ORDER BY r.requested_at DESC"
);
$requests = $stmt->fetchAll();

echo json_encode([
    'ok' => true,
    'count' => count($requests),
    'requests' => array_map(fn($r) => [
        'id' => (int) $r['id'],
        'full_name' => $r['full_name'],
        'email' => $r['email'],
        'scheduled_end' => date('g:i A', strtotime($r['scheduled_end'])),
        'reason' => $r['reason'],
        'requested_at' => $r['requested_at'],
    ], $requests)
]);
