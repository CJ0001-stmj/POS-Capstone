<?php
/**
 * Walk-in order checkout — cash only.
 *
 * Called from orders.js when transactionType === 'order'. Unlike a
 * reservation (stock set aside, payment later), this finalizes the sale
 * immediately: validates stock, deducts it, records the sale + line
 * items, and hands back everything orders.js needs to render a receipt.
 * No other payment method is accepted here — walk-ins pay cash on the
 * spot; card/GCash stay on pos.php's own checkout.
 */
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../prm/promotion_engine.php';

// Philippine standard VAT rate (BIR). Catalog prices are VAT-inclusive,
// so this is backed OUT of the total, not added on top:
//   vat_amount     = total - (total / 1.12)
//   vatable_sales  = total - vat_amount   (i.e. total / 1.12)
const VAT_RATE = 0.12;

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

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$items = is_array($input['items'] ?? null) ? $input['items'] : [];
$applyPromo = !empty($input['apply_promo']);
$amountReceived = round((float) ($input['amount_received'] ?? 0), 2);

// Set when this checkout came from "Recreate in POS" on Receipt History —
// instead of inserting a fresh sale, we update this sale in place (same
// receipt_no) and flag it "modified" rather than issuing a new receipt.
$recreateOfSaleId = (int) ($input['recreate_of'] ?? 0);

if (empty($items)) {
    respond(400, ['ok' => false, 'message' => 'Add at least one item before checking out.']);
}

$db = get_db_connection();

