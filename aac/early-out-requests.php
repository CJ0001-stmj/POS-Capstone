<?php
/**
 * Audit & Access > Early Out Requests
 * Admin/manager review queue for cashier early-logout requests.
 * Handles a POST to approve/deny with optional note.
 */
require_once __DIR__ . '/../db.php';
session_start();

// Idle session timeout — kill session after 10 min no activity
$SESSION_IDLE_LIMIT = 600; // seconds (10 min)
if (!empty($_SESSION['user_id']) && isset($_SESSION['last_activity'])) {
    if (time() - $_SESSION['last_activity'] > $SESSION_IDLE_LIMIT) {
        $_SESSION = [];
        session_destroy();
        header('Location: /index.php?timeout=1');
        exit;
    }
}
$_SESSION['last_activity'] = time();

$userEmail = $_SESSION['user_email'] ?? null;
$userRole  = $_SESSION['user_role'] ?? 'cashier';
$userId    = $_SESSION['user_id'] ?? null;

if (!$userEmail) {
    header('Location: /login.php');
    exit;
}
if (!in_array($userRole, ['admin', 'manager'], true)) {
    http_response_code(403);
    die('You do not have permission to view this page.');
}

// Pull full_name fresh from DB every load — session only holds email/role
// from login time.
$nameStmt = $conn->prepare("SELECT full_name FROM users WHERE id = ?");
$nameStmt->bind_param('i', $userId);
$nameStmt->execute();
$userFullName = $nameStmt->get_result()->fetch_assoc()['full_name'] ?? null;
$displayName  = $userFullName ?: explode('@', $userEmail)[0];
$initials     = strtoupper(substr($displayName, 0, 1));

// Mask emails shown in admin-only panels — j***@gmail.com instead of
// full address. Same convention as user.js / audit-insights.js.
function maskEmailPhp(?string $email): string {
    if (!$email) return '';
    $parts = explode('@', $email);
    if (count($parts) !== 2) return $email;
    return $parts[0][0] . '***@' . $parts[1];
}

// Handle approve/deny action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_id'])) {
    $reqId  = (int)$_POST['request_id'];
    $action = ($_POST['action'] ?? '') === 'approve' ? 'approved' : 'denied';
    $notes  = trim($_POST['admin_notes'] ?? '');

    $stmt = $conn->prepare(
        "UPDATE early_out_requests
         SET status = ?, reviewed_by = ?, reviewed_at = NOW(), admin_notes = ?
         WHERE id = ?"
    );
    $stmt->bind_param('sisi', $action, $userId, $notes, $reqId);
    $stmt->execute();
    $stmt->close();

    header('Location: early-out-requests.php');
    exit;
}

$statusFilter = $_GET['status'] ?? '';
$where = '';
if (in_array($statusFilter, ['pending', 'approved', 'denied'], true)) {
    $where = "WHERE r.status = '" . $conn->real_escape_string($statusFilter) . "'";
}

$requests = $conn->query(
    "SELECT r.*, u.full_name, u.email
     FROM early_out_requests r
     JOIN users u ON u.id = r.user_id
     $where
     ORDER BY FIELD(r.status,'pending','approved','denied'), r.requested_at DESC"
)->fetch_all(MYSQLI_ASSOC);

$pendingCount = $conn->query("SELECT COUNT(*) c FROM early_out_requests WHERE status = 'pending'")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Early Out Requests — RAM-YUM</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="/dashboard.css">
<link rel="stylesheet" href="/aac/audit-access.css">
<link rel="stylesheet" href="/../idle-timeout.css">
<link rel="stylesheet" href="/ai-chatbot.css">
</head>
<body>
<?php include __DIR__ . '/../sidebar.php'; ?>

<main class="main-content">
    <header class="topbar">
        <div style="display:flex; align-items:center; gap:14px;">
            <button class="icon-btn menu-toggle" id="menuToggle" aria-label="Toggle menu">
                <i class="fa-solid fa-bars"></i>
            </button>
                <button class="icon-btn sidebar-collapse-btn" id="sidebarCollapseBtn" aria-label="Collapse sidebar">
                    <i class="fa-solid fa-angles-left"></i>
                </button>
            <div class="topbar-greet">
                <h1>Early Out Requests</h1>
                <p>Cashiers asking to leave before shift end.</p>
            </div>
        </div>
        <div class="topbar-actions">
            <?php include __DIR__ . '/../notif-bell.php'; ?>
            <div class="user-chip">
                <div class="avatar"><?= htmlspecialchars($initials) ?></div>
                <div class="who">
                    <strong><?= htmlspecialchars($displayName) ?></strong>
                    <span><?= htmlspecialchars(ucfirst($userRole)) ?></span>
                </div>
                <a href="/../logout.php" class="logout-link" title="Log out"><i class="fa-solid fa-right-from-bracket"></i></a>
            </div>
        </div>
    </header>

    <div class="page-header">
        <h1><i class="fa-solid fa-door-open"></i> Early Out Requests <?php if ($pendingCount): ?><span class="badge-count"><?= (int)$pendingCount ?> pending</span><?php endif; ?></h1>
        <p class="subtitle">Approve or deny cashiers leaving before their scheduled shift end.</p>
    </div>

    <div class="filters-bar">
        <a href="early-out-requests.php" class="<?= $statusFilter === '' ? 'active' : '' ?>">All</a>
        <a href="early-out-requests.php?status=pending" class="<?= $statusFilter === 'pending' ? 'active' : '' ?>">Pending</a>
        <a href="early-out-requests.php?status=approved" class="<?= $statusFilter === 'approved' ? 'active' : '' ?>">Approved</a>
        <a href="early-out-requests.php?status=denied" class="<?= $statusFilter === 'denied' ? 'active' : '' ?>">Denied</a>
    </div>

    <div class="concern-list">
    <?php foreach ($requests as $r):
        $cardStatus = $r['status'] === 'pending' ? 'open' : ($r['status'] === 'approved' ? 'resolved' : 'in_review');
    ?>
        <div class="concern-card status-<?= $cardStatus ?>">
            <div class="concern-head">
                <strong><?= htmlspecialchars($r['full_name'] ?: maskEmailPhp($r['email'])) ?></strong>
                <span class="status-pill status-<?= $cardStatus ?>"><?= ucfirst($r['status']) ?></span>
            </div>
            <p class="concern-meta">
                Scheduled end <?= htmlspecialchars(date('g:i A', strtotime($r['scheduled_end']))) ?>
                — requested <?= htmlspecialchars($r['requested_at']) ?>
                <?php if ($r['reviewed_at']): ?> — reviewed <?= htmlspecialchars($r['reviewed_at']) ?><?php endif; ?>
            </p>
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
        <p class="empty-row">No requests to show.</p>
    <?php endif; ?>
    </div>
</main>
<script src="/sidebar.js"></script>
<script src="/notif-bell.js"></script>
<script src="/../idle-timeout.js"></script>
<?php include __DIR__ . '/../ai-chatbot-widget.php'; ?>
</body>
</html>
