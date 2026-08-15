<?php
/**
 * Customer-facing checkout. No staff session needed - anyone on the
 * shop page can hit this. Two flows, same cart shape:
 *
 *   type = "order"        -> lands in `pending_orders` (queue for staff
 *                             to collect cash + ring up at the counter,
 *                             same day / walk-in).
 *   type = "reservation"   -> lands in `reservations` (set aside for a
 *                             later pickup; staff settles it later on
 *                             the Orders & Reservations page).
 *
 * Both deduct stock immediately (it's spoken for either way) so the
 * catalog never oversells while something sits in the queue. Cancelling
 * either one from the staff side restores that stock - see
 * orders-process.php.
 *
 * Prices, promo math and stock are all re-derived server-side from the
 * `products` table under FOR UPDATE locks, same reasoning as
 * reservation_create.php / pos_checkout.php - nothing from the client
 * is trusted except which product + how many.
 */
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/prm/promotion_engine.php';
require_once __DIR__ . '/mail_config.php';
require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

// Prices in the catalog are VAT-inclusive (12% PH VAT already baked in).
// We don't add anything on top of the total - we just break the final
// total apart into net sale + VAT for the receipt / BIR records.
const VAT_RATE = 0.12;

function respond(int $status, array $body): void {
    http_response_code($status);
    echo json_encode($body);
    exit;
}

function peso_mail($n): string {
    return '₱' . number_format((float) $n, 2);
}

// Sends thank-you + receipt + status link to customer's email via SMTP.
// Returns true/false and logs the real reason on failure - order itself
// already committed, so a mail failure here must never roll it back.
function send_order_confirmation_email(
    string $toEmail,
    string $customerName,
    string $type,
    string $refNo,
    array $lines,
    float $netAmount,
    float $vatAmount,
    float $discount,
    ?string $promotionName,
    float $total
): bool {
    $isReservation = $type === 'reservation';
    $subject = ($isReservation ? 'Reservation' : 'Order') . " Confirmed - {$refNo} - RAM-YUM STORE";

    $rows = [];
    foreach ($lines as $l) {
        $rows[] = htmlspecialchars($l['name']) . " x{$l['quantity']} — " . peso_mail($l['line_total']);
    }
    $discountLine = $discount > 0
        ? '<p>Discount' . ($promotionName ? ' (' . htmlspecialchars($promotionName) . ')' : '') . ': -' . peso_mail($discount) . '</p>'
        : '';

    $statusUrl = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'ram-yum.example') . '/customer-order-status.php?ref=' . urlencode($refNo);

    $body = '<p>Hi ' . htmlspecialchars($customerName) . ',</p>'
        . '<p>Thank you for shopping with RAM-YUM STORE! Here is your ' . ($isReservation ? 'reservation' : 'order') . ' confirmation.</p>'
        . '<p><strong>Reference No: ' . htmlspecialchars($refNo) . '</strong></p>'
        . '<p>' . implode('<br>', $rows) . '</p>'
        . '<p>Vatable Sale: ' . peso_mail($netAmount) . '<br>VAT (12%): ' . peso_mail($vatAmount) . '</p>'
        . $discountLine
        . '<p><strong>Total: ' . peso_mail($total) . '</strong></p>'
        . '<p>' . ($isReservation
            ? 'Bring this reference number when you pick up and pay in-store.'
            : 'Head to the counter with this reference number to pay and collect your order.') . '</p>'
        . '<p>Track your order status anytime here: <a href="' . $statusUrl . '">' . $statusUrl . '</a></p>'
        . '<p>Thanks again for choosing us!<br>— RAM-YUM STORE</p>';

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;

        $mail->setFrom(SMTP_USER, SMTP_FROM_NAME);
        $mail->addAddress($toEmail, $customerName);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = strip_tags(str_replace(['<br>', '</p>'], "\n", $body));

        $mail->send();
        return true;
    } catch (\Throwable $e) {
        // Catches PHPMailerException AND any other fatal-ish error (bad
        // creds, host unreachable, gmail rejecting a non-app-password,
        // missing config constant, etc). Real reason lands here - check
        // this log first. Order itself already committed above, so a
        // mail failure here must NEVER surface as a broken response.
        $detail = isset($mail->ErrorInfo) && $mail->ErrorInfo !== '' ? $mail->ErrorInfo : $e->getMessage();
        error_log('[order-confirmation-email] failed to send to ' . $toEmail . ': ' . $detail);
        return false;
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['ok' => false, 'message' => 'Method not allowed.']);
}

$input = json_decode(file_get_contents('php://input'), true) ?? [];

$type = ($input['type'] ?? 'order') === 'reservation' ? 'reservation' : 'order';
$cart = $input['cart'] ?? [];
$customerName    = trim($input['customer_name'] ?? '');
$customerContact = trim($input['customer_contact'] ?? '');
$customerEmail   = trim($input['customer_email'] ?? '');
$notes           = trim($input['notes'] ?? '');
$paymentMethod   = 'cash'; // cash only, at the counter - not client-selectable
$applyStorewidePromo = filter_var($input['apply_promo'] ?? true, FILTER_VALIDATE_BOOLEAN);

