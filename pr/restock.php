<?php
/**
 * Restock Request sub-module (part of Purchase Requests).
 *
 * Any logged-in staff can raise a restock request against a low-stock
 * product. This system is vendor-facing only — the supplier and
 * inventory side evaluate and progress the request; there is no
 * internal manager/admin review queue here.
 * A 4-step progress bar (Requested -> Reviewed -> Sent to Supplier ->
 * Delivered) gives the requester visibility into where things stand.
 *
 * Expects session-backed $pdo / $userEmail / $userRole / $initials same
 * as dashboard.php / dashboard-cashier.php. Falls back to db.php if not
 * already in scope so this file also works stand-alone.
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    header('Location: /index.php');
    exit;
}

// Idle session timeout — kill session after 10 min no activity, same
// $SESSION_IDLE_LIMIT dashboard.php uses (must match idle-timeout.js's
// IDLE_LIMIT_MS on the front end too).
$SESSION_IDLE_LIMIT = 600; // seconds (10 min)
if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > $SESSION_IDLE_LIMIT) {
    $_SESSION = [];
    session_destroy();
    header('Location: /index.php?timeout=1');
    exit;
}
$_SESSION['last_activity'] = time();

if (!isset($pdo) || !($pdo instanceof PDO)) {
    require_once __DIR__ . '/../db.php';
    $pdo = get_db_connection();
}
if (!function_exists('peso')) {
    function peso($n): string { return '₱' . number_format((float)$n, 0); }
}

$userId    = (int) $_SESSION['user_id'];
$userEmail = $userEmail ?? ($_SESSION['user_email'] ?? '');
$userRole  = $userRole  ?? ($_SESSION['user_role'] ?? 'cashier');

// Pull full_name (and role) fresh from DB every load — session only holds
// email/role from login time, so a name/role edited later in User Access
// Control wouldn't show here without this until re-login.
$nameStmt = $pdo->prepare('SELECT full_name, role FROM users WHERE id = :uid');
$nameStmt->execute([':uid' => $userId]);
$meRow = $nameStmt->fetch();
$userFullName = $meRow['full_name'] ?? null;
$userRole     = $meRow['role'] ?? $userRole;
$displayName  = $userFullName ?: explode('@', $userEmail)[0];
$initials     = strtoupper(substr($displayName, 0, 1));

// CSRF token for restock-actions.php POSTs — checked there on every action.
if (empty($_SESSION['restock_csrf'])) {
    $_SESSION['restock_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['restock_csrf'];

// Stage order drives the progress bar. Declined is terminal/off-track,
// shown separately rather than as a bar step.
$STAGE_STEPS = ['requested' => 0, 'reviewed' => 1, 'sent_to_supplier' => 2, 'delivered' => 3];
$STAGE_LABELS = [
    'requested'        => 'Requested',
    'reviewed'         => 'Reviewed',
    'sent_to_supplier' => 'Sent to Supplier',
    'delivered'        => 'Delivered',
];

// ---- Low-stock products (the pool a request can be raised against) ----
// Grouped by category for easier navigation (like POS).
$lowStock = $pdo->query(
    "SELECT p.id, p.name, p.stock_qty, p.low_stock_threshold, p.cost, c.name AS category
     FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.stock_qty <= 200
     ORDER BY c.name ASC, p.stock_qty ASC"
)->fetchAll();

// Group by category
$lowStockByCategory = [];
foreach ($lowStock as $p) {
    $cat = $p['category'] ?? 'Uncategorized';
    if (!isset($lowStockByCategory[$cat])) {
        $lowStockByCategory[$cat] = [];
    }
    $lowStockByCategory[$cat][] = $p;
}

// ---- This user's own restock requests (progress bar list) ----
$stmt = $pdo->prepare(
    "SELECT pr.id, pr.batch_id, pr.product_id, pr.quantity_requested, pr.stage, pr.supplier_note,
            pr.decline_reason, pr.created_at, pr.reviewed_at, pr.sent_at, pr.delivered_at,
            p.name AS product_name, p.stock_qty AS current_stock, p.unit, p.cost
     FROM purchase_requests pr
     LEFT JOIN products p ON p.id = pr.product_id
     WHERE pr.requested_by_id = :uid AND pr.product_id IS NOT NULL
     ORDER BY pr.created_at DESC
     LIMIT 50"
);
$stmt->execute([':uid' => $userId]);
$myRequests = $stmt->fetchAll();

// Group into batches (single create = batch of 1) so the UI shows one
// progress bar per submission instead of one per product row.
$myBatches = [];
foreach ($myRequests as $r) {
    $bid = $r['batch_id'] ?: ('legacy-' . $r['id']); // pre-migration rows have no batch_id
    if (!isset($myBatches[$bid])) $myBatches[$bid] = [];
    $myBatches[$bid][] = $r;
}

// Overall stage for a batch: furthest-behind non-declined item, or
// 'declined' only if every item in it was declined.
function batch_overall_stage(array $items, array $steps): string {
    $activeSteps = [];
    foreach ($items as $it) {
        if ($it['stage'] === 'declined') continue;
        $activeSteps[] = $steps[$it['stage']] ?? 0;
    }
    if (empty($activeSteps)) return 'declined';
    $minStep = min($activeSteps);
    return array_search($minStep, $steps, true) ?: 'requested';
}

function progress_bar_html(string $stage, array $steps, array $labels): string {
    if ($stage === 'declined') {
        return '<div class="restock-progress declined"><i class="fa-solid fa-circle-xmark"></i> Declined</div>';
    }
    $current = $steps[$stage] ?? 0;
    $html = '<div class="restock-progress" role="progressbar" aria-valuenow="' . $current
          . '" aria-valuemin="0" aria-valuemax="' . (count($steps) - 1) . '">';
    $i = 0;
    foreach ($labels as $key => $label) {
        $state = $i < $current ? 'done' : ($i === $current ? 'active' : 'pending');
        $html .= '<div class="restock-step ' . $state . '">'
               . '<span class="restock-dot"></span><span class="restock-step-label">' . htmlspecialchars($label) . '</span>'
               . '</div>';
        if ($i < count($labels) - 1) {
            $fillClass = $i < $current ? 'filled' : '';
            $html .= '<span class="restock-line ' . $fillClass . '"></span>';
        }
        $i++;
    }
    $html .= '</div>';
    return $html;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restock Requests - RAM-YUM STORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="/dashboard.css">
    <link rel="stylesheet" href="/idle-timeout.css">
    <link rel="stylesheet" href="/pr/restock.css">
    <link rel="stylesheet" href="/ai-chatbot.css">
</head>
<body>
<div class="app-shell">
    <?php include __DIR__ . '/../' . ($userRole === 'cashier' ? 'sidebar-cashier.php' : 'sidebar.php'); ?>

    <div class="main-area">
        <header class="topbar">
            <div style="display:flex; align-items:center; gap:14px;">
                <button class="icon-btn menu-toggle" id="menuToggle" aria-label="Toggle menu">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <button class="icon-btn sidebar-collapse-btn" id="sidebarCollapseBtn" aria-label="Collapse sidebar">
                    <i class="fa-solid fa-angles-left"></i>
                </button>
                <div class="topbar-greet">
                    <h1>Restock Requests</h1>
                    <p>Raise and track restock requests for low-stock products.</p>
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
                    <a href="/logout.php" class="logout-link" title="Log out"><i class="fa-solid fa-right-from-bracket"></i></a>
                </div>
            </div>
        </header>

        <main class="content">

            <!-- ===== Action navigator (tabs) ===== -->
            <nav class="restock-nav" role="tablist">
                <button type="button" class="restock-nav-btn active" data-tab="lowstock" role="tab" aria-selected="true">
                    <i class="fa-solid fa-boxes-stacked"></i> Low Stock
                    <span class="restock-nav-count"><?= count($lowStock) ?></span>
                </button>
                <button type="button" class="restock-nav-btn" data-tab="myrequests" role="tab" aria-selected="false">
                    <i class="fa-solid fa-clipboard-list"></i> My Requests
                    <span class="restock-nav-count"><?= count($myRequests) ?></span>
                </button>
            </nav>

            <!-- ===== Low stock -> raise requests in bulk ===== -->
            <section class="restock-tab-panel active" id="tab-lowstock" role="tabpanel">
                <p class="restock-bulk-hint">Tick as many products as you need, set quantities, then send them in one request instead of one at a time.</p>
                <form id="restockBulkForm" data-csrf="<?= htmlspecialchars($csrfToken) ?>">
                    <?php if (empty($lowStock)): ?>
                        <p class="empty-note">Nothing below threshold right now.</p>
                    <?php else: ?>
                        <div class="restock-category-tabs" role="tablist">
                            <?php $firstCat = true; foreach ($lowStockByCategory as $category => $products): ?>
                                <button type="button"
                                        class="restock-category-tab-btn<?= $firstCat ? ' active' : '' ?>"
                                        data-category="<?= htmlspecialchars($category) ?>"
                                        role="tab" aria-selected="<?= $firstCat ? 'true' : 'false' ?>">
                                    <?= htmlspecialchars($category) ?>
                                    <span class="category-count"><?= count($products) ?></span>
                                </button>
                            <?php $firstCat = false; endforeach; ?>
                        </div>
                        <?php $firstCat = true; foreach ($lowStockByCategory as $category => $products): ?>
                            <div class="restock-product-list restock-category-panel<?= $firstCat ? ' active' : '' ?>"
                                 id="category-<?= htmlspecialchars($category) ?>" role="tabpanel">
                                <?php foreach ($products as $p): ?>
                                    <label class="restock-product-row restock-selectable" data-product-id="<?= (int)$p['id'] ?>">
                                        <span class="restock-check">
                                            <input type="checkbox" class="restock-item-check" value="<?= (int)$p['id'] ?>">
                                        </span>
                                        <span class="restock-product-name">
                                            <strong><?= htmlspecialchars($p['name']) ?></strong>
                                            <span class="restock-product-sub">Threshold: <?= (int)$p['low_stock_threshold'] ?> &middot; Price: <?= peso($p['cost']) ?></span>
                                        </span>
                                        <span class="restock-stock-badge low">
                                            <?= (int)$p['stock_qty'] ?> <?= htmlspecialchars($p['unit'] ?? '') ?> left
                                        </span>
                                        <input type="number" class="restock-item-qty" name="quantity" min="1"
                                               value="<?= max(1, 200 - (int)$p['stock_qty']) ?>"
                                               placeholder="Qty" disabled>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php $firstCat = false; endforeach; ?>
                    <?php endif; ?>
                    <div class="restock-bulk-bar" id="restockBulkBar">
                        <span id="restockBulkCount">0 selected</span>
                        <button type="submit" class="btn-restock-request" id="restockBulkSubmit" disabled>
                            <i class="fa-solid fa-paper-plane"></i> Review &amp; request restock
                        </button>
                    </div>
                </form>
            </section>

            <!-- ===== My requests, grouped as one card per submission ===== -->
            <section class="restock-tab-panel" id="tab-myrequests" role="tabpanel" hidden>
                <div class="restock-list" id="myRequestsList">
                    <?php if (empty($myBatches)): ?>
                        <p class="empty-note" id="myRequestsEmpty">No restock requests yet.</p>
                    <?php endif; ?>
                    <?php foreach ($myBatches as $bid => $items): ?>
                        <?php
                            $overallStage = batch_overall_stage($items, $STAGE_STEPS);
                            $declinedCount = count(array_filter($items, fn($it) => $it['stage'] === 'declined'));
                            $firstFiled = $items[0]['created_at'];
                        ?>
                        <div class="restock-batch-card" data-batch-id="<?= htmlspecialchars($bid) ?>">
                            <button type="button" class="restock-batch-header restock-batch-toggle collapsed">
                                <div class="restock-batch-meta">
                                    <strong><i class="fa-solid fa-chevron-down restock-batch-chevron"></i> <?= count($items) ?> item<?= count($items) === 1 ? '' : 's' ?> requested</strong>
                                    <span>Filed <?= htmlspecialchars(date('M j, g:i A', strtotime($firstFiled))) ?>
                                        <?php if ($declinedCount > 0): ?>
                                            &middot; <span class="restock-decline-note"><?= $declinedCount ?> item<?= $declinedCount === 1 ? '' : 's' ?> declined</span>
                                        <?php endif; ?>
                                    </span>
                                </div>
                                <?= progress_bar_html($overallStage, $STAGE_STEPS, $STAGE_LABELS) ?>
                            </button>
                            <div class="restock-batch-items collapsed">
                                <?php foreach ($items as $r): ?>
                                    <div class="restock-batch-item" data-request-id="<?= (int)$r['id'] ?>" data-stage="<?= htmlspecialchars($r['stage']) ?>">
                                        <span class="restock-batch-item-name"><?= htmlspecialchars($r['product_name'] ?? 'Unknown product') ?></span>
                                        <span class="restock-batch-item-qty">Qty <?= (int)$r['quantity_requested'] ?> &middot; <?= peso($r['cost']) ?> each</span>
                                        <span class="restock-stage-badge stage-<?= htmlspecialchars($r['stage']) ?>">
                                            <?= htmlspecialchars($STAGE_LABELS[$r['stage']] ?? ucfirst($r['stage'])) ?>
                                        </span>
                                        <?php if ($r['stage'] === 'declined' && $r['decline_reason']): ?>
                                            <span class="restock-decline-note"><?= htmlspecialchars($r['decline_reason']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

        </main>
    </div>
</div>

<!-- ===== Confirm Purchase Request modal — summarizes qty per product before it actually posts, same feel as the POS checkout confirm ===== -->
<div class="restock-modal-overlay" id="restockConfirmOverlay">
    <div class="restock-modal">
        <h3><i class="fa-solid fa-clipboard-check"></i> Confirm Purchase Request</h3>
        <p class="restock-modal-sub">Review the items and quantities below before sending this in.</p>
        <div class="restock-modal-items" id="restockConfirmItems"></div>
        <div class="restock-modal-total">
            <span>Total items</span>
            <span id="restockConfirmTotalQty">0</span>
        </div>
        <div class="restock-modal-actions">
            <button type="button" class="btn-restock-cancel" id="restockConfirmCancel">Cancel</button>
            <button type="button" class="btn-restock-confirm" id="restockConfirmSubmit">
                <i class="fa-solid fa-paper-plane"></i> Confirm &amp; Send
            </button>
        </div>
    </div>
</div>

<script src="/sidebar.js"></script>
<script src="/notif-bell.js"></script>
<script src="/idle-timeout.js"></script>
<script src="/pr/restock.js"></script>
<?php include __DIR__ . '/../ai-chatbot-widget.php'; ?>
</body>
</html>