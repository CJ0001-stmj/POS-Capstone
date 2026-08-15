<?php
/**
 * Pre-shift lock guard.
 *
 * Require this at the very top of any cashier-facing module page that
 * should stay closed until the cashier's assigned shift actually starts
 * (pos.php, orders.php, admin-messages.php, etc) — same rule
 * dashboard-cashier.php uses to grey out its module tiles, just
 * enforced server-side so typing the URL directly can't skip it.
 *
 * Usage — first line after opening <?php tag, before any other output:
 *
 *     require_once __DIR__ . '/../shift-lock-guard.php';
 *
 * Only restricts role=cashier. Admins/managers are never touched.
 * No-ops entirely if the cashier has no assigned shift on file.
 */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}

$userRole = $_SESSION['user_role'] ?? 'cashier';
if ($userRole !== 'cashier') {
    return; // admins/managers aren't subject to shift hours
}

require_once __DIR__ . '/db.php';
if (!isset($pdo) || !($pdo instanceof PDO)) {
    $pdo = get_db_connection();
}

$stmt = $pdo->prepare('SELECT shift_start FROM users WHERE id = :uid');
$stmt->execute([':uid' => $_SESSION['user_id']]);
$shiftStartAssigned = $stmt->fetchColumn();

if (!$shiftStartAssigned) {
    return; // no shift assigned — nothing to enforce
}

date_default_timezone_set('Asia/Manila');
$now = new DateTime();
$scheduledStart = (clone $now)->setTime(
    (int)(new DateTime($shiftStartAssigned))->format('H'),
    (int)(new DateTime($shiftStartAssigned))->format('i'),
    0
);

if ($now < $scheduledStart) {
    header('Location: /dashboard.php?locked=1');
    exit;
}