if ($customerName === '') {
    respond(400, ['ok' => false, 'message' => 'Please tell us your name.']);
}
// Contact number still required for the ref+contact lookup on the
// track-order page.
if ($customerContact === '') {
    respond(400, ['ok' => false, 'message' => 'A contact number is required.']);
}
if (strlen($customerContact) > 11) {
    respond(400, ['ok' => false, 'message' => 'Contact number must be at most 11 digits.']);
}
// Email now required - we email the customer their receipt + order
// status instead of texting them.
if ($customerEmail === '') {
    respond(400, ['ok' => false, 'message' => 'An email address is required so we can send your receipt and order status.']);
}
if (!filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
    respond(400, ['ok' => false, 'message' => 'Please enter a valid email address.']);
}
if (!is_array($cart) || count($cart) === 0) {
    respond(400, ['ok' => false, 'message' => 'Your cart is empty.']);
}

// Normalize + de-duplicate: [{product_id, quantity}, ...]
$requested = [];
foreach ($cart as $line) {
    $pid = (int) ($line['product_id'] ?? 0);
    $qty = (int) ($line['quantity'] ?? 0);
    if ($pid <= 0 || $qty <= 0) {
        continue;
    }
    $requested[$pid] = ($requested[$pid] ?? 0) + $qty;
}
if (count($requested) === 0) {
    respond(400, ['ok' => false, 'message' => 'Your cart has no valid items.']);
}

$db = get_db_connection();

