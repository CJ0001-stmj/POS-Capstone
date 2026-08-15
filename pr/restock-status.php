<?php
/**
 * Returns the current stage of the logged-in user's own restock requests,
 * so restock.js can refresh progress bars every 30s without a full reload.
 * 
 * Admins/managers also see all cashier-filed requests for monitoring.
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

$userId = (int) $_SESSION['user_id'];
$userRole = $_SESSION['user_role'] ?? 'cashier';
$isReviewer = in_array($userRole, ['admin', 'manager'], true);

if ($isReviewer) {
    // Admins/managers see own + all cashier-filed requests (for monitoring)
    $stmt = $pdo->prepare(
        "SELECT pr.id, pr.batch_id, pr.stage, pr.decline_reason, pr.requested_by_id, 
                u.role, u.email, p.cost AS price
         FROM purchase_requests pr
         LEFT JOIN users u ON u.id = pr.requested_by_id
         LEFT JOIN products p ON p.id = pr.product_id
         WHERE pr.product_id IS NOT NULL 
         AND (pr.requested_by_id = :uid OR u.role = 'cashier')
         ORDER BY pr.created_at DESC LIMIT 50"
    );
    $stmt->execute([':uid' => $userId]);
} else {
    // Cashiers see only own requests
    $stmt = $pdo->prepare(
        "SELECT pr.id, pr.batch_id, pr.stage, pr.decline_reason, pr.requested_by_id, 
                NULL as role, NULL as email, p.cost AS price
         FROM purchase_requests pr
         LEFT JOIN products p ON p.id = pr.product_id
         WHERE pr.requested_by_id = :uid AND pr.product_id IS NOT NULL
         ORDER BY pr.created_at DESC LIMIT 50"
    );
    $stmt->execute([':uid' => $userId]);
}

echo json_encode(['ok' => true, 'requests' => $stmt->fetchAll()]);