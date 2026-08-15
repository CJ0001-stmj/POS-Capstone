<?php
/**
 * Shared notification bell — include from any page's <header class="topbar">,
 * inside .topbar-actions, BEFORE the .user-chip div, e.g.:
 *
 *     <div class="topbar-actions">
 *         <?php include __DIR__ . '/notif-bell.php'; ?>
 *         <div class="user-chip">...</div>
 *     </div>
 *
 * Needs session_start() + db.php already required by the including page
 * (same convention as sidebar.php). Pulls its own PDO connection so it
 * doesn't care whether the page's local var is $pdo, $db, etc.
 * Requires notif-bell.js (loaded after sidebar.js) to wire up the click/tab
 * behavior, and dashboard.css (already loaded on every page) for styling.
 */

$__notifPdo = get_db_connection();

$stmt = $__notifPdo->prepare(
    "SELECT subject, submitted_by_email, status, created_at
     FROM staff_concerns
     WHERE status IN ('open', 'in_review')
     ORDER BY FIELD(status, 'open', 'in_review'), created_at DESC
     LIMIT 5"
);
$stmt->execute();
$__notifConcerns = $stmt->fetchAll();
$__openConcernCount = (int) $__notifPdo->query("SELECT COUNT(*) c FROM staff_concerns WHERE status = 'open'")->fetch()['c'];

$__notifTimeInOut = [];
$stmt = $__notifPdo->query(
    "SELECT u.email, u.role, la.last_login
     FROM users u
     JOIN (
         SELECT email, MAX(created_at) AS last_login
         FROM login_audit
         WHERE success = 1
         GROUP BY email
     ) la ON la.email = u.email
     ORDER BY la.last_login DESC
     LIMIT 5"
);
$__today = (new DateTime())->format('Y-m-d');
foreach ($stmt->fetchAll() as $row) {
    $lastLogin = new DateTime($row['last_login']);
    $__notifTimeInOut[] = [
        'name'   => explode('@', $row['email'])[0],
        'role'   => ucfirst($row['role']),
        'status' => $lastLogin->format('Y-m-d') === $__today ? 'active' : 'offline',
        'note'   => 'Last login ' . $lastLogin->format('M j, g:i A'),
    ];
}

$stmt = $__notifPdo->query(
    "SELECT si.product_name AS name, SUM(si.quantity) AS units, SUM(si.line_total) AS revenue
     FROM sale_items si
     JOIN sales s ON s.id = si.sale_id
     WHERE s.status = 'completed'
     GROUP BY si.product_name
     ORDER BY revenue DESC
     LIMIT 5"
);
$__notifTopProducts = [];
$__rank = 1;
foreach ($stmt->fetchAll() as $row) {
    $__notifTopProducts[] = [
        'rank'    => $__rank++,
        'name'    => $row['name'],
        'units'   => (int) $row['units'],
        'revenue' => '₱' . number_format((float) $row['revenue'], 0),
    ];
}

$stmt = $__notifPdo->query(
    "SELECT pr.id, p.name AS product_name, pr.quantity_requested, u.email AS requested_by_email, pr.created_at
     FROM purchase_requests pr
     LEFT JOIN products p ON p.id = pr.product_id
     LEFT JOIN users u ON u.id = pr.requested_by_id
     WHERE pr.status = 'pending'
     ORDER BY pr.created_at DESC
     LIMIT 5"
);
$__notifPurchaseRequests = $stmt->fetchAll();
$__pendingPrCount = (int) $__notifPdo->query("SELECT COUNT(*) c FROM purchase_requests WHERE status = 'pending'")->fetch()['c'];

$stmt = $__notifPdo->query(
    "SELECT email, ip_address, created_at
     FROM login_audit
     WHERE success = 1
     ORDER BY created_at DESC
     LIMIT 5"
);
$__notifRecentLogins = $stmt->fetchAll();
$__recentLoginCount = (int) $__notifPdo->query("SELECT COUNT(*) c FROM login_audit WHERE success = 1 AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)")->fetch()['c'];

// Restock progress pings for the logged-in user (fired by restock-actions.php
// on every requested/reviewed/sent_to_supplier/delivered/declined change).
$__notifRestockUpdates = [];
$__unreadRestockCount = 0;
if (isset($_SESSION['user_id'])) {
    $stmt = $__notifPdo->prepare(
        "SELECT id, request_id, stage, message, is_read, created_at
         FROM restock_notifications
         WHERE user_id = :uid
         ORDER BY is_read ASC, created_at DESC
         LIMIT 5"
    );
    $stmt->execute([':uid' => (int) $_SESSION['user_id']]);
    $__notifRestockUpdates = $stmt->fetchAll();

    $stmt = $__notifPdo->prepare("SELECT COUNT(*) c FROM restock_notifications WHERE user_id = :uid AND is_read = 0");
    $stmt->execute([':uid' => (int) $_SESSION['user_id']]);
    $__unreadRestockCount = (int) $stmt->fetch()['c'];
}

