<?php
/**
 * Customer-facing cancellation. No login — same ownership proof as
 * customer-order-status.php: reference number PLUS the contact number
 * given at checkout. Mirrors the "cancel" branch of orders-process.php
 * (restore stock, log a void movement, mark cancelled) but scoped to
 * ref+contact instead of a staff session, and requires a reason.
 *
 *   ORD... -> pending_orders / pending_order_items
 *   RSV... -> reservations   / reservation_items
 *
 * Only cancellable while still in a pre-fulfillment state — once staff
 * has marked it "ready" the customer is expected to just not show up
 * / contact the store, not self-cancel out from under a prepared order.
 * Adjust $cancellableStatuses below if "ready" should stay cancellable.
 */
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';

function respond(int $status, array $body): void {
    http_response_code($status);
    echo json_encode($body);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['ok' => false, 'message' => 'Method not allowed.']);
}

$input   = json_decode(file_get_contents('php://input'), true) ?? [];
$refNo   = strtoupper(trim($input['ref'] ?? ''));
$contact = trim($input['contact'] ?? '');
$reason  = trim($input['reason'] ?? '');

if ($refNo === '' || $contact === '') {
    respond(400, ['ok' => false, 'message' => 'Missing reference or contact number.']);
}
if ($reason === '') {
    respond(400, ['ok' => false, 'message' => 'Please tell us why you\'re cancelling.']);
}
if (strlen($reason) > 255) {
    $reason = substr($reason, 0, 255);
}

// Mirrors the dropdown options on customer-order-status.php — anything
// else is rejected rather than silently accepted, since the UI never
// sends free text outside these (or an "Other: ..." prefix).
$allowedReasons = [
    'Changed my mind',
    'Ordered by mistake',
    'Found it cheaper elsewhere',
    'Taking too long',
    'Wrong items / quantity',
    'No longer needed',
];
$isKnownReason = in_array($reason, $allowedReasons, true);
$isOtherReason = str_starts_with($reason, 'Other: ') && strlen(trim(substr($reason, 7))) > 0;
if (!$isKnownReason && !$isOtherReason) {
    respond(400, ['ok' => false, 'message' => 'Please select a valid cancellation reason.']);
}

$recordType = null;
if (str_starts_with($refNo, 'RSV')) {
    $recordType = 'reservation';
} elseif (str_starts_with($refNo, 'ORD')) {
    $recordType = 'order';
} else {
    respond(400, ['ok' => false, 'message' => 'Unrecognized reference number.']);
}

// Same pre-fulfillment window on both types — "ready" is left OUT on
// purpose (see doc comment above); a customer past that point should
// contact the store instead of self-cancelling.
$cancellableStatuses = $recordType === 'reservation'
    ? ['reserved', 'preparing']
    : ['pending', 'preparing'];

$db = get_db_connection();

try {
    $db->beginTransaction();

    if ($recordType === 'reservation') {
        $stmt = $db->prepare(
            'SELECT * FROM reservations WHERE reservation_no = :ref AND customer_contact = :contact LIMIT 1 FOR UPDATE'
        );
        $stmt->execute([':ref' => $refNo, ':contact' => $contact]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        $stmt = $db->prepare(
            'SELECT * FROM pending_orders WHERE order_no = :ref AND customer_contact = :contact LIMIT 1 FOR UPDATE'
        );
        $stmt->execute([':ref' => $refNo, ':contact' => $contact]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    if (!$row) {
        $db->rollBack();
        respond(404, ['ok' => false, 'message' => 'No matching order or reservation found for that reference and contact number.']);
    }
    if (!in_array($row['status'], $cancellableStatuses, true)) {
        $db->rollBack();
        $why = $row['status'] === 'ready'
            ? 'This is already ready for pickup — please contact the store directly to cancel it.'
            : 'This can no longer be cancelled — it has already been ' . $row['status'] . '.';
        respond(409, ['ok' => false, 'message' => $why]);
    }

    if ($recordType === 'reservation') {
        $itemsStmt = $db->prepare('SELECT * FROM reservation_items WHERE reservation_id = :id');
        $itemsStmt->execute([':id' => $row['id']]);
        $lines = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $itemsStmt = $db->prepare('SELECT * FROM pending_order_items WHERE pending_order_id = :id');
        $itemsStmt->execute([':id' => $row['id']]);
        $lines = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Restore the stock set aside when this was created — same as
    // orders-process.php's staff-side cancel.
    $restoreStock = $db->prepare('UPDATE products SET stock_qty = stock_qty + :qty WHERE id = :pid');
    $insertMovement = $db->prepare(
        'INSERT INTO stock_movements (product_id, change_qty, reason, reference_id) VALUES (:pid, :qty, "void", :ref)'
    );
    foreach ($lines as $line) {
        if (!$line['product_id']) continue;
        $restoreStock->execute([':qty' => $line['quantity'], ':pid' => $line['product_id']]);
        $insertMovement->execute([':pid' => $line['product_id'], ':qty' => $line['quantity'], ':ref' => $row['id']]);
    }

    if ($recordType === 'reservation') {
        $db->prepare(
            'UPDATE reservations
             SET status = "cancelled", cancelled_by = "customer", cancellation_reason = :reason, cancelled_at = NOW()
             WHERE id = :id'
        )->execute([':reason' => $reason, ':id' => $row['id']]);
    } else {
        $db->prepare(
            'UPDATE pending_orders
             SET status = "cancelled", cancelled_by = "customer", cancellation_reason = :reason, cancelled_at = NOW()
             WHERE id = :id'
        )->execute([':reason' => $reason, ':id' => $row['id']]);
    }

    $db->commit();
    respond(200, ['ok' => true, 'ref' => $refNo, 'status' => 'cancelled']);
} catch (Throwable $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    error_log('[customer-order-cancel] ' . $e->getMessage() . ' @ line ' . $e->getLine());
    respond(500, ['ok' => false, 'message' => 'Could not cancel this right now. Please try again.']);
}