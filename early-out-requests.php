<?php
require_once __DIR__ . '/db.php';
session_start();

$userRole = $_SESSION['user_role'] ?? 'cashier';
$userId   = $_SESSION['user_id'] ?? null;
if (!in_array($userRole, ['admin', 'manager'], true)) {
    http_response_code(403);
    die('You do not have permission to view this page.');
}

$pdo = get_db_connection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_id'])) {
    $reqId  = (int)$_POST['request_id'];
    $action = $_POST['action'] === 'approve' ? 'approved' : 'denied';
    $notes  = trim($_POST['admin_notes'] ?? '');

    $stmt = $pdo->prepare(
        "UPDATE early_out_requests
         SET status = :status, reviewed_by = :rid, reviewed_at = NOW(), admin_notes = :notes
         WHERE id = :id"
    );
    $stmt->execute([
        ':status' => $action,
        ':rid'    => $userId,
        ':notes'  => $notes,
        ':id'     => $reqId,
    ]);

    header('Location: early-out-requests.php');
    exit;
}

$stmt = $pdo->query(
    "SELECT r.*, u.full_name, u.email
     FROM early_out_requests r
     JOIN users u ON u.id = r.user_id
     ORDER BY FIELD(r.status,'pending','approved','denied'), r.requested_at DESC"
);
$requests = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Early Out Requests — RAM-YUM</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="/dashboard.css">
</head>
<body>
<?php include __DIR__ . '/sidebar.php'; ?>
<main class="main-content">
    <div class="page-header">
        <h1><i class="fa-solid fa-door-open"></i> Early Out Requests</h1>
        <p class="subtitle">Cashiers asking to leave before shift end.</p>
    </div>
    <div class="concern-list">
    <?php foreach ($requests as $r): ?>
        <div class="concern-card status-<?= $r['status'] === 'pending' ? 'open' : ($r['status'] === 'approved' ? 'resolved' : 'in_review') ?>">
            <div class="concern-head">
                <strong><?= htmlspecialchars($r['full_name'] ?: $r['email']) ?></strong>
                <span class="status-pill status-<?= htmlspecialchars($r['status']) ?>"><?= ucfirst($r['status']) ?></span>
            </div>
            <p class="concern-meta">Scheduled end <?= htmlspecialchars(date('g:i A', strtotime($r['scheduled_end']))) ?> — requested <?= htmlspecialchars($r['requested_at']) ?></p>
            <p class="concern-body"><?= nl2br(htmlspecialchars($r['reason'])) ?></p>
            <?php if ($r['admin_notes']): ?>
                <p class="concern-resolution"><em>Note:</em> <?= htmlspecialchars($r['admin_notes']) ?></p>
            <?php endif; ?>
            <?php if ($r['status'] === 'pending'): ?>
            <form method="post" class="concern-form">
                <input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
                <input type="text" name="admin_notes" class="resolution-notes-input" placeholder="Note (optional)...">
                <button type="submit" name="action" value="approve"><i class="fa-solid fa-check"></i> Approve</button>
                <button type="submit" name="action" value="deny"><i class="fa-solid fa-xmark"></i> Deny</button>
            </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    <?php if (empty($requests)): ?>
        <p class="empty-row">No requests.</p>
    <?php endif; ?>
    </div>
</main>
</body>
</html>
