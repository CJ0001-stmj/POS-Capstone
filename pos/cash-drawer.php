<?php
/**
 * Cash Drawer Reconciliation — detects wrong change, missing/extra cash,
 * bad transaction entries, and cashier mistakes by comparing counted
 * cash against what the system expects.
 *
 *   Expected Cash = Starting Cash + Cash Sales (this session)
 *   Actual Cash   = counted by the cashier at close
 *   Discrepancy   = Actual Cash - Expected Cash
 *     negative -> missing cash (shortage, system sales loss)
 *     positive -> extra cash (overage, still worth flagging)
 *
 * Cash Sales only counts 'completed'/'modified' sales with
 * payment_method = 'cash' inside the session window — a sale that got
 * voided inside the same window is already excluded because its status
 * flipped to 'voided' (void-sale.php), so voids/refunds fall out of the
 * total automatically rather than needing a separate subtraction.
 *
 * One open session per cashier at a time.
 *
 * GET  ?action=status                        -> current open session (if any)
 * POST action=open  { starting_cash }        -> opens a session
 * POST action=close { actual_cash, note? }   -> closes it, returns discrepancy
 * GET  ?action=history&limit=20              -> this cashier's past sessions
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

$db = get_db_connection();

// Table is created lazily on first use so this feature doesn't need a
// separate manual migration step run before it — cheap no-op after the
// first call since CREATE TABLE IF NOT EXISTS is idempotent.
$db->exec(
    "CREATE TABLE IF NOT EXISTS cash_drawer_sessions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        cashier_id INT NULL,
        cashier_email VARCHAR(190) NOT NULL,
        starting_cash DECIMAL(10,2) NOT NULL,
        cash_sales_total DECIMAL(10,2) NULL,
        expected_cash DECIMAL(10,2) NULL,
        actual_cash DECIMAL(10,2) NULL,
        discrepancy DECIMAL(10,2) NULL,
        note VARCHAR(500) NULL,
        status ENUM('open','closed') NOT NULL DEFAULT 'open',
        opened_at DATETIME NOT NULL,
        closed_at DATETIME NULL,
        INDEX (cashier_id, status),
        INDEX (closed_at)
    )"
);

function current_open_session(PDO $db, int $cashierId): ?array {
    $stmt = $db->prepare(
        "SELECT * FROM cash_drawer_sessions WHERE cashier_id = :cid AND status = 'open' ORDER BY id DESC LIMIT 1"
    );
    $stmt->execute([':cid' => $cashierId]);
    return $stmt->fetch() ?: null;
}

$cashierId = (int) $_SESSION['user_id'];
$cashierEmail = $_SESSION['user_email'];
$method = $_SERVER['REQUEST_METHOD'];
$action = $method === 'GET' ? ($_GET['action'] ?? '') : ($_POST['action'] ?? (json_decode(file_get_contents('php://input'), true)['action'] ?? ''));

// POST bodies here are JSON (matches pos_checkout.php / void-sale.php convention)
$input = [];
if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    if (!$action) $action = $input['action'] ?? '';
}

if ($method === 'GET' && $action === 'status') {
    $open = current_open_session($db, $cashierId);
    respond(200, ['ok' => true, 'session' => $open]);
}

if ($method === 'GET' && $action === 'history') {
    $limit = max(1, min(50, (int) ($_GET['limit'] ?? 20)));
    $stmt = $db->prepare(
        "SELECT * FROM cash_drawer_sessions WHERE cashier_id = :cid AND status = 'closed'
         ORDER BY closed_at DESC LIMIT $limit"
    );
    $stmt->execute([':cid' => $cashierId]);
    respond(200, ['ok' => true, 'sessions' => $stmt->fetchAll()]);
}

if ($method !== 'POST') {
    respond(405, ['ok' => false, 'message' => 'Method not allowed.']);
}

if ($action === 'open') {
    if (current_open_session($db, $cashierId)) {
        respond(409, ['ok' => false, 'message' => 'A drawer session is already open — close it before starting a new one.']);
    }
    $startingCash = round((float) ($input['starting_cash'] ?? -1), 2);
    if ($startingCash < 0) {
        respond(400, ['ok' => false, 'message' => 'Enter a valid starting cash amount.']);
    }

    $stmt = $db->prepare(
        "INSERT INTO cash_drawer_sessions (cashier_id, cashier_email, starting_cash, status, opened_at)
         VALUES (:cid, :cemail, :starting, 'open', NOW())"
    );
    $stmt->execute([':cid' => $cashierId, ':cemail' => $cashierEmail, ':starting' => $startingCash]);
    $id = (int) $db->lastInsertId();

    respond(200, ['ok' => true, 'session' => current_open_session($db, $cashierId) ?: ['id' => $id]]);
}

if ($action === 'close') {
    $open = current_open_session($db, $cashierId);
    if (!$open) {
        respond(404, ['ok' => false, 'message' => 'No open drawer session to close.']);
    }
    $actualCash = round((float) ($input['actual_cash'] ?? -1), 2);
    if ($actualCash < 0) {
        respond(400, ['ok' => false, 'message' => 'Enter what you actually counted in the drawer.']);
    }
    $note = trim((string) ($input['note'] ?? ''));

    // Cash sales rung up by this cashier since the drawer opened. Voided
    // sales are already excluded — their status is 'voided', not
    // 'completed'/'modified' — so refunds/voids fall out on their own.
    $stmt = $db->prepare(
        "SELECT COALESCE(SUM(total), 0) FROM sales
         WHERE cashier_id = :cid AND payment_method = 'cash'
           AND status IN ('completed','modified')
           AND created_at >= :opened_at"
    );
    $stmt->execute([':cid' => $cashierId, ':opened_at' => $open['opened_at']]);
    $cashSales = round((float) $stmt->fetchColumn(), 2);

    $expectedCash = round((float) $open['starting_cash'] + $cashSales, 2);
    $discrepancy = round($actualCash - $expectedCash, 2);

    $upd = $db->prepare(
        "UPDATE cash_drawer_sessions SET
            cash_sales_total = :cash_sales, expected_cash = :expected, actual_cash = :actual,
            discrepancy = :discrepancy, note = :note, status = 'closed', closed_at = NOW()
         WHERE id = :id"
    );
    $upd->execute([
        ':cash_sales' => $cashSales,
        ':expected'   => $expectedCash,
        ':actual'     => $actualCash,
        ':discrepancy'=> $discrepancy,
        ':note'       => $note !== '' ? $note : null,
        ':id'         => $open['id'],
    ]);

    respond(200, ['ok' => true, 'session' => [
        'id'                => $open['id'],
        'starting_cash'     => (float) $open['starting_cash'],
        'cash_sales_total'  => $cashSales,
        'expected_cash'     => $expectedCash,
        'actual_cash'       => $actualCash,
        'discrepancy'       => $discrepancy,
        'opened_at'         => $open['opened_at'],
        'closed_at'         => (new DateTime())->format('Y-m-d H:i:s'),
    ]]);
}

respond(400, ['ok' => false, 'message' => 'Unknown action.']);
