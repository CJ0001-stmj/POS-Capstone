<?php
session_start();

if (empty($_SESSION['user_id']) || empty($_SESSION['user_email'])) {
    header('Location: index.php');
    exit;
}
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../shift-guard.php';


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

$userEmail = $_SESSION['user_email'];
$userRole  = $_SESSION['user_role'] ?? 'cashier';
$db = get_db_connection();

// Pull full_name (and role) fresh from DB every load — session only holds
// email/role from login time, so a name/role edited later in User Access
// Control wouldn't show here without this until re-login.
$nameStmt = $db->prepare('SELECT full_name, role FROM users WHERE id = :uid');
$nameStmt->execute([':uid' => $_SESSION['user_id']]);
$meRow = $nameStmt->fetch();
$userFullName = $meRow['full_name'] ?? null;
$userRole     = $meRow['role'] ?? $userRole;
$displayName  = $userFullName ?: explode('@', $userEmail)[0];
$initials     = strtoupper(substr($displayName, 0, 1));

function peso($n): string {
    return '₱' . number_format((float) $n, 2);
}

// Orders land in `pending_orders` from wherever customers place them
// (not this app). This page only processes what's already there.
// "preparing" (staff already sent the "we got it" confirmation) still
// needs payment/pickup, so it stays in the queue alongside "pending".
$pendingOrders = $db->query(
    "SELECT po.*,
            (SELECT GROUP_CONCAT(CONCAT(product_name, ' x', quantity) SEPARATOR ', ')
             FROM pending_order_items WHERE pending_order_id = po.id) AS items_summary
     FROM pending_orders po
     WHERE po.status IN ('pending', 'preparing', 'ready')
     ORDER BY po.created_at ASC"
)->fetchAll();

// Reservations already deduct stock on creation elsewhere - this page
// just surfaces the ones still waiting to be picked up / paid for.
// Same "preparing" carry-over as pending_orders above.
$reservations = $db->query(
    "SELECT r.*,
            (SELECT GROUP_CONCAT(CONCAT(product_name, ' x', quantity) SEPARATOR ', ')
             FROM reservation_items WHERE reservation_id = r.id) AS items_summary
     FROM reservations r
     WHERE r.status IN ('reserved', 'preparing', 'ready')
     ORDER BY r.created_at ASC"
)->fetchAll();

// Full line-item breakdown (name/qty/unit price/line total) per order and
// reservation, for the "view products" preview modal. Grouped in PHP so
// this page still works fine even with an empty queue.
$orderItemsById = [];
if ($pendingOrders) {
    $ids = array_map(fn($o) => (int) $o['id'], $pendingOrders);
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $db->prepare("SELECT pending_order_id, product_name, unit_price, quantity, line_total
                           FROM pending_order_items WHERE pending_order_id IN ($ph)");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $row) {
        $orderItemsById[$row['pending_order_id']][] = $row;
    }
}
$resvItemsById = [];
if ($reservations) {
    $ids = array_map(fn($r) => (int) $r['id'], $reservations);
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $db->prepare("SELECT reservation_id, product_name, unit_price, quantity, line_total
                           FROM reservation_items WHERE reservation_id IN ($ph)");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $row) {
        $resvItemsById[$row['reservation_id']][] = $row;
    }
}
// Full cancelled overview — both types, staff- and customer-cancelled
// alike, newest first. Unlike the active queue above, cancelled rows
// never re-enter it, so this is the only place staff can see what
// happened and why (customer's stated reason, or which staff member
// cancelled it) after the fact.
$cancelledItems = $db->query(
    "SELECT 'order' AS kind, id, order_no AS ref_no, customer_name, customer_contact, customer_email, notes,
            subtotal, discount, promotion_name, total,
            cancelled_by, cancellation_reason, cancelled_at, processed_by_email AS staff_email
     FROM pending_orders
     WHERE status = 'cancelled'
     UNION ALL
     SELECT 'reservation' AS kind, id, reservation_no AS ref_no, customer_name, customer_contact, customer_email, notes,
            subtotal, discount, promotion_name, total,
            cancelled_by, cancellation_reason, cancelled_at, resolved_by_email AS staff_email
     FROM reservations
     WHERE status = 'cancelled'
     ORDER BY cancelled_at DESC
     LIMIT 200"
)->fetchAll();

