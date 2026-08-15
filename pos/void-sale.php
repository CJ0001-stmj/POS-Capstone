<?php
/**
 * Void a completed sale from Receipt History.
 *
 * Used for the "customer canceled it / wants it changed" case: marks the
 * receipt voided, restores every line item's stock_qty, and logs a
 * stock_movements row per item (reason = 'void') so the audit trail
 * matches how sales/restocks are tracked elsewhere. Does NOT delete the
 * sale — the voided receipt stays visible in history with a void_reason,
 * voided_by, voided_at trail. To "regenerate" a corrected receipt, the
 * cashier re-runs the sale from scratch on pos.php (see recreate-sale.php
 * handoff below) — a fresh receipt number gets issued as normal.
 *
 * Access: admin/manager can void any receipt. Cashiers can only void
 * their own receipts (cashier_id matches session).
 */
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/../db.php';

function respond(int $status, array $body): void {
    http_response_code($status);
    echo json_encode($body);
    exit;
}

if (empty($_SESSION['user_id']) || empty($_SESSION['user_email'])) {
    respond(401, ['ok' => false, 'message' => 'Please log in again.']);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['ok' => false, 'message' => 'Method not allowed.']);
}

$input   = json_decode(file_get_contents('php://input'), true) ?? [];
$saleId  = (int) ($input['sale_id'] ?? 0);
$reason  = trim((string) ($input['reason'] ?? ''));

if ($saleId <= 0) {
    respond(400, ['ok' => false, 'message' => 'Missing sale id.']);
}
if ($reason === '') {
    respond(400, ['ok' => false, 'message' => 'Please give a reason for voiding this receipt.']);
}

$db = get_db_connection();

$stmt = $db->prepare("SELECT role FROM users WHERE id = :id");
$stmt->execute([':id' => $_SESSION['user_id']]);
$userRole = $stmt->fetchColumn() ?: ($_SESSION['user_role'] ?? 'cashier');

try {
    $db->beginTransaction();

    $stmt = $db->prepare('SELECT id, cashier_id, status, receipt_no FROM sales WHERE id = :id FOR UPDATE');
    $stmt->execute([':id' => $saleId]);
    $sale = $stmt->fetch();

    if (!$sale) {
        $db->rollBack();
        respond(404, ['ok' => false, 'message' => 'Receipt not found.']);
    }
    if ($sale['status'] === 'voided') {
        $db->rollBack();
        respond(409, ['ok' => false, 'message' => 'This receipt is already voided.']);
    }
    if ($userRole === 'cashier' && (int) $sale['cashier_id'] !== (int) $_SESSION['user_id']) {
        $db->rollBack();
        respond(403, ['ok' => false, 'message' => 'You can only void your own receipts.']);
    }

    // Restore stock for every line item on this sale, and log the
    // reversal the same way stock_movements tracks sales/restocks.
    $items = $db->prepare('SELECT product_id, quantity FROM sale_items WHERE sale_id = :sale_id');
    $items->execute([':sale_id' => $saleId]);

    $restock = $db->prepare('UPDATE products SET stock_qty = stock_qty + :qty WHERE id = :id');
    $movement = $db->prepare(
        'INSERT INTO stock_movements (product_id, change_qty, reason, reference_id)
         VALUES (:product_id, :change_qty, "void", :reference_id)'
    );

    foreach ($items->fetchAll() as $item) {
        if (empty($item['product_id'])) continue; // product may have been deleted since
        $restock->execute([':qty' => $item['quantity'], ':id' => $item['product_id']]);
        $movement->execute([
            ':product_id'   => $item['product_id'],
            ':change_qty'   => $item['quantity'],
            ':reference_id' => $saleId,
        ]);
    }

    $db->prepare(
        'UPDATE sales
         SET status = "voided", void_reason = :reason, voided_by = :voided_by, voided_at = NOW()
         WHERE id = :id'
    )->execute([
        ':reason'     => $reason,
        ':voided_by'  => $_SESSION['user_id'],
        ':id'         => $saleId,
    ]);

    $db->commit();

    respond(200, [
        'ok'   => true,
        'sale' => [
            'id'          => $saleId,
            'receipt_no'  => $sale['receipt_no'],
            'status'      => 'voided',
            'void_reason' => $reason,
        ],
    ]);
} catch (Throwable $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    respond(500, ['ok' => false, 'message' => 'Could not void this receipt. Please try again.']);
}