try {
    $db->beginTransaction();

    // Per-product clearance promos (Near Expiration / Slow Selling / Replaced
    // by Newer Model), maintained by the promotion engine scan. Always
    // applied when present - unlike the storewide promo, there's no
    // cashier toggle for these, they're tied to the specific item.
    $productPromos = all_product_promotions($db);

    // Recreating an existing receipt: lock it, check permission, and give
    // back stock for whatever it currently holds so the new items below
    // get validated against accurate stock. If the sale was already voided,
    // that stock is already back — nothing to reverse.
    $originalSale = null;
    if ($recreateOfSaleId > 0) {
        $stmt = $db->prepare('SELECT id, cashier_id, status, receipt_no, created_at FROM sales WHERE id = :id FOR UPDATE');
        $stmt->execute([':id' => $recreateOfSaleId]);
        $originalSale = $stmt->fetch();
        if (!$originalSale) {
            $db->rollBack();
            respond(404, ['ok' => false, 'message' => 'Original receipt not found.']);
        }

        $roleStmt = $db->prepare('SELECT role FROM users WHERE id = :id');
        $roleStmt->execute([':id' => $_SESSION['user_id']]);
        $userRole = $roleStmt->fetchColumn() ?: ($_SESSION['user_role'] ?? 'cashier');
        if ($userRole === 'cashier' && (int) $originalSale['cashier_id'] !== (int) $_SESSION['user_id']) {
            $db->rollBack();
            respond(403, ['ok' => false, 'message' => 'You can only recreate your own receipts.']);
        }

        if ($originalSale['status'] !== 'voided') {
            $oldItemsStmt = $db->prepare('SELECT product_id, quantity FROM sale_items WHERE sale_id = :sale_id');
            $oldItemsStmt->execute([':sale_id' => $recreateOfSaleId]);
            $reverseStock = $db->prepare('UPDATE products SET stock_qty = stock_qty + :qty WHERE id = :id');
            $reverseMovement = $db->prepare(
                'INSERT INTO stock_movements (product_id, change_qty, reason, reference_id)
                 VALUES (:product_id, :change_qty, "modify_reversal", :reference_id)'
            );
            foreach ($oldItemsStmt->fetchAll() as $oldItem) {
                if (empty($oldItem['product_id'])) continue; // product may have been deleted since
                $reverseStock->execute([':qty' => $oldItem['quantity'], ':id' => $oldItem['product_id']]);
                $reverseMovement->execute([
                    ':product_id'   => $oldItem['product_id'],
                    ':change_qty'   => $oldItem['quantity'],
                    ':reference_id' => $recreateOfSaleId,
                ]);
            }
        }

        // Old line items get fully replaced by whatever's in $items below.
        $db->prepare('DELETE FROM sale_items WHERE sale_id = :sale_id')->execute([':sale_id' => $recreateOfSaleId]);
    }

    // Lock every product row this sale touches so stock can't drift out
    // from under us if two cashiers ring up the same item at once.
    $lines = [];
    $subtotal = 0.0;

    foreach ($items as $line) {
        $productId = (int) ($line['product_id'] ?? 0);
        $qty       = (int) ($line['quantity'] ?? 0);
        if ($productId <= 0 || $qty <= 0) continue;

        $stmt = $db->prepare('SELECT id, name, price, stock_qty FROM products WHERE id = :id AND is_active = 1 FOR UPDATE');
        $stmt->execute([':id' => $productId]);
        $product = $stmt->fetch();
        if (!$product) {
            $db->rollBack();
            respond(404, ['ok' => false, 'message' => 'One of the items in this order is no longer available.']);
        }
        if ($qty > (int) $product['stock_qty']) {
            $db->rollBack();
            respond(409, ['ok' => false, 'message' => "Not enough stock for {$product['name']} — only {$product['stock_qty']} left."]);
        }

        $grossTotal = round((float) $product['price'] * $qty, 2);

        $productPromo = $productPromos[$productId] ?? null;
        $itemDiscount = $productPromo
            ? round($grossTotal * ((float) $productPromo['discount_percent'] / 100), 2)
            : 0.0;
        $lineTotal = round($grossTotal - $itemDiscount, 2);
        $subtotal += $lineTotal;

        $lines[] = [
            'product_id'      => (int) $product['id'],
            'name'            => $product['name'],
            'unit_price'      => (float) $product['price'],
            'quantity'        => $qty,
            'line_total'      => $lineTotal,
            'stock_qty'       => (int) $product['stock_qty'],
            'promotion_id'    => $productPromo['promotion_id'] ?? null,
            'promotion_name'  => $productPromo['name'] ?? null,
            'discount_amount' => $itemDiscount,
        ];
    }

    if (empty($lines)) {
        $db->rollBack();
        respond(400, ['ok' => false, 'message' => 'Add at least one item before checking out.']);
    }

    $subtotal = round($subtotal, 2);

    $promo = $applyPromo ? active_storewide_promotion($db) : null;
    $discount = $promo ? round($subtotal * ((float) $promo['discount_percent'] / 100), 2) : 0.0;
    $total = round($subtotal - $discount, 2);

    if ($amountReceived < $total) {
        $db->rollBack();
        respond(400, ['ok' => false, 'message' => 'Amount received is less than the total due.']);
    }
    $changeDue = round($amountReceived - $total, 2);

    $vatAmount = round($total - ($total / (1 + VAT_RATE)), 2);
    $vatableSales = round($total - $vatAmount, 2);

    // Receipts show the cashier's username, not their raw email — same
    // "before the @" convention used across the rest of the app (topbar,
    // receipt-history.php, etc).
    $cashierUsername = explode('@', $_SESSION['user_email'])[0];

    $itemCount = array_sum(array_column($lines, 'quantity'));

    if ($originalSale) {
        // Recreate flow: same receipt_no, same row — status flips to
        // "modified" instead of a new "completed" sale being issued.
        $saleId = $recreateOfSaleId;
        $receiptNo = $originalSale['receipt_no'];
        $db->prepare(
            'UPDATE sales SET
                subtotal = :subtotal, discount = :discount, promotion_id = :promotion_id, promotion_name = :promotion_name,
                vatable_sales = :vatable_sales, vat_amount = :vat_amount, total = :total,
                amount_received = :amount_received, change_due = :change_due, payment_method = "cash",
                item_count = :item_count, status = "modified",
                void_reason = NULL, voided_by = NULL, voided_at = NULL,
                modified_by = :modified_by, modified_at = NOW()
             WHERE id = :id'
        )->execute([
            ':subtotal'        => $subtotal,
            ':discount'        => $discount,
            ':promotion_id'    => $promo['id'] ?? null,
            ':promotion_name'  => $promo['name'] ?? null,
            ':vatable_sales'   => $vatableSales,
            ':vat_amount'      => $vatAmount,
            ':total'           => $total,
            ':amount_received' => $amountReceived,
            ':change_due'      => $changeDue,
            ':item_count'      => $itemCount,
            ':modified_by'     => $_SESSION['user_id'],
            ':id'              => $saleId,
        ]);
    } else {
        $insert = $db->prepare(
            'INSERT INTO sales
                (receipt_no, cashier_id, cashier_email, subtotal, discount, promotion_id, promotion_name,
                 vatable_sales, vat_amount, total, amount_received, change_due, payment_method, item_count, status)
             VALUES
                (:receipt_no, :cashier_id, :cashier_email, :subtotal, :discount, :promotion_id, :promotion_name,
                 :vatable_sales, :vat_amount, :total, :amount_received, :change_due, "cash", :item_count, "completed")'
        );
        $insert->execute([
            ':receipt_no'      => 'PENDING',
            ':cashier_id'      => $_SESSION['user_id'],
            ':cashier_email'   => $_SESSION['user_email'],
            ':subtotal'        => $subtotal,
            ':discount'        => $discount,
            ':promotion_id'    => $promo['id'] ?? null,
            ':promotion_name'  => $promo['name'] ?? null,
            ':vatable_sales'   => $vatableSales,
            ':vat_amount'      => $vatAmount,
            ':total'           => $total,
            ':amount_received' => $amountReceived,
            ':change_due'      => $changeDue,
            ':item_count'      => $itemCount,
        ]);

        $saleId = (int) $db->lastInsertId();
        $receiptNo = 'RY' . date('Ymd') . '-' . str_pad((string) $saleId, 5, '0', STR_PAD_LEFT);
        $db->prepare('UPDATE sales SET receipt_no = :r WHERE id = :id')
           ->execute([':r' => $receiptNo, ':id' => $saleId]);
    }

    $itemInsert = $db->prepare(
        'INSERT INTO sale_items
            (sale_id, product_id, product_name, promotion_id, promotion_name, unit_price, discount_amount, quantity, line_total)
         VALUES
            (:sale_id, :product_id, :product_name, :promotion_id, :promotion_name, :unit_price, :discount_amount, :quantity, :line_total)'
    );
    $stockUpdate = $db->prepare('UPDATE products SET stock_qty = stock_qty - :qty WHERE id = :id');
    $movementReason = $originalSale ? 'modify' : 'sale';
    $movementInsert = $db->prepare(
        'INSERT INTO stock_movements (product_id, change_qty, reason, reference_id)
         VALUES (:product_id, :change_qty, :reason, :reference_id)'
    );

    $responseItems = [];
    foreach ($lines as $line) {
        $itemInsert->execute([
            ':sale_id'         => $saleId,
            ':product_id'      => $line['product_id'],
            ':product_name'    => $line['name'],
            ':promotion_id'    => $line['promotion_id'],
            ':promotion_name'  => $line['promotion_name'],
            ':unit_price'      => $line['unit_price'],
            ':discount_amount' => $line['discount_amount'],
            ':quantity'        => $line['quantity'],
            ':line_total'      => $line['line_total'],
        ]);
        $stockUpdate->execute([':qty' => $line['quantity'], ':id' => $line['product_id']]);
        $movementInsert->execute([
            ':product_id'   => $line['product_id'],
            ':change_qty'   => -$line['quantity'],
            ':reason'       => $movementReason,
            ':reference_id' => $saleId,
        ]);

        $responseItems[] = [
            'product_id'      => $line['product_id'],
            'name'            => $line['name'],
            'unit_price'      => $line['unit_price'],
            'quantity'        => $line['quantity'],
            'line_total'      => $line['line_total'],
            'promotion_name'  => $line['promotion_name'],
            'discount_amount' => $line['discount_amount'],
            'remaining_stock' => $line['stock_qty'] - $line['quantity'],
        ];
    }

    $db->commit();

    respond(200, [
        'ok'   => true,
        'sale' => [
            'id'              => $saleId,
            'receipt_no'      => $receiptNo,
            'cashier_email'   => $_SESSION['user_email'],
            'cashier_name'    => $cashierUsername,
            'subtotal'        => $subtotal,
            'discount'        => $discount,
            'promotion_name'  => $promo['name'] ?? null,
            'vatable_sales'   => $vatableSales,
            'vat_amount'      => $vatAmount,
            'total'           => $total,
            'amount_received' => $amountReceived,
            'change_due'      => $changeDue,
            'payment_method'  => 'cash',
            'item_count'      => $itemCount,
            'status'          => $originalSale ? 'modified' : 'completed',
            'created_at'      => (new DateTime())->format('M j, Y g:i A'),
            'items'           => $responseItems,
        ],
    ]);
} catch (Throwable $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    respond(500, ['ok' => false, 'message' => 'Could not process this payment. Please try again.']);
}