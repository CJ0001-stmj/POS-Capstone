<?php
/**
 * Restock Review Queue — manager/admin only.
 * Missing piece from restock.php's flow: this is where 'requested' rows
 * get moved to 'reviewed' -> 'sent_to_supplier' -> 'delivered', or declined.
 * Calls same restock-actions.php (action=advance / action=decline).
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    header('Location: /index.php');
    exit;
}
$userRole = $userRole ?? ($_SESSION['user_role'] ?? 'cashier');
if (!in_array($userRole, ['admin', 'manager'], true)) {
    http_response_code(403);
    exit('Managers/admins only.');
}
if (!isset($pdo) || !($pdo instanceof PDO)) {
    require_once __DIR__ . '/../db.php';
    $pdo = get_db_connection();
}

// CSRF token for restock-actions.php POSTs (advance/decline/create/create_bulk
// should all check this — see restock-actions.php patch).
if (empty($_SESSION['restock_csrf'])) {
    $_SESSION['restock_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['restock_csrf'];

$userEmail = $userEmail ?? ($_SESSION['user_email'] ?? '');
$initials  = $initials  ?? (isset($userEmail[0]) ? strtoupper(substr($userEmail, 0, 1)) : '');

$ALLOWED_TRANSITIONS = [
    'requested' => 'reviewed',
    'reviewed'  => 'sent_to_supplier',
    'sent_to_supplier' => 'delivered',
];
$STAGE_LABELS = [
    'requested'        => 'Requested',
    'reviewed'         => 'Review',
    'sent_to_supplier' => 'Sent to Supplier',
    'delivered'        => 'Delivered',
];

// Everything still open (not delivered/declined), oldest first so reviewer
// clears backlog in order it came in.
$stmt = $pdo->query(
    "SELECT pr.id, pr.product_id, pr.quantity_requested, pr.stage, pr.created_at,
            pr.requested_by_id, u.email AS requester_email, u.role AS requester_role,
            p.name AS product_name, p.stock_qty, p.low_stock_threshold, p.unit
     FROM purchase_requests pr
     LEFT JOIN products p ON p.id = pr.product_id
     LEFT JOIN users u ON u.id = pr.requested_by_id
     WHERE pr.product_id IS NOT NULL AND pr.stage NOT IN ('delivered', 'declined')
     ORDER BY pr.created_at ASC"
);
$openRequests = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restock Review Queue - RAM-YUM STORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="/dashboard.css">
    <link rel="stylesheet" href="/pr/restock.css">
    <link rel="stylesheet" href="/ai-chatbot.css">
</head>
<body>
<div class="app-shell">
    <?php include __DIR__ . '/../sidebar.php'; ?>

    <div class="main-area">
        <header class="topbar">
            <div style="display:flex; align-items:center; gap:14px;">
                <button class="icon-btn menu-toggle" id="menuToggle" aria-label="Toggle menu">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div class="topbar-greet">
                    <h1>Restock Review Queue</h1>
                    <p>Advance or decline restock requests waiting on your action.</p>
                </div>
            </div>
            <div class="topbar-actions">
                <div class="user-chip">
                    <div class="avatar"><?= htmlspecialchars($initials) ?></div>
                    <div class="who">
                        <strong><?= htmlspecialchars(explode('@', $userEmail)[0]) ?></strong>
                        <span><?= htmlspecialchars(ucfirst($userRole)) ?></span>
                    </div>
                </div>
            </div>
        </header>

        <main class="content">
            <div class="restock-list" id="reviewQueueList" data-csrf="<?= htmlspecialchars($csrfToken) ?>">
                <?php if (empty($openRequests)): ?>
                    <p class="empty-note" id="reviewQueueEmpty">Nothing waiting on review right now.</p>
                <?php endif; ?>
                <?php foreach ($openRequests as $r): ?>
                    <?php
                        $nextStage = $ALLOWED_TRANSITIONS[$r['stage']] ?? null;
                        $low = (int)$r['stock_qty'] <= (int)$r['low_stock_threshold'];
                    ?>
                    <div class="restock-request-row" data-request-id="<?= (int)$r['id'] ?>" data-stage="<?= htmlspecialchars($r['stage']) ?>">
                        <div class="restock-request-info">
                            <strong>
                                <?= htmlspecialchars($r['product_name'] ?? 'Unknown product') ?>
                                <span class="restock-role-badge role-<?= htmlspecialchars($r['requester_role'] ?? 'unknown') ?>">
                                    <?= htmlspecialchars(ucfirst($r['requester_role'] ?? 'Unknown')) ?>
                                </span>
                            </strong>
                            <span>
                                Requested by <?= htmlspecialchars(explode('@', $r['requester_email'] ?? '')[0] ?: 'unknown') ?>
                                &middot; Qty: <?= (int)$r['quantity_requested'] ?>
                                &middot; Filed <?= htmlspecialchars(date('M j, g:i A', strtotime($r['created_at']))) ?>
                                &middot; Stage: <?= htmlspecialchars($STAGE_LABELS[$r['stage']] ?? $r['stage']) ?>
                            </span>
                            <span class="restock-avail <?= $low ? 'low' : 'ok' ?>">
                                Current stock: <?= (int)$r['stock_qty'] ?> <?= htmlspecialchars($r['unit'] ?? '') ?>
                                (threshold <?= (int)$r['low_stock_threshold'] ?>)
                            </span>
                        </div>
                        <div class="restock-reviewer-actions">
                            <?php if ($r['stage'] === 'sent_to_supplier'): ?>
                                <input type="number" min="0" class="restock-item-qty restock-qty-received"
                                       placeholder="Qty received" style="width:120px;">
                            <?php endif; ?>
                            <?php if ($nextStage): ?>
                                <button type="button" class="btn-advance" data-to-stage="<?= htmlspecialchars($nextStage) ?>">
                                    <i class="fa-solid fa-forward"></i> Advance to <?= htmlspecialchars($STAGE_LABELS[$nextStage] ?? $nextStage) ?>
                                </button>
                            <?php endif; ?>
                            <button type="button" class="btn-decline">
                                <i class="fa-solid fa-ban"></i> Decline
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>
</div>

<script src="/sidebar.js"></script>
<script src="/pr/restock-review.js"></script>
<?php include __DIR__ . '/../ai-chatbot-widget.php'; ?>
</body>
</html>