<?php
/**
 * Out-of-shift page guard — direct-URL companion to the nav lockdown
 * already in sidebar-cashier.php (that one just greys out links; this
 * one stops a cashier who types the URL straight in, or hits an old
 * bookmark, while outside their assigned shift window).
 *
 * Same-day shift assumed, same as sidebar-cashier.php and attendance.php
 * (an overnight shift like 22:00-06:00 would need this tweaked).
 *
 * USAGE — include on every cashier-facing page EXCEPT attendance.php
 * itself, right after session_start() + db.php are loaded:
 *
 *     require_once __DIR__ . '/../db.php';
 *     session_start();
 *     require_once __DIR__ . '/../shift-guard.php';
 *
 * Non-cashier roles (admin/manager) are skipped entirely — this only
 * ever fires for role === 'cashier'.
 */

if (!empty($_SESSION['user_id']) && ($_SESSION['user_role'] ?? '') === 'cashier') {
    $pdo = $pdo ?? get_db_connection();
    $shiftStmt = $pdo->prepare('SELECT shift_start, shift_end FROM users WHERE id = :uid');
    $shiftStmt->execute([':uid' => $_SESSION['user_id']]);
    $shiftRow = $shiftStmt->fetch();
    $shiftStart = $shiftRow['shift_start'] ?? null;
    $shiftEnd   = $shiftRow['shift_end'] ?? null;

    $outOfShift = true; // default: no shift assigned at all = treated as out-of-shift
    if ($shiftStart && $shiftEnd) {
        $nowTime = new DateTime('now', new DateTimeZone('Asia/Manila'));
        $today = $nowTime->format('Y-m-d');
        $start = new DateTime($today . ' ' . (new DateTime($shiftStart))->format('H:i:s'), new DateTimeZone('Asia/Manila'));
        $end   = new DateTime($today . ' ' . (new DateTime($shiftEnd))->format('H:i:s'), new DateTimeZone('Asia/Manila'));
        $outOfShift = ($nowTime < $start || $nowTime > $end);
    }

    if ($outOfShift) {
        header('Location: /sc/attendance.php?out_of_shift=1');
        exit;
    }
}
