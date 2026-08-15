<?php
/**
 * Shift-lock guard — cashiers only.
 *
 * A cashier viewing outside their assigned shift window (users.shift_start
 * / users.shift_end — same columns attendance.php already reads) is
 * off-shift: every module except My Attendance should be locked so they
 * can only go review their own record, not touch POS, Purchase Requests,
 * etc. Managers/admins are never affected.
 *
 * There's no separate clock-in table — attendance.php derives time-in/out
 * from login_audit rows, and being logged in already means a session is
 * open. So "on shift" here means "current time falls inside today's
 * assigned shift_start–shift_end", not a manual clock action.
 *
 * Include AFTER session_start()/db.php, with $pdo and $_SESSION['user_id']
 * already available (same convention as sidebar.php). Two ways to use it:
 *
 *   1. Call is_cashier_on_shift($pdo, $userId) to just get a bool — used
 *      by sidebar-cashier.php to grey out the nav.
 *
 *   2. Call enforce_shift_gate($pdo, $userId, $userRole) near the top of
 *      any cashier-facing page (after the login guard, before real work
 *      starts) — it 302s straight to Attendance if they're off-shift and
 *      not already there. Exempts attendance.php itself so they can
 *      review their record, plus staff-concern.php/admin-messages.php
 *      (filing a concern or reading a broadcast isn't "using a module"
 *      the same way POS/Purchase Requests/Orders are).
 *
 * NOTE: only dashboard.php calls enforce_shift_gate() so far. Any other
 * cashier-facing page (pos.php, orders.php, receipt-history.php, etc.)
 * needs the same two lines added at its own top to actually be locked —
 * this guard can't reach into files that weren't part of this change.
 *
 * Overnight shifts (e.g. 22:00–06:00) aren't handled — same same-day
 * assumption attendance.php's $requiredMinutes calc already makes.
 * If a cashier has no shift_start/shift_end assigned at all, they're
 * left unlocked (fail-open) rather than locked out with no way to know
 * why — an admin needs to set their schedule via User Access Control.
 */

const SHIFT_GATE_EXEMPT_PAGES = ['attendance.php', 'staff-concern.php', 'admin-messages.php', 'login.php', 'index.php'];

function is_cashier_on_shift(PDO $pdo, int $userId): bool {
    $stmt = $pdo->prepare('SELECT shift_start, shift_end FROM users WHERE id = :uid');
    $stmt->execute([':uid' => $userId]);
    $row = $stmt->fetch();

    $shiftStart = $row['shift_start'] ?? null;
    $shiftEnd   = $row['shift_end'] ?? null;
    if (!$shiftStart || !$shiftEnd) {
        return true; // no schedule assigned — nothing to lock against
    }

    // Compare time-of-day only, same-day window — matches attendance.php's
    // own $requiredMinutes math (strtotime() on a bare "HH:MM:SS" string
    // resolves against today's date).
    $now   = time();
    $start = strtotime($shiftStart);
    $end   = strtotime($shiftEnd);
    if ($start === false || $end === false) {
        return true; // unparseable schedule — fail open, don't lock blind
    }

    return $now >= $start && $now <= $end;
}

function enforce_shift_gate(PDO $pdo, int $userId, string $userRole): void {
    if ($userRole !== 'cashier') return;

    $currentPage = basename($_SERVER['PHP_SELF']);
    if (in_array($currentPage, SHIFT_GATE_EXEMPT_PAGES, true)) return;

    if (!is_cashier_on_shift($pdo, $userId)) {
        header('Location: /sc/attendance.php?locked=1');
        exit;
    }
}
