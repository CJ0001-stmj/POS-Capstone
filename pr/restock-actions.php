<?php
/**
 * Restock request actions (AJAX only, called from restock.js).
 *
 * POST action=create           { product_id, quantity }        any logged-in user
 * POST action=create_bulk      { items: JSON [{product_id,quantity}] }  any logged-in user
 * POST action=advance          { request_id, to_stage }        manager/admin only
 * POST action=decline          { request_id, reason }          manager/admin only
 *
 * Every stage change (requested/reviewed/sent_to_supplier/delivered/declined)
 * writes a row to restock_notifications so the requester sees progress in
 * the bell dropdown without polling purchase_requests directly.
 *
 * Always returns JSON: { ok: bool, error?: string, ...payload }
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Not logged in.']);
    exit;
}
if (!isset($pdo) || !($pdo instanceof PDO)) {
    require_once __DIR__ . '/../db.php';
    $pdo = get_db_connection();
}

$userId     = (int) $_SESSION['user_id'];
$userRole   = $_SESSION['user_role'] ?? 'cashier';
$isReviewer = in_array($userRole, ['admin', 'manager'], true);
$action     = $_POST['action'] ?? '';

// CSRF check — token minted per-session by restock.php / restock-review.php,
// must be echoed back on every state-changing POST here.
$csrfToken = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['restock_csrf']) || !hash_equals($_SESSION['restock_csrf'], $csrfToken)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Invalid or missing CSRF token.']);
    exit;
}

// Valid forward transitions only — no skipping steps, no going backwards.
$ALLOWED_TRANSITIONS = [
    'requested' => 'reviewed',
    'reviewed'  => 'sent_to_supplier',
    'sent_to_supplier' => 'delivered',
];

function fail(string $msg, int $code = 400): never {
    http_response_code($code);
    echo json_encode(['ok' => false, 'error' => $msg]);
    exit;
}

// Fire one notification row. Called on every stage change so the bell's
// "Restock Updates" tab always has something fresh to show.
function notify(PDO $pdo, int $userId, int $requestId, string $stage, string $message): void {
    $stmt = $pdo->prepare(
        "INSERT INTO restock_notifications (user_id, request_id, stage, message, created_at)
         VALUES (:uid, :rid, :stage, :msg, NOW())"
    );
    $stmt->execute([':uid' => $userId, ':rid' => $requestId, ':stage' => $stage, ':msg' => $message]);
}

// Managers/admins who should hear about newly-submitted requests.
function get_reviewer_ids(PDO $pdo): array {
    return array_column(
        $pdo->query("SELECT id FROM users WHERE role IN ('admin', 'manager')")->fetchAll(),
        'id'
    );
}

$STAGE_MESSAGES = [
    'requested'        => 'Restock request submitted — awaiting review.',
    'reviewed'         => 'Restock request reviewed.',
    'sent_to_supplier' => 'Restock request sent to supplier.',
    'delivered'        => 'Restock delivered and stock updated.',
    'declined'         => 'Restock request declined.',
];

switch ($action) {

    case 'create': {
        $productId = (int) ($_POST['product_id'] ?? 0);
        $quantity  = (int) ($_POST['quantity'] ?? 0);
        if ($productId <= 0 || $quantity <= 0) {
            fail('Product and a positive quantity are required.');
        }

        // Confirm the product actually exists (and is currently low stock —
        // requests should only be raised off the low-stock list shown to the user).
        $stmt = $pdo->prepare('SELECT id, name, stock_qty, low_stock_threshold FROM products WHERE id = :id');
        $stmt->execute([':id' => $productId]);
        $product = $stmt->fetch();
        if (!$product) {
            fail('Product not found.', 404);
        }
        if ((int) $product['stock_qty'] > 200) {
            fail('Product is not currently low stock.');
        }

        $batchId = bin2hex(random_bytes(16));
        $stmt = $pdo->prepare(
            "INSERT INTO purchase_requests
                (requested_by_id, batch_id, product_id, quantity_requested, stage, status, created_at)
             VALUES (:uid, :bid, :pid, :qty, 'requested', 'pending', NOW())"
        );
        $stmt->execute([':uid' => $userId, ':bid' => $batchId, ':pid' => $productId, ':qty' => $quantity]);
        $newId = (int) $pdo->lastInsertId();

        notify($pdo, $userId, $newId, 'requested', $STAGE_MESSAGES['requested']);
        foreach (get_reviewer_ids($pdo) as $rid) {
            notify($pdo, $rid, $newId, 'requested', "New restock request for {$product['name']} needs review. Filed by a " . ucfirst($userRole) . ".");
        }

        echo json_encode(['ok' => true, 'request_id' => $newId, 'batch_id' => $batchId, 'stage' => 'requested']);
        break;
    }

    // Bulk version of 'create' — one submit for many low-stock products at
    // once instead of filling/submitting each product's form one by one.
    // POST items = JSON array of { product_id, quantity }.
    case 'create_bulk': {
        $itemsRaw = $_POST['items'] ?? '[]';
        $items = json_decode($itemsRaw, true);
        if (!is_array($items) || count($items) === 0) {
            fail('No items to request.');
        }

        $created = [];
        $batchId = bin2hex(random_bytes(16));
        $pdo->beginTransaction();
        try {
            $productStmt = $pdo->prepare('SELECT id, name, stock_qty, low_stock_threshold FROM products WHERE id = :id');
            $insertStmt  = $pdo->prepare(
                "INSERT INTO purchase_requests
                    (requested_by_id, batch_id, product_id, quantity_requested, stage, status, created_at)
                 VALUES (:uid, :bid, :pid, :qty, 'requested', 'pending', NOW())"
            );

            foreach ($items as $item) {
                $productId = (int) ($item['product_id'] ?? 0);
                $quantity  = (int) ($item['quantity'] ?? 0);
                if ($productId <= 0 || $quantity <= 0) {
                    continue; // skip incomplete rows rather than failing the whole batch
                }
                $productStmt->execute([':id' => $productId]);
                $product = $productStmt->fetch();
                if (!$product) continue;
                if ((int) $product['stock_qty'] > 200) continue; // not low stock, skip

                $insertStmt->execute([':uid' => $userId, ':bid' => $batchId, ':pid' => $productId, ':qty' => $quantity]);
                $created[] = ['request_id' => (int) $pdo->lastInsertId(), 'product_name' => $product['name']];
            }

            if (count($created) === 0) {
                $pdo->rollBack();
                fail('None of the submitted items were valid.');
            }

            // One combined notification for the requester (not one per item),
            // plus one combined heads-up per reviewer.
            $names = implode(', ', array_column($created, 'product_name'));
            notify($pdo, $userId, $created[0]['request_id'], 'requested',
                count($created) . ' restock requests submitted: ' . $names);
            foreach (get_reviewer_ids($pdo) as $rid) {
                notify($pdo, $rid, $created[0]['request_id'], 'requested',
                    count($created) . ' new restock requests submitted by a ' . ucfirst($userRole) . ': ' . $names);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            fail('Failed to create bulk request: ' . $e->getMessage(), 500);
        }

        echo json_encode(['ok' => true, 'created' => $created, 'batch_id' => $batchId, 'count' => count($created)]);
        break;
    }

    case 'advance': {
        if (!$isReviewer) {
            fail('Only managers/admins can advance a request.', 403);
        }
        $requestId = (int) ($_POST['request_id'] ?? 0);
        $toStage   = $_POST['to_stage'] ?? '';

        $stmt = $pdo->prepare(
            'SELECT pr.id, pr.stage, pr.product_id, pr.quantity_requested, pr.requested_by_id, p.stock_qty, p.low_stock_threshold
             FROM purchase_requests pr LEFT JOIN products p ON p.id = pr.product_id
             WHERE pr.id = :id'
        );
        $stmt->execute([':id' => $requestId]);
        $req = $stmt->fetch();
        if (!$req) fail('Request not found.', 404);

        $expectedNext = $ALLOWED_TRANSITIONS[$req['stage']] ?? null;
        if ($expectedNext === null || $expectedNext !== $toStage) {
            fail("Cannot move from '{$req['stage']}' to '{$toStage}'.");
        }

        $pdo->beginTransaction();
        try {
            if ($toStage === 'reviewed') {
                // Evaluate against current inventory availability, snapshot the
                // stock level seen at review time for the audit trail.
                $stmt = $pdo->prepare(
                    "UPDATE purchase_requests
                     SET stage = 'reviewed', reviewed_by_id = :uid, last_actioned_by_id = :uid2, reviewed_at = NOW(), stock_at_review = :stock
                     WHERE id = :id"
                );
                $stmt->execute([':uid' => $userId, ':uid2' => $userId, ':stock' => $req['stock_qty'], ':id' => $requestId]);
            } elseif ($toStage === 'sent_to_supplier') {
                $stmt = $pdo->prepare("UPDATE purchase_requests SET stage = 'sent_to_supplier', sent_at = NOW(), last_actioned_by_id = :uid WHERE id = :id");
                $stmt->execute([':uid' => $userId, ':id' => $requestId]);
            } elseif ($toStage === 'delivered') {
                $qtyReceived = (int) ($_POST['quantity_received'] ?? $req['quantity_requested']);
                if ($qtyReceived <= 0) {
                    $pdo->rollBack();
                    fail('Quantity received must be a positive number.');
                }
                $stmt = $pdo->prepare(
                    "UPDATE purchase_requests
                     SET stage = 'delivered', status = 'fulfilled', delivered_at = NOW(), quantity_received = :qty, last_actioned_by_id = :uid
                     WHERE id = :id"
                );
                $stmt->execute([':qty' => $qtyReceived, ':uid' => $userId, ':id' => $requestId]);

                // Restock the product now that delivery is confirmed.
                $stmt = $pdo->prepare('UPDATE products SET stock_qty = stock_qty + :qty WHERE id = :pid');
                $stmt->execute([':qty' => $qtyReceived, ':pid' => $req['product_id']]);

                // Audit trail row so Stock Monitoring's "Recent Restocks"
                // panel (reads stock_movements WHERE reason='restock')
                // and any stock-history view picks this delivery up too.
                $stmt = $pdo->prepare(
                    "INSERT INTO stock_movements (product_id, change_qty, reason, reference_id)
                     VALUES (:pid, :qty, 'restock', :rid)"
                );
                $stmt->execute([':pid' => $req['product_id'], ':qty' => $qtyReceived, ':rid' => $requestId]);
            }
            notify($pdo, (int) $req['requested_by_id'], $requestId, $toStage, $STAGE_MESSAGES[$toStage] ?? "Request moved to {$toStage}.");
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            fail('Failed to update request: ' . $e->getMessage(), 500);
        }

        echo json_encode(['ok' => true, 'stage' => $toStage]);
        break;
    }

    case 'decline': {
        if (!$isReviewer) {
            fail('Only managers/admins can decline a request.', 403);
        }
        $requestId = (int) ($_POST['request_id'] ?? 0);
        $reason    = trim((string) ($_POST['reason'] ?? ''));

        $stmt = $pdo->prepare("SELECT stage, requested_by_id FROM purchase_requests WHERE id = :id");
        $stmt->execute([':id' => $requestId]);
        $req = $stmt->fetch();
        if (!$req) fail('Request not found.', 404);
        if (in_array($req['stage'], ['delivered', 'declined'], true)) {
            fail('Request already finalized.');
        }

        $finalReason = $reason ?: 'No reason given.';
        $stmt = $pdo->prepare(
            "UPDATE purchase_requests
             SET stage = 'declined', status = 'declined', reviewed_by_id = :uid, last_actioned_by_id = :uid2, reviewed_at = NOW(), decline_reason = :reason
             WHERE id = :id"
        );
        $stmt->execute([':uid' => $userId, ':uid2' => $userId, ':reason' => $finalReason, ':id' => $requestId]);

        notify($pdo, (int) $req['requested_by_id'], $requestId, 'declined', $STAGE_MESSAGES['declined'] . ' Reason: ' . $finalReason);

        echo json_encode(['ok' => true, 'stage' => 'declined']);
        break;
    }

    default:
        fail('Unknown action.');
}