// Early out requests — pending requests awaiting admin review
$stmt = $__notifPdo->query(
    "SELECT r.id, u.full_name, u.email, r.scheduled_end, r.reason, r.requested_at
     FROM early_out_requests r
     JOIN users u ON u.id = r.user_id
     WHERE r.status = 'pending'
     ORDER BY r.requested_at DESC
     LIMIT 5"
);
$__notifEarlyOutRequests = $stmt->fetchAll();
$__pendingEarlyOutCount = (int) $__notifPdo->query("SELECT COUNT(*) c FROM early_out_requests WHERE status = 'pending'")->fetch()['c'];

$__notifBadgeCount = $__openConcernCount + $__pendingPrCount + $__unreadRestockCount + $__pendingEarlyOutCount;

// New orders/reservations placed by customers on customer-shop.php -
// same "still needs staff action" idea as purchase requests. pending_orders
// (status = pending) + reservations (status = reserved) merged into one
// feed, newest first.
$stmt = $__notifPdo->query(
    "SELECT id, order_no AS ref_no, customer_name, customer_contact, total, item_count, created_at
     FROM pending_orders WHERE status = 'pending' ORDER BY created_at DESC LIMIT 5"
);
$__notifNewOrders = array_map(function ($r) { $r['kind'] = 'order'; return $r; }, $stmt->fetchAll());
$__pendingOrderCount = (int) $__notifPdo->query("SELECT COUNT(*) c FROM pending_orders WHERE status = 'pending'")->fetch()['c'];

$stmt = $__notifPdo->query(
    "SELECT id, reservation_no AS ref_no, customer_name, customer_contact, total, item_count, created_at
     FROM reservations WHERE status = 'reserved' ORDER BY created_at DESC LIMIT 5"
);
$__notifNewReservations = array_map(function ($r) { $r['kind'] = 'reservation'; return $r; }, $stmt->fetchAll());
$__reservedCount = (int) $__notifPdo->query("SELECT COUNT(*) c FROM reservations WHERE status = 'reserved'")->fetch()['c'];

$__notifCustomerQueue = array_merge($__notifNewOrders, $__notifNewReservations);
usort($__notifCustomerQueue, fn($a, $b) => strtotime($b['created_at']) <=> strtotime($a['created_at']));
$__notifCustomerQueue = array_slice($__notifCustomerQueue, 0, 5);
$__customerQueueCount = $__pendingOrderCount + $__reservedCount;