// Line items for cancelled rows' "view" modal - same shape as the
// active-queue lookups above, split by kind since order ids and
// reservation ids aren't unique against each other.
$cancelledOrderItemsById = [];
$cancelledResvItemsById = [];
$cancelledOrderIds = array_column(array_filter($cancelledItems, fn($c) => $c['kind'] === 'order'), 'id');
$cancelledResvIds = array_column(array_filter($cancelledItems, fn($c) => $c['kind'] === 'reservation'), 'id');
if ($cancelledOrderIds) {
    $ph = implode(',', array_fill(0, count($cancelledOrderIds), '?'));
    $stmt = $db->prepare("SELECT pending_order_id, product_name, unit_price, quantity, line_total
                           FROM pending_order_items WHERE pending_order_id IN ($ph)");
    $stmt->execute($cancelledOrderIds);
    foreach ($stmt->fetchAll() as $row) {
        $cancelledOrderItemsById[$row['pending_order_id']][] = $row;
    }
}
if ($cancelledResvIds) {
    $ph = implode(',', array_fill(0, count($cancelledResvIds), '?'));
    $stmt = $db->prepare("SELECT reservation_id, product_name, unit_price, quantity, line_total
                           FROM reservation_items WHERE reservation_id IN ($ph)");
    $stmt->execute($cancelledResvIds);
    foreach ($stmt->fetchAll() as $row) {
        $cancelledResvItemsById[$row['reservation_id']][] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders & Reservations - RAM-YUM STORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="/../dashboard.css">
    <link rel="stylesheet" href="/pos/pos.css">
    <link rel="stylesheet" href="/orm/orders.css">
    <link rel="stylesheet" href="/../idle-timeout.css">
    <link rel="stylesheet" href="/ai-chatbot.css">

</head>
<body>
<div class="app-shell">

    <?php
    $__sidebarFile = ($userRole === 'cashier') ? '/../sidebar-cashier.php' : '/../sidebar.php';
    include __DIR__ . '/' . $__sidebarFile;
    ?>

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
                    <h1><i class="fa-solid fa-bowl-food" style="margin-right:8px;"></i>Orders & Reservations</h1>
                    <p>Process orders and reservations that have come in — collect cash and settle them.</p>
                </div>
            </div>
            <div class="topbar-actions">
                <?php if ($userRole !== 'cashier') include __DIR__ . '/../notif-bell.php'; ?>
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

        <main class="content">

            <div class="type-toggle" id="queueTabToggle" role="tablist">
                <button type="button" class="type-btn active" data-tab="orders" role="tab" aria-selected="true">
                    <i class="fa-solid fa-cart-shopping"></i> Pending Orders <span class="q-count"><?= count($pendingOrders) ?></span>
                </button>
                <button type="button" class="type-btn" data-tab="reservations" role="tab" aria-selected="false">
                    <i class="fa-solid fa-clock"></i> Reservations <span class="q-count"><?= count($reservations) ?></span>
                </button>
                <button type="button" class="type-btn" data-tab="cancelled" role="tab" aria-selected="false">
                    <i class="fa-solid fa-ban"></i> Cancelled <span class="q-count"><?= count($cancelledItems) ?></span>
                </button>
            </div>

            <!-- ============ PENDING ORDERS ============ -->
            <section class="queue-pane" id="pane-orders">
                <div class="panel history-panel">
                    <div class="history-panel-head">
                        <h3><i class="fa-solid fa-cart-shopping"></i> Pending Orders</h3>
                    </div>
                    <div class="table-scroll">
                    <table class="transactions-table queue-table">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Submitted</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($pendingOrders)): ?>
                            <tr class="empty-row"><td colspan="7">Nothing waiting to be processed right now.</td></tr>
                        <?php else: foreach ($pendingOrders as $o): ?>
                            <tr class="queue-row" data-type="order" data-id="<?= (int)$o['id'] ?>"
                                data-status="<?= htmlspecialchars($o['status']) ?>"
                                data-total="<?= (float)$o['total'] ?>"
                                data-subtotal="<?= (float)$o['subtotal'] ?>"
                                data-discount="<?= (float)$o['discount'] ?>"
                                data-promotion="<?= htmlspecialchars($o['promotion_name'] ?? '') ?>"
                                data-ref="<?= htmlspecialchars($o['order_no']) ?>"
                                data-customer="<?= htmlspecialchars($o['customer_name'] ?: '') ?>"
                                data-contact="<?= htmlspecialchars($o['customer_contact'] ?? '') ?>"
                                data-email="<?= htmlspecialchars($o['customer_email'] ?? '') ?>"
                                data-notes="<?= htmlspecialchars($o['notes'] ?? '') ?>"
                                data-items='<?= htmlspecialchars(json_encode($orderItemsById[$o['id']] ?? []), ENT_QUOTES) ?>'>
                                <td><strong><?= htmlspecialchars($o['order_no']) ?></strong></td>
                                <td><?= htmlspecialchars($o['customer_name'] ?: '—') ?></td>
                                <td class="hist-items-cell"><?= htmlspecialchars($o['items_summary'] ?? '') ?></td>
                                <td><?= peso($o['total']) ?></td>
                                <td><?= htmlspecialchars((new DateTime($o['created_at']))->format('M j, g:i A')) ?></td>
                                <td><span class="status-badge status-<?= htmlspecialchars($o['status']) ?>"><?= htmlspecialchars(ucfirst($o['status'])) ?></span></td>
                                <td class="pr-row-actions">
                                    <button type="button" class="pos-btn-secondary2 queue-view-btn" style="padding:7px 13px; font-size:0.78rem;"><i class="fa-solid fa-eye"></i> View</button>
                                    <?php if ($o['status'] === 'pending'): ?>
                                    <button type="button" class="pos-btn-secondary2 queue-confirm-btn" style="padding:7px 13px; font-size:0.78rem;"><i class="fa-solid fa-bell"></i> Notify Received</button>
                                    <?php endif; ?>
                                    <?php if ($o['status'] === 'preparing'): ?>
                                    <button type="button" class="pos-btn-secondary2 queue-ready-btn" style="padding:7px 13px; font-size:0.78rem;"><i class="fa-solid fa-box-open"></i> Notify Ready</button>
                                    <?php endif; ?>
                                    <button type="button" class="pos-btn-primary queue-process-btn" style="padding:7px 13px; font-size:0.78rem;" <?= $o['status'] !== 'ready' ? 'disabled title="Notify the customer it\'s ready for pickup first"' : '' ?>><i class="fa-solid fa-cash-register"></i> Process</button>
                                    <button type="button" class="pos-btn-secondary2 queue-cancel-btn" style="padding:7px 13px; font-size:0.78rem;"><i class="fa-solid fa-xmark"></i> Cancel</button>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                    </div>
                </div>
            </section>

            <!-- ============ RESERVATIONS ============ -->
            <section class="queue-pane" id="pane-reservations" style="display:none;">
                <div class="panel history-panel">
                    <div class="history-panel-head">
                        <h3><i class="fa-solid fa-clock"></i> Reservations Awaiting Pickup</h3>
                    </div>
                    <div class="table-scroll">
                    <table class="transactions-table queue-table">
                        <thead>
                            <tr>
                                <th>Reservation #</th>
                                <th>Customer</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Reserved</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($reservations)): ?>
                            <tr class="empty-row"><td colspan="7">No reservations waiting on pickup right now.</td></tr>
                        <?php else: foreach ($reservations as $r): ?>
                            <tr class="queue-row" data-type="reservation" data-id="<?= (int)$r['id'] ?>"
                                data-status="<?= htmlspecialchars($r['status']) ?>"
                                data-total="<?= (float)$r['total'] ?>"
                                data-subtotal="<?= (float)$r['subtotal'] ?>"
                                data-discount="<?= (float)$r['discount'] ?>"
                                data-promotion="<?= htmlspecialchars($r['promotion_name'] ?? '') ?>"
                                data-ref="<?= htmlspecialchars($r['reservation_no']) ?>"
                                data-customer="<?= htmlspecialchars($r['customer_name'] ?: '') ?>"
                                data-contact="<?= htmlspecialchars($r['customer_contact'] ?? '') ?>"
                                data-email="<?= htmlspecialchars($r['customer_email'] ?? '') ?>"
                                data-notes="<?= htmlspecialchars($r['notes'] ?? '') ?>"
                                data-items='<?= htmlspecialchars(json_encode($resvItemsById[$r['id']] ?? []), ENT_QUOTES) ?>'>
                                <td><strong><?= htmlspecialchars($r['reservation_no']) ?></strong></td>
                                <td><?= htmlspecialchars($r['customer_name']) ?></td>
                                <td class="hist-items-cell"><?= htmlspecialchars($r['items_summary'] ?? '') ?></td>
                                <td><?= peso($r['total']) ?></td>
                                <td><?= htmlspecialchars((new DateTime($r['created_at']))->format('M j, g:i A')) ?></td>
                                <td><span class="status-badge status-<?= htmlspecialchars($r['status']) ?>"><?= $r['status'] === 'reserved' ? 'Reserved' : htmlspecialchars(ucfirst($r['status'])) ?></span></td>
                                <td class="pr-row-actions">
                                    <button type="button" class="pos-btn-secondary2 queue-view-btn" style="padding:7px 13px; font-size:0.78rem;"><i class="fa-solid fa-eye"></i> View</button>
                                    <?php if ($r['status'] === 'reserved'): ?>
                                    <button type="button" class="pos-btn-secondary2 queue-confirm-btn" style="padding:7px 13px; font-size:0.78rem;"><i class="fa-solid fa-bell"></i> Notify Received</button>
                                    <?php endif; ?>
                                    <?php if ($r['status'] === 'preparing'): ?>
                                    <button type="button" class="pos-btn-secondary2 queue-ready-btn" style="padding:7px 13px; font-size:0.78rem;"><i class="fa-solid fa-box-open"></i> Notify Ready</button>
                                    <?php endif; ?>
                                    <button type="button" class="pos-btn-primary queue-process-btn" style="padding:7px 13px; font-size:0.78rem;" <?= $r['status'] !== 'ready' ? 'disabled title="Notify the customer it\'s ready for pickup first"' : '' ?>><i class="fa-solid fa-cash-register"></i> Process</button>
                                    <button type="button" class="pos-btn-secondary2 queue-cancel-btn" style="padding:7px 13px; font-size:0.78rem;"><i class="fa-solid fa-xmark"></i> Cancel</button>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                    </div>
                </div>
            </section>

            <!-- ============ CANCELLED ============ -->
            <section class="queue-pane" id="pane-cancelled" style="display:none;">
                <div class="panel history-panel">
                    <div class="history-panel-head">
                        <h3><i class="fa-solid fa-ban"></i> Cancelled Orders &amp; Reservations</h3>
                    </div>
                    <div class="table-scroll">
                    <table class="transactions-table queue-table">
                        <thead>
                            <tr>
                                <th>Ref #</th>
                                <th>Type</th>
                                <th>Customer</th>
                                <th>Total</th>
                                <th>Cancelled By</th>
                                <th>Reason</th>
                                <th>Cancelled</th>
                                <th></th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($cancelledItems)): ?>
                            <tr class="empty-row"><td colspan="9">Nothing cancelled yet.</td></tr>
                        <?php else: foreach ($cancelledItems as $c):
                            $cItems = $c['kind'] === 'reservation'
                                ? ($cancelledResvItemsById[$c['id']] ?? [])
                                : ($cancelledOrderItemsById[$c['id']] ?? []);
                        ?>
                            <tr class="queue-row" data-type="<?= $c['kind'] ?>" data-id="<?= (int)$c['id'] ?>"
                                data-status="cancelled"
                                data-total="<?= (float)$c['total'] ?>"
                                data-subtotal="<?= (float)$c['subtotal'] ?>"
                                data-discount="<?= (float)$c['discount'] ?>"
                                data-promotion="<?= htmlspecialchars($c['promotion_name'] ?? '') ?>"
                                data-ref="<?= htmlspecialchars($c['ref_no']) ?>"
                                data-customer="<?= htmlspecialchars($c['customer_name'] ?: '') ?>"
                                data-contact="<?= htmlspecialchars($c['customer_contact'] ?? '') ?>"
                                data-email="<?= htmlspecialchars($c['customer_email'] ?? '') ?>"
                                data-notes="<?= htmlspecialchars($c['notes'] ?? '') ?>"
                                data-items='<?= htmlspecialchars(json_encode($cItems), ENT_QUOTES) ?>'>
                                <td><strong><?= htmlspecialchars($c['ref_no']) ?></strong></td>
                                <td><?= $c['kind'] === 'reservation' ? 'Reservation' : 'Order' ?></td>
                                <td><?= htmlspecialchars($c['customer_name'] ?: '—') ?></td>
                                <td><?= peso($c['total']) ?></td>
                                <td>
                                    <?php if ($c['cancelled_by'] === 'customer'): ?>
                                        <span class="status-badge status-pending"><i class="fa-solid fa-user"></i> Customer</span>
                                    <?php elseif ($c['cancelled_by'] === 'staff'): ?>
                                        <span class="status-badge status-preparing"><i class="fa-solid fa-user-shield"></i> Staff<?= $c['staff_email'] ? ' (' . htmlspecialchars(explode('@', $c['staff_email'])[0]) . ')' : '' ?></span>
                                    <?php else: ?>
                                        <span class="status-badge">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="hist-items-cell"><?= htmlspecialchars($c['cancellation_reason'] ?: '—') ?></td>
                                <td><?= $c['cancelled_at'] ? htmlspecialchars((new DateTime($c['cancelled_at']))->format('M j, g:i A')) : '—' ?></td>
                                <td>
                                    <?php if (!empty($c['customer_contact'])): ?>
                                    <span class="hist-items-cell" title="Customer contact"><i class="fa-solid fa-phone"></i> <?= htmlspecialchars($c['customer_contact']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="pr-row-actions">
                                    <button type="button" class="pos-btn-secondary2 queue-view-btn" style="padding:7px 13px; font-size:0.78rem;"><i class="fa-solid fa-eye"></i> View</button>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                    </div>
                </div>
            </section>

        </main>
    </div>
</div>

<!-- ============ PRODUCT PREVIEW MODAL ============ -->
<div class="pos-modal-overlay" id="viewOverlay">
    <div class="pos-modal">
        <h3 style="margin-bottom: 20px;"><i class="fa-solid fa-eye" style="font-size: 30px;"></i> <i style="font-size: 25px;">Order Contents</i> <span id="viewRefLabel" style="font-size: 20px;"></span></h3>
        <p class="pos-modal-sub">Review the products before processing this.</p>
        <div class="confirm-reservation-summary" id="viewCustomerInfo"></div>
        <div class="table-scroll">
        <table class="transactions-table" id="viewItemsTable">
            <thead>
                <tr><th>Product</th><th>Qty</th><th>Unit Price</th><th>Line Total</th></tr>
            </thead>
            <tbody id="viewItemsBody"></tbody>
        </table>
        </div>
        <div class="confirm-reservation-summary">
            <div class="r-row"><span>Subtotal</span><strong id="viewSubtotalDisplay">₱0.00</strong></div>
            <div class="r-row" id="viewDiscountRow" style="display:none;"><span id="viewPromoLabel">Discount</span><strong id="viewDiscountDisplay">-₱0.00</strong></div>
            <div class="r-row"><span>Vatable Sale</span><strong id="viewNetDisplay">₱0.00</strong></div>
            <div class="r-row"><span>VAT (12%)</span><strong id="viewVatDisplay">₱0.00</strong></div>
            <div class="r-row"><span>Total</span><strong id="viewTotalDisplay">₱0.00</strong></div>
        </div>
        <div class="pos-modal-actions">
            <button type="button" class="pos-btn-secondary2" id="viewCloseBtn">Close</button>
        </div>
    </div>
</div>

<!-- ============ CASH PAYMENT MODAL ============ -->
<div class="pos-modal-overlay" id="paymentOverlay">
    <div class="pos-modal">
        <h3><i class="fa-solid fa-cash-register"></i> Collect Payment</h3>
        <p class="pos-modal-sub">Confirm the customer and total before collecting payment.</p>
        <div class="confirm-reservation-summary" id="paymentCustomerInfo"></div>
        <div class="confirm-reservation-summary">
            <div class="r-row"><span>Subtotal</span><strong id="paymentSubtotalDisplay">₱0.00</strong></div>
            <div class="r-row" id="paymentDiscountRow" style="display:none;"><span id="paymentPromoLabel">Discount</span><strong id="paymentDiscountDisplay">-₱0.00</strong></div>
            <div class="r-row"><span>Vatable Sale</span><strong id="paymentNetDisplay">₱0.00</strong></div>
            <div class="r-row"><span>VAT (12%)</span><strong id="paymentVatDisplay">₱0.00</strong></div>
            <div class="r-row"><span>Total due</span><strong id="paymentTotalDisplay">₱0.00</strong></div>
            <div class="r-row"><span>Payment method</span><strong><i class="fa-solid fa-money-bill-wave"></i> Cash</strong></div>
        </div>
        <label class="pos-field-label" style="margin-top:12px;">Amount received</label>
        <input type="number" id="amountReceived" class="pos-input" placeholder="0.00" min="0" step="0.01" inputmode="decimal">
        <div class="confirm-reservation-summary">
            <div class="r-row"><span>Change</span><strong id="changeDueDisplay">₱0.00</strong></div>
        </div>
        <p class="payment-short-note" id="paymentShortNote" style="display:none;">Amount received is less than the total due.</p>
        <div class="pos-modal-actions">
            <button type="button" class="pos-btn-secondary2" id="paymentBack">Go Back</button>
            <button type="button" class="pos-btn-primary" id="paymentConfirm" disabled>Confirm Payment</button>
        </div>
    </div>
</div>

<!-- ============ LOADING OVERLAY ============ -->
<div class="pos-modal-overlay" id="loadingOverlay">
    <div class="pos-loading">
        <div class="pos-spinner"></div>
        <p id="loadingLabel">Processing...</p>
    </div>
</div>

<!-- ============ RECEIPT MODAL ============ -->
<div class="pos-modal-overlay pos-receipt-print-target" id="orderReceiptOverlay">
    <div class="pos-modal pos-receipt-modal">
        <div class="pos-receipt-check"><i class="fa-solid fa-circle-check"></i></div>
        <h3 style="text-align:center; justify-content: center; display: flex;">Payment Received</h3>
        <div class="pos-receipt" id="orderReceiptPaper"></div>
        <div class="pos-modal-actions">
            <button type="button" class="pos-btn-secondary2" id="printReceiptBtn"><i class="fa-solid fa-print"></i> Print</button>
            <button type="button" class="pos-btn-primary" id="closeReceiptBtn"><i class="fa-solid fa-check"></i> Done</button>
        </div>
    </div>
</div>

<div class="pos-print-hide">
<?php include __DIR__ . '/../ai-chatbot-widget.php'; ?>
</div>

<script src="/orm/orders.js"></script>
<script src="/../sidebar.js"></script>
<?php if ($userRole !== 'cashier'): ?><script src="/../notif-bell.js"></script><?php endif; ?>
<script src="/../idle-timeout.js"></script>
</body>
</html>