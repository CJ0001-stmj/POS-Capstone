<?php
require_once __DIR__ . '/db.php';
session_start();
header('Content-Type: application/json');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'not logged in']);
    exit;
}
$userId = $_SESSION['user_id'];
$pdo = get_db_connection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reason = trim($_POST['reason'] ?? '');
    if ($reason === '') {
        echo json_encode(['ok' => false, 'error' => 'reason required']);
        exit;
    }

    // no dupe pending request per cashier
    $chk = $pdo->prepare("SELECT id FROM early_out_requests WHERE user_id = :uid AND status = 'pending'");
    $chk->execute([':uid' => $userId]);
    if ($existing = $chk->fetch()) {
        echo json_encode(['ok' => true, 'request_id' => $existing['id'], 'status' => 'pending']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT shift_end FROM users WHERE id = :uid");
    $stmt->execute([':uid' => $userId]);
    $shiftEnd = $stmt->fetchColumn();

    $ins = $pdo->prepare(
        "INSERT INTO early_out_requests (user_id, scheduled_end, reason)
         VALUES (:uid, :end, :reason)"
    );
    $ins->execute([
        ':uid'    => $userId,
        ':end'    => date('Y-m-d') . ' ' . date('H:i:s', strtotime($shiftEnd)),
        ':reason' => $reason,
    ]);

    echo json_encode(['ok' => true, 'request_id' => $pdo->lastInsertId(), 'status' => 'pending']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $id = (int)($_GET['id'] ?? 0);
    $stmt = $pdo->prepare("SELECT status, admin_notes FROM early_out_requests WHERE id = :id AND user_id = :uid");
    $stmt->execute([':id' => $id, ':uid' => $userId]);
    $row = $stmt->fetch();
    if (!$row) {
        echo json_encode(['ok' => false, 'error' => 'not found']);
        exit;
    }
    echo json_encode(['ok' => true, 'status' => $row['status'], 'admin_notes' => $row['admin_notes']]);
    exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'error' => 'method not allowed']);