try {
    $db->beginTransaction();

    $ids = array_keys($requested);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $db->prepare(
        "SELECT id, name, price, stock_qty FROM products
         WHERE id IN ($placeholders) AND is_active = 1 FOR UPDATE"
    );
    $stmt->execute($ids);
    $productsById = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $p) {
        $productsById[(int) $p['id']] = $p;
    }

    $storewidePromo = $applyStorewidePromo ? active_storewide_promotion($db) : null;

    $subtotal = 0.0;
    $totalDiscount = 0.0;
    $itemCount = 0;
    $lines = [];
    $promoNamesUsed = [];

    foreach ($requested as $pid => $qty) {
        if (!isset($productsById[$pid])) {
            $db->rollBack();
            respond(400, ['ok' => false, 'message' => 'One of the items is no longer available.']);
        }
        $p = $productsById[$pid];
        if ($qty > (int) $p['stock_qty']) {
            $db->rollBack();
            respond(409, ['ok' => false, 'message' => "Not enough stock for \"{$p['name']}\" (only {$p['stock_qty']} left)."]);
        }
        $unitPrice = (float) $p['price'];
        $lineSubtotal = round($unitPrice * $qty, 2);

        $productPromo = best_product_promotion($db, $pid);
        $candidatePct = 0.0;
        $candidateId = null;
        $candidateName = null;
        if ($productPromo && (float) $productPromo['discount_percent'] > $candidatePct) {
            $candidatePct = (float) $productPromo['discount_percent'];
            $candidateId = (int) $productPromo['id'];
            $candidateName = $productPromo['name'];
        }
        if ($storewidePromo && (float) $storewidePromo['discount_percent'] > $candidatePct) {
            $candidatePct = (float) $storewidePromo['discount_percent'];
            $candidateId = (int) $storewidePromo['id'];
            $candidateName = $storewidePromo['name'];
        }

        $lineDiscount = $candidatePct > 0 ? round($lineSubtotal * ($candidatePct / 100), 2) : 0.00;
        $lineTotal = round($lineSubtotal - $lineDiscount, 2);

        $subtotal += $lineSubtotal;
        $totalDiscount += $lineDiscount;
        $itemCount += $qty;
        if ($candidateName) {
            $promoNamesUsed[$candidateName] = true;
        }

        $lines[] = [
            'product_id' => $pid,
            'name' => $p['name'],
            'unit_price' => $unitPrice,
            'quantity' => $qty,
            'discount_amount' => $lineDiscount,
            'line_total' => $lineTotal,
            'promotion_id' => $candidateId,
            'promotion_name' => $candidateName,
        ];
    }

    $subtotal = round($subtotal, 2);
    $discount = round($totalDiscount, 2);
    $total = round($subtotal - $discount, 2);

    // Total is VAT-inclusive already, so just split it: net + VAT = total.
    $netAmount = round($total / (1 + VAT_RATE), 2);
    $vatAmount = round($total - $netAmount, 2);

    $promotionId = null;
    $promotionName = null;
    if (count($promoNamesUsed) === 1) {
        $promotionName = array_key_first($promoNamesUsed);
        foreach ($lines as $l) {
            if ($l['promotion_name'] === $promotionName) {
                $promotionId = $l['promotion_id'];
                break;
            }
        }
    } elseif (count($promoNamesUsed) > 1) {
        $promotionName = 'Multiple promotions';
    }

    if ($type === 'reservation') {
        $insert = $db->prepare(
            'INSERT INTO reservations (reservation_no, customer_name, customer_contact, customer_email, notes, staff_id, staff_email, subtotal, discount, net_amount, vat_amount, promotion_id, promotion_name, total, item_count, payment_method, status)
             VALUES (:ref, :customer_name, :customer_contact, :customer_email, :notes, NULL, NULL, :subtotal, :discount, :net_amount, :vat_amount, :promotion_id, :promotion_name, :total, :item_count, :payment_method, "reserved")'
        );
    } else {
        $insert = $db->prepare(
            'INSERT INTO pending_orders (order_no, customer_name, customer_contact, customer_email, notes, subtotal, discount, net_amount, vat_amount, promotion_id, promotion_name, total, item_count, payment_method, status)
             VALUES (:ref, :customer_name, :customer_contact, :customer_email, :notes, :subtotal, :discount, :net_amount, :vat_amount, :promotion_id, :promotion_name, :total, :item_count, :payment_method, "pending")'
        );
    }
    $insert->execute([
        ':ref'              => 'PENDING',
        ':customer_name'    => $customerName,
        ':customer_contact' => $customerContact,
        ':customer_email'   => $customerEmail !== '' ? $customerEmail : null,
        ':notes'            => $notes !== '' ? $notes : null,
        ':subtotal'         => $subtotal,
        ':discount'         => $discount,
        ':net_amount'       => $netAmount,
        ':vat_amount'       => $vatAmount,
        ':promotion_id'     => $promotionId,
        ':promotion_name'   => $promotionName,
        ':total'            => $total,
        ':item_count'       => $itemCount,
        ':payment_method'   => $paymentMethod,
    ]);

    $newId = (int) $db->lastInsertId();

    if ($type === 'reservation') {
        $refNo = 'RSV' . date('Ymd') . '-' . str_pad((string) $newId, 5, '0', STR_PAD_LEFT);
        $db->prepare('UPDATE reservations SET reservation_no = :r WHERE id = :id')
           ->execute([':r' => $refNo, ':id' => $newId]);

        $insertItem = $db->prepare(
            'INSERT INTO reservation_items (reservation_id, product_id, promotion_id, product_name, unit_price, promotion_name, quantity, discount_amount, line_total)
             VALUES (:parent_id, :product_id, :promotion_id, :product_name, :unit_price, :promotion_name, :quantity, :discount_amount, :line_total)'
        );
    } else {
        $refNo = 'ORD' . date('Ymd') . '-' . str_pad((string) $newId, 5, '0', STR_PAD_LEFT);
        $db->prepare('UPDATE pending_orders SET order_no = :r WHERE id = :id')
           ->execute([':r' => $refNo, ':id' => $newId]);

        $insertItem = $db->prepare(
            'INSERT INTO pending_order_items (pending_order_id, product_id, promotion_id, product_name, unit_price, promotion_name, quantity, discount_amount, line_total)
             VALUES (:parent_id, :product_id, :promotion_id, :product_name, :unit_price, :promotion_name, :quantity, :discount_amount, :line_total)'
        );
    }

    // Stock is set aside the moment the customer submits, same as a
    // staff-made reservation - whether it's picked up today (order) or
    // later (reservation), the catalog can't oversell it in the meantime.
    $updateStock = $db->prepare('UPDATE products SET stock_qty = stock_qty - :qty WHERE id = :id');
    $insertMovement = $db->prepare(
        'INSERT INTO stock_movements (product_id, change_qty, reason, reference_id)
         VALUES (:product_id, :change_qty, "reservation", :reference_id)'
    );

    foreach ($lines as $line) {
        $insertItem->execute([
            ':parent_id'        => $newId,
            ':product_id'       => $line['product_id'],
            ':promotion_id'     => $line['promotion_id'],
            ':product_name'     => $line['name'],
            ':unit_price'       => $line['unit_price'],
            ':promotion_name'   => $line['promotion_name'],
            ':quantity'         => $line['quantity'],
            ':discount_amount'  => $line['discount_amount'],
            ':line_total'       => $line['line_total'],
        ]);
        $updateStock->execute([':qty' => $line['quantity'], ':id' => $line['product_id']]);
        $insertMovement->execute([
            ':product_id'   => $line['product_id'],
            ':change_qty'   => -$line['quantity'],
            ':reference_id' => $newId,
        ]);
    }

    $db->commit();

    send_order_confirmation_email(
        $customerEmail,
        $customerName,
        $type,
        $refNo,
        $lines,
        $netAmount,
        $vatAmount,
        $discount,
        $promotionName,
        $total
    );

    respond(200, [
        'ok' => true,
        'type' => $type,
        'reference_no' => $refNo,
        'customer_name' => $customerName,
        'items' => $lines,
        'subtotal' => $subtotal,
        'discount' => $discount,
        'net_amount' => $netAmount,
        'vat_amount' => $vatAmount,
        'vat_rate' => VAT_RATE,
        'promotion_name' => $promotionName,
        'total' => $total,
        'item_count' => $itemCount,
    ]);
} catch (Throwable $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    error_log('[order-submit] ' . $e->getMessage() . ' @ line ' . $e->getLine());
    respond(500, ['ok' => false, 'message' => 'Something went wrong submitting your order. Please try again.']);
}