$__notifBadgeCount += $__customerQueueCount;
?>
<div class="notif-wrap">
    <button class="icon-btn" id="notifBell" aria-label="Notifications" aria-haspopup="true" aria-expanded="false">
        <i class="fa-solid fa-bell"></i>
        <?php if ($__notifBadgeCount > 0): ?>
            <span class="notif-badge" id="notifBadge"><?= $__notifBadgeCount > 9 ? '9+' : (int) $__notifBadgeCount ?></span>
        <?php endif; ?>
    </button>
    <div class="notif-dropdown" id="notifDropdown">
        <div class="notif-dropdown-head">
            <strong>Notifications</strong>
        </div>
        <div class="notif-tabs" id="notifTabs">
            <button class="notif-tab active" data-tab="concerns">
                <i class="fa-solid fa-inbox"></i> Concerns
                <?php if ($__openConcernCount > 0): ?><span class="notif-tab-count"><?= (int) $__openConcernCount ?></span><?php endif; ?>
            </button>
            <button class="notif-tab" data-tab="customerorders">
                <i class="fa-solid fa-bowl-food"></i> Customer Orders
                <?php if ($__customerQueueCount > 0): ?><span class="notif-tab-count"><?= $__customerQueueCount > 9 ? '9+' : $__customerQueueCount ?></span><?php endif; ?>
            </button>
            <button class="notif-tab" data-tab="recentlogins">
                <i class="fa-solid fa-arrow-right-to-bracket"></i> Recent Logins
                <?php if ($__recentLoginCount > 0): ?><span class="notif-tab-count"><?= (int) $__recentLoginCount ?></span><?php endif; ?>
            </button>
            <button class="notif-tab" data-tab="timeinout"><i class="fa-solid fa-user-clock"></i> Time In/Out</button>
            <button class="notif-tab" data-tab="topproducts"><i class="fa-solid fa-ranking-star"></i> Top Products</button>
            <button class="notif-tab" data-tab="purchaserequests">
                <i class="fa-solid fa-dolly"></i> Purchase Requests
                <?php if ($__pendingPrCount > 0): ?><span class="notif-tab-count"><?= (int) $__pendingPrCount ?></span><?php endif; ?>
            </button>
            <button class="notif-tab" data-tab="restockupdates" id="notifRestockTab">
                <i class="fa-solid fa-truck-fast"></i> Restock Updates
                <?php if ($__unreadRestockCount > 0): ?><span class="notif-tab-count"><?= $__unreadRestockCount > 9 ? '9+' : $__unreadRestockCount ?></span><?php endif; ?>
            </button>
            <button class="notif-tab" data-tab="earlyoutrequests">
                <i class="fa-solid fa-clock"></i> Early Out Requests
                <?php if ($__pendingEarlyOutCount > 0): ?><span class="notif-tab-count"><?= $__pendingEarlyOutCount > 9 ? '9+' : $__pendingEarlyOutCount ?></span><?php endif; ?>
            </button>
        </div>

        <div class="notif-list notif-pane" data-pane="concerns">
            <?php if (empty($__notifConcerns)): ?>
                <p class="notif-empty">No open concerns.</p>
            <?php else: foreach ($__notifConcerns as $nc): ?>
                <div class="notif-item <?= $nc['status'] === 'open' ? 'notif-item-unread' : '' ?>">
                    <p><?= htmlspecialchars($nc['subject']) ?></p>
                    <span>From <?= htmlspecialchars(explode('@', $nc['submitted_by_email'])[0]) ?> &middot; <?= htmlspecialchars((new DateTime($nc['created_at']))->format('M j, g:i A')) ?> &middot; <?= $nc['status'] === 'open' ? 'Open' : 'In review' ?></span>
                </div>
            <?php endforeach; endif; ?>
            <a href="/si/staff-inbox.php" class="notif-view-all">View all in Inbox <i class="fa-solid fa-arrow-right"></i></a>
        </div>

        <div class="notif-list notif-pane" data-pane="customerorders" style="display:none;">
            <?php if (empty($__notifCustomerQueue)): ?>
                <p class="notif-empty">No new orders or reservations waiting.</p>
            <?php else: foreach ($__notifCustomerQueue as $cq): ?>
                <div class="notif-item notif-item-unread">
                    <p>
                        <i class="fa-solid <?= $cq['kind'] === 'reservation' ? 'fa-clock' : 'fa-bolt' ?>"></i>
                        <?= htmlspecialchars($cq['ref_no']) ?> &middot; <?= htmlspecialchars($cq['customer_name']) ?>
                    </p>
                    <span><?= (int) $cq['item_count'] ?> item<?= $cq['item_count'] == 1 ? '' : 's' ?> &middot; ₱<?= number_format((float) $cq['total'], 2) ?> &middot; <?= htmlspecialchars((new DateTime($cq['created_at']))->format('M j, g:i A')) ?></span>
                </div>
            <?php endforeach; endif; ?>
            <a href="/orm/orders.php" class="notif-view-all">View all in Orders &amp; Reservations <i class="fa-solid fa-arrow-right"></i></a>
        </div>

        <div class="notif-list notif-pane" data-pane="recentlogins" style="display:none;">
            <?php if (empty($__notifRecentLogins)): ?>
                <p class="notif-empty">No recent logins.</p>
            <?php else: foreach ($__notifRecentLogins as $rl): ?>
                <div class="notif-item notif-item-unread">
                    <p><?= htmlspecialchars(explode('@', $rl['email'])[0]) ?></p>
                    <span><?= htmlspecialchars($rl['email']) ?> &middot; <?= htmlspecialchars((new DateTime($rl['created_at']))->format('M j, g:i A')) ?> &middot; IP: <?= htmlspecialchars($rl['ip_address'] ?? '—') ?></span>
                </div>
            <?php endforeach; endif; ?>
            <div style="display: flex; gap: 10px; margin-top: 10px;">
                <a href="/aac/user-access-control.php" class="notif-view-all">View all <i class="fa-solid fa-arrow-right"></i></a>
                <a href="download-logins.php?hours=24" class="notif-view-all" style="background: #e8f5e9; color: #2e7d32;" title="Download last 24 hours">
                    <i class="fa-solid fa-download"></i> CSV
                </a>
            </div>
        </div>

        <div class="notif-list notif-pane" data-pane="timeinout" style="display:none;">
            <?php if (empty($__notifTimeInOut)): ?>
                <p class="notif-empty">No staff logins recorded yet.</p>
            <?php else: foreach ($__notifTimeInOut as $ti): ?>
                <div class="notif-item">
                    <p><?= htmlspecialchars(ucfirst($ti['name'])) ?>
                        <span class="status-dot status-<?= $ti['status'] ?>" style="display:inline-block;width:8px;height:8px;border-radius:50%;margin-left:6px;"></span>
                    </p>
                    <span><?= htmlspecialchars($ti['role']) ?> &middot; <?= $ti['status'] === 'active' ? 'Timed in' : 'Timed out' ?> &middot; <?= htmlspecialchars($ti['note']) ?></span>
                </div>
            <?php endforeach; endif; ?>
            <a href="/aac/user-access-control.php" class="notif-view-all">View all in User Access <i class="fa-solid fa-arrow-right"></i></a>
        </div>

        <div class="notif-list notif-pane" data-pane="topproducts" style="display:none;">
            <?php if (empty($__notifTopProducts)): ?>
                <p class="notif-empty">No completed sales on record yet.</p>
            <?php else: foreach ($__notifTopProducts as $tp): ?>
                <div class="notif-item">
                    <p>#<?= (int) $tp['rank'] ?> <?= htmlspecialchars($tp['name']) ?></p>
                    <span><?= (int) $tp['units'] ?> units sold &middot; <?= htmlspecialchars($tp['revenue']) ?> revenue</span>
                </div>
            <?php endforeach; endif; ?>
            <a href="/spas/analytics.php" class="notif-view-all">View all in Analytics <i class="fa-solid fa-arrow-right"></i></a>
        </div>

        <div class="notif-list notif-pane" data-pane="purchaserequests" style="display:none;">
            <?php if (empty($__notifPurchaseRequests)): ?>
                <p class="notif-empty">No new supplier requests.</p>
            <?php else: foreach ($__notifPurchaseRequests as $pr): ?>
                <div class="notif-item notif-item-unread">
                    <p>PR-<?= str_pad((string)$pr['id'], 5, '0', STR_PAD_LEFT) ?> &middot; <?= (int)$pr['quantity_requested'] ?> &times; <?= htmlspecialchars($pr['product_name'] ?? 'Unknown product') ?></p>
                    <span>Requested by <?= htmlspecialchars($pr['requested_by_email'] ? explode('@', $pr['requested_by_email'])[0] : 'unknown') ?> &middot; <?= htmlspecialchars((new DateTime($pr['created_at']))->format('M j, g:i A')) ?></span>
                </div>
            <?php endforeach; endif; ?>
            <a href="/pr/restock.php" class="notif-view-all">View all in Purchase Requests <i class="fa-solid fa-arrow-right"></i></a>
        </div>

        <div class="notif-list notif-pane" data-pane="restockupdates" style="display:none;">
            <?php if (empty($__notifRestockUpdates)): ?>
                <p class="notif-empty">No restock updates yet.</p>
            <?php else: foreach ($__notifRestockUpdates as $ru): ?>
                <div class="notif-item <?= $ru['is_read'] ? '' : 'notif-item-unread' ?>">
                    <p><?= htmlspecialchars($ru['message']) ?></p>
                    <span>Request #<?= (int) $ru['request_id'] ?> &middot; <?= htmlspecialchars((new DateTime($ru['created_at']))->format('M j, g:i A')) ?></span>
                </div>
            <?php endforeach; endif; ?>
            <a href="/pr/restock.php" class="notif-view-all">View all in Restock Requests <i class="fa-solid fa-arrow-right"></i></a>
        </div>

        <div class="notif-list notif-pane" data-pane="earlyoutrequests" style="display:none;">
            <?php if (empty($__notifEarlyOutRequests)): ?>
                <p class="notif-empty">No pending early out requests.</p>
            <?php else: foreach ($__notifEarlyOutRequests as $eo): ?>
                <div class="notif-item notif-item-unread">
                    <p><?= htmlspecialchars($eo['full_name'] ?: explode('@', $eo['email'])[0]) ?></p>
                    <span>Shift ends <?= htmlspecialchars(date('g:i A', strtotime($eo['scheduled_end']))) ?> &middot; <?= htmlspecialchars((new DateTime($eo['requested_at']))->format('M j, g:i A')) ?></span>
                    <p style="font-size:0.85rem; color:var(--ram-muted); margin-top:4px;">Reason: <?= htmlspecialchars($eo['reason']) ?></p>
                </div>
            <?php endforeach; endif; ?>
            <a href="/dashboard-admin.php" class="notif-view-all">View all <i class="fa-solid fa-arrow-right"></i></a>
        </div>
    </div>
</div>