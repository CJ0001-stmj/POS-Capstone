<?php
/**
 * Customer-facing "track my order" page. No login - a customer proves
 * ownership with the reference number they were given at checkout PLUS
 * the contact number they submitted with it (same pair used to reach
 * them for pickup). Works for both flows:
 *
 *   ORD... -> pending_orders / pending_order_items
 *   RSV... -> reservations   / reservation_items
 *
 * Read-only except for one action: cancelling a still-pending order or
 * reservation (see customer-order-cancel.php) — same ref+contact proof
 * of ownership, plus a required reason.
 *
 * Never trust the ref/contact pair to be the *only* check - we still
 * scope every query to WHERE order_no/reservation_no = ? AND
 * customer_contact = ? so a guessed ref number alone doesn't leak
 * someone else's order.
 */
require_once __DIR__ . '/db.php';

function peso($n): string {
    return '₱' . number_format((float) $n, 2);
}

$refNo   = trim($_GET['ref'] ?? '');
$contact = trim($_GET['contact'] ?? '');
$searched = $refNo !== '' && $contact !== '';

$record = null;
$items = [];
$recordType = null;
$notFound = false;

if ($searched) {
    $db = get_db_connection();
    $refUpper = strtoupper($refNo);

    if (str_starts_with($refUpper, 'RSV')) {
        $recordType = 'reservation';
    } elseif (str_starts_with($refUpper, 'ORD')) {
        $recordType = 'order';
    }

    if ($recordType === 'reservation') {
        $stmt = $db->prepare(
            'SELECT * FROM reservations WHERE reservation_no = :ref AND customer_contact = :contact LIMIT 1'
        );
        $stmt->execute([':ref' => $refUpper, ':contact' => $contact]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($record) {
            $itemsStmt = $db->prepare('SELECT * FROM reservation_items WHERE reservation_id = :id');
            $itemsStmt->execute([':id' => $record['id']]);
            $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } elseif ($recordType === 'order') {
        $stmt = $db->prepare(
            'SELECT * FROM pending_orders WHERE order_no = :ref AND customer_contact = :contact LIMIT 1'
        );
        $stmt->execute([':ref' => $refUpper, ':contact' => $contact]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($record) {
            $itemsStmt = $db->prepare('SELECT * FROM pending_order_items WHERE pending_order_id = :id');
            $itemsStmt->execute([':id' => $record['id']]);
            $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }

    $notFound = !$record;
}

$statusLabels = [
    'pending'   => ['label' => 'Pending — pay & pick up at the counter', 'class' => 'status-pending'],
    'preparing' => ['label' => 'Received — being prepared', 'class' => 'status-preparing'],
    'ready'     => ['label' => 'Ready — pay & pick up at the counter', 'class' => 'status-ready'],
    'reserved'  => ['label' => 'Reserved — waiting for pickup', 'class' => 'status-reserved'],
    'completed' => ['label' => 'Completed', 'class' => 'status-completed'],
    'picked_up' => ['label' => 'Picked up', 'class' => 'status-completed'],
    'cancelled' => ['label' => 'Cancelled', 'class' => 'status-cancelled'],
];
$statusInfo = $record ? ($statusLabels[$record['status']] ?? ['label' => ucfirst($record['status']), 'class' => 'status-pending']) : null;

// Cancellable while still pre-fulfillment — mirrors customer-order-cancel.php's
// own check server-side; this is just what decides whether the button shows.
$cancellableStatuses = $recordType === 'reservation'
    ? ['reserved', 'preparing']
    : ['pending', 'preparing'];
$canCancel = $record && in_array($record['status'], $cancellableStatuses, true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Order - RAM-YUM STORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="/customer-shop.css">
</head>
<body>

<header class="shop-topbar">
    <div class="shop-brand"><i class="fa-solid fa-bowl-food"></i> RAM-YUM STORE</div>
    <a href="customer-shop.php" class="cart-btn"><i class="fa-solid fa-store"></i> Back to Shop</a>
</header>

<main class="shop-content" style="max-width:600px;">
    <h1 class="shop-title">Track Your Order</h1>
    <p class="shop-sub">Enter the reference number and contact number you gave at checkout.</p>

    <form method="get" class="track-form">
        <label class="shop-field-label">Reference number</label>
        <input type="text" name="ref" class="shop-input" placeholder="ORD20260727-00001 or RSV20260727-00001" value="<?= htmlspecialchars($refNo) ?>" required>

        <label class="shop-field-label">Contact number</label>
        <input type="text" name="contact" class="shop-input" placeholder="09XX XXX XXXX" value="<?= htmlspecialchars($contact) ?>" maxlength="11" inputmode="numeric" pattern="[0-9]*" required>

        <button type="submit" class="checkout-submit-btn track-submit-btn"><i class="fa-solid fa-magnifying-glass"></i> Check Status</button>
    </form>

    <?php if ($searched && $notFound): ?>
        <p class="checkout-error track-not-found" style="display:block;">
            No order or reservation found for that reference number and contact number. Please double-check both.
        </p>
    <?php endif; ?>

    <?php if ($record): ?>
        <div class="order-history-card">
            <div class="order-history-head">
                <span class="confirm-ref"><?= htmlspecialchars($record[$recordType === 'reservation' ? 'reservation_no' : 'order_no']) ?></span>
                <span class="status-badge <?= $statusInfo['class'] ?>"><?= htmlspecialchars($statusInfo['label']) ?></span>
            </div>
            <p class="product-stock">
                <?= $recordType === 'reservation' ? 'Reservation' : 'Order' ?>
                <?php if (!empty($record['created_at'])): ?>
                    &middot; placed <?= date('M j, Y g:i A', strtotime($record['created_at'])) ?>
                <?php endif; ?>
            </p>

            <div class="checkout-summary">
                <?php foreach ($items as $it): ?>
                    <div class="r-row"><span><?= htmlspecialchars($it['product_name']) ?> x<?= (int) $it['quantity'] ?></span><strong><?= peso($it['line_total']) ?></strong></div>
                <?php endforeach; ?>
                <div class="r-row"><span>Vatable Sale</span><strong><?= peso($record['net_amount']) ?></strong></div>
                <div class="r-row"><span>VAT (12%)</span><strong><?= peso($record['vat_amount']) ?></strong></div>
                <?php if ((float) $record['discount'] > 0): ?>
                    <div class="r-row"><span>Discount<?= $record['promotion_name'] ? ' (' . htmlspecialchars($record['promotion_name']) . ')' : '' ?></span><strong>-<?= peso($record['discount']) ?></strong></div>
                <?php endif; ?>
                <div class="r-row r-total"><span>Total</span><strong><?= peso($record['total']) ?></strong></div>
            </div>

            <?php if (!empty($record['notes'])): ?>
                <p class="confirm-note">Notes: <?= htmlspecialchars($record['notes']) ?></p>
            <?php endif; ?>

            <?php if ($record['status'] === 'cancelled' && !empty($record['cancellation_reason'])): ?>
                <p class="confirm-note">Cancellation reason: <?= htmlspecialchars($record['cancellation_reason']) ?></p>
            <?php endif; ?>

            <?php if ($canCancel): ?>
                <button type="button" class="download-receipt-btn" id="cancelOpenBtn">
                    <i class="fa-solid fa-ban"></i> Cancel this <?= $recordType === 'reservation' ? 'reservation' : 'order' ?>
                </button>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</main>

<?php if ($canCancel): ?>
<!-- ============ CANCEL MODAL ============ -->
<div class="shop-modal-overlay" id="cancelOverlay">
    <div class="shop-modal">
        <button type="button" class="shop-modal-close" id="cancelCloseBtn"><i class="fa-solid fa-xmark"></i></button>
        <h3><i class="fa-solid fa-ban"></i> Cancel <?= $recordType === 'reservation' ? 'Reservation' : 'Order' ?></h3>
        <p class="confirm-note" style="text-align:left;">This can't be undone. Let us know why so we can improve — this also helps the counter staff understand what happened.</p>

        <label class="shop-field-label">Reason for cancelling</label>
        <select id="cancelReason" class="shop-input">
            <option value="" selected disabled>Select a reason...</option>
            <option value="Changed my mind">Changed my mind</option>
            <option value="Ordered by mistake">Ordered by mistake</option>
            <option value="Found it cheaper elsewhere">Found it cheaper elsewhere</option>
            <option value="Taking too long">Taking too long</option>
            <option value="Wrong items / quantity">Wrong items / quantity</option>
            <option value="No longer needed">No longer needed</option>
            <option value="Other">Other (please specify)</option>
        </select>

        <textarea id="cancelReasonOther" class="shop-input" rows="2" placeholder="Tell us more..." style="display:none; margin-top:8px;"></textarea>

        <p class="checkout-error" id="cancelError" style="display:none;"></p>

        <button type="button" class="checkout-submit-btn" id="cancelSubmitBtn" style="background:#b3261e; margin-top:12px;">
            <i class="fa-solid fa-ban"></i> Confirm Cancellation
        </button>
    </div>
</div>

<script>
(function () {
    var refNo = <?= json_encode($record[$recordType === 'reservation' ? 'reservation_no' : 'order_no']) ?>;
    var contact = <?= json_encode($contact) ?>;

    var openBtn = document.getElementById('cancelOpenBtn');
    var overlay = document.getElementById('cancelOverlay');
    var closeBtn = document.getElementById('cancelCloseBtn');
    var submitBtn = document.getElementById('cancelSubmitBtn');
    var reasonEl = document.getElementById('cancelReason');
    var reasonOtherEl = document.getElementById('cancelReasonOther');
    var errorEl = document.getElementById('cancelError');

    openBtn.addEventListener('click', function () {
        errorEl.style.display = 'none';
        overlay.classList.add('show');
    });
    closeBtn.addEventListener('click', function () {
        overlay.classList.remove('show');
    });

    reasonEl.addEventListener('change', function () {
        reasonOtherEl.style.display = reasonEl.value === 'Other' ? 'block' : 'none';
    });

    submitBtn.addEventListener('click', async function () {
        var selected = reasonEl.value;
        if (!selected) {
            errorEl.textContent = 'Please select a reason.';
            errorEl.style.display = 'block';
            return;
        }
        var reason = selected;
        if (selected === 'Other') {
            var other = reasonOtherEl.value.trim();
            if (!other) {
                errorEl.textContent = 'Please tell us more in the box below.';
                errorEl.style.display = 'block';
                return;
            }
            reason = 'Other: ' + other;
        }
        submitBtn.disabled = true;
        submitBtn.textContent = 'Cancelling...';

        try {
            var res = await fetch('customer-order-cancel.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ ref: refNo, contact: contact, reason: reason }),
            });
            var data = await res.json();
            if (!res.ok || !data.ok) {
                errorEl.textContent = data.message || 'Could not cancel this. Please try again.';
                errorEl.style.display = 'block';
                submitBtn.disabled = false;
                submitBtn.textContent = 'Confirm Cancellation';
                return;
            }
            // Reload the same ref+contact so the page re-renders with the
            // now-cancelled status straight from the DB.
            var url = new URL(window.location.href);
            url.searchParams.set('ref', refNo);
            url.searchParams.set('contact', contact);
            window.location.href = url.toString();
        } catch (err) {
            errorEl.textContent = "Couldn't reach the server. Please try again.";
            errorEl.style.display = 'block';
            submitBtn.disabled = false;
            submitBtn.textContent = 'Confirm Cancellation';
        }
    });
})();
</script>
<?php endif; ?>

</body>
</html>