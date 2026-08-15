<?php
/**
 * Cashier shift dashboard. Included (not requested directly) from
 * dashboard.php when $_SESSION['user_role'] === 'cashier'. Expects
 * $pdo, $userEmail, $userRole, $initials, and peso() to already be
 * in scope from dashboard.php.
 */


// If this file is included without $pdo in scope, fall back to using
// the shared DB helper.
if (!isset($pdo) || !($pdo instanceof PDO)) {
    require_once __DIR__ . '/db.php';
    $pdo = get_db_connection();
}

if (!function_exists('peso')) {
    function peso($n): string {
        return '₱' . number_format((float)$n, 0);
    }
}

// Ensure session data exists (dashboard.php usually starts it).
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
date_default_timezone_set('Asia/Manila'); // match login.php - keeps shift "time in" accurate

// Derive commonly expected session-backed variables (dashboard.php normally
// injects these into scope, but we make the file resilient).
$userEmail = $userEmail ?? ($_SESSION['user_email'] ?? '');
$userRole  = $userRole  ?? ($_SESSION['user_role'] ?? 'cashier');

// dashboard-cashier.php lives at root (same level as db.php), not one
// level down like pos/orm/sc pages — hence no ../ prefix here.
require_once __DIR__ . '/shift-guard.php';

// Pull full_name + assigned shift fresh from DB every load — session only
// holds email/role from login time, so a name edited later in User Access
// Control wouldn't show here without this until re-login. Shift times are
// admin-set schedule (users.shift_start/shift_end).
$meStmt = $pdo->prepare('SELECT full_name, shift_start, shift_end FROM users WHERE id = :uid');
$meStmt->execute([':uid' => $_SESSION['user_id']]);
$meRow = $meStmt->fetch();
$userFullName = $meRow['full_name'] ?? null;
$displayName  = $userFullName ?: explode('@', $userEmail)[0];
$initials     = strtoupper(substr($displayName, 0, 1));
$shiftStartAssigned = $meRow['shift_start'] ?? null;
$shiftEndAssigned   = $meRow['shift_end'] ?? null;


$now = new DateTime();

// $_SESSION['logged_in_at'] may be a Unix timestamp (int/numeric string)
// or a datetime string, depending on how login.php set it — blind (int)
// casting a datetime string silently gives 0 (Jan 1 1970), which broke
// every shift-time comparison below (punctuality modal + early-out
// lockout both always came out "not yet", even for cashiers well past
// shift end). Parse whichever shape it actually is instead of assuming.
function login_time_dt(?DateTime $fallback = null): DateTime {
    $fallback = $fallback ?: new DateTime();
    if (!isset($_SESSION['logged_in_at'])) {
        return $fallback;
    }
    $raw = $_SESSION['logged_in_at'];
    if (is_numeric($raw)) {
        return (new DateTime())->setTimestamp((int)$raw);
    }
    try {
        return new DateTime((string)$raw);
    } catch (Exception $e) {
        return $fallback;
    }
}

// Shift end timestamp (ms) for early-out lockout check on logout click.
$shiftStartForEnd = login_time_dt($now);
$shiftEndTs = null;
if ($shiftEndAssigned) {
    $endDt = (clone $shiftStartForEnd)->setTime(
        (int)(new DateTime($shiftEndAssigned))->format('H'),
        (int)(new DateTime($shiftEndAssigned))->format('i'),
        0
    );
    $shiftEndTs = $endDt->getTimestamp();
}

// ---------------------------------------------------------------
// Pre-shift lock — if it's not yet the cashier's scheduled shift_start,
// the module tiles below stay disabled (POS/Orders/Admin Messages all
// touch live transactions) and only Attendance stays open, so someone
// logging in early has something to do (review their record) without
// being able to ring up sales before their shift technically starts.
// ---------------------------------------------------------------
$shiftStartTs = null;
$shiftNotStartedYet = false;
if ($shiftStartAssigned) {
    $startDt = (clone $now)->setTime(
        (int)(new DateTime($shiftStartAssigned))->format('H'),
        (int)(new DateTime($shiftStartAssigned))->format('i'),
        0
    );
    $shiftStartTs = $startDt->getTimestamp();
    $shiftNotStartedYet = $now->getTimestamp() < $shiftStartTs;
}

// "Time in" = when this session's login happened (set by login.php on
// successful auth). Falls back to now if somehow missing.
$shiftStart = login_time_dt($now);

// ---------------------------------------------------------------
// Punctuality check-in modal — compares actual login time against
// the admin-assigned shift_start (same-day, same-clock comparison).
// Shows once per login session (flagged so a page refresh mid-shift
// doesn't pop it again), and only if an assigned shift is on file.
// ---------------------------------------------------------------
$showShiftModal = false;
$shiftModalTitle = '';
$shiftModalLine = '';
$shiftModalJoke = '';
$shiftModalTone = 'ontime'; // late | early | ontime

if ($shiftStartAssigned && empty($_SESSION['shift_modal_shown'])) {
    $scheduled = (clone $shiftStart)->setTime(
        (int)(new DateTime($shiftStartAssigned))->format('H'),
        (int)(new DateTime($shiftStartAssigned))->format('i'),
        0
    );
    $graceMinutes = 5;
    $diffMinutes = (int)round(($shiftStart->getTimestamp() - $scheduled->getTimestamp()) / 60);

    $lateJokes = [
        "The ramen broth doesn't wait for anyone, but okay, we'll let it slide.",
        "Fashionably late — very chef, very demure.",
        "Traffic, alarm clock, or bermuda triangle near your bed? Either way, you made it.",
        "The customers missed you more than you missed your alarm, apparently.",
    ];
    $earlyJokes = [
        "Look at you, beating the rooster to work.",
        "Early bird gets the extra bowl of siomai. Or at least our respect.",
        "Someone's trying to impress the manager today.",
        "Who are you and what have you done with a normal cashier's sleep schedule?",
    ];
    $onTimeJokes = [
        "Chef's kiss timing. Absolutely on the dot.",
        "Precision like a Swiss watch, but make it ramen shop.",
        "Right on schedule — the till is proud of you.",
        "On time, every time. Someone give this cashier a medal.",
    ];

    if ($diffMinutes > $graceMinutes) {
        $shiftModalTone = 'late';
        $shiftModalTitle = "You're running a bit behind ⏰";
        $shiftModalLine = "Scheduled: " . $scheduled->format('g:i A') . " · Time in: " . $shiftStart->format('g:i A')
            . " · <strong>{$diffMinutes} minute" . ($diffMinutes === 1 ? '' : 's') . " late</strong>";
        $shiftModalJoke = $lateJokes[array_rand($lateJokes)];
    } elseif ($diffMinutes < -$graceMinutes) {
        $shiftModalTone = 'early';
        $earlyBy = abs($diffMinutes);
        $shiftModalTitle = "Look who showed up early 🌅";
        $shiftModalLine = "Scheduled: " . $scheduled->format('g:i A') . " · Time in: " . $shiftStart->format('g:i A')
            . " · <strong>{$earlyBy} minute" . ($earlyBy === 1 ? '' : 's') . " early</strong>";
        $shiftModalJoke = $earlyJokes[array_rand($earlyJokes)];
    } else {
        $shiftModalTone = 'ontime';
        $shiftModalTitle = "Right on time ✅";
        $shiftModalLine = "Scheduled: " . $scheduled->format('g:i A') . " · Time in: " . $shiftStart->format('g:i A');
        $shiftModalJoke = $onTimeJokes[array_rand($onTimeJokes)];
    }

    $showShiftModal = true;
    // Mark shown immediately so a refresh (or the browser re-requesting
    // this page) doesn't re-trigger it for the rest of this login.
    $_SESSION['shift_modal_shown'] = true;
}


$fmt = 'Y-m-d H:i:s';

// Real-time sales rung up by THIS cashier since they clocked in.
// Assumes `sales.cashier_id` references `users.id` — rename below if
// your schema calls it something else (e.g. `user_id`).
$stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(s.total), 0) AS sales, COUNT(s.id) AS trans_count
     FROM sales s
     WHERE s.status = 'completed'
       AND s.cashier_id = :uid
       AND s.created_at BETWEEN :start AND :end"
);
$stmt->execute([
    ':uid'   => $_SESSION['user_id'],
    ':start' => $shiftStart->format($fmt),
    ':end'   => $now->format($fmt),
]);
$shift = $stmt->fetch() ?: ['sales' => 0, 'trans_count' => 0];

$roleLabel = ucfirst($userRole);

$modules = [
    ['icon' => 'fa-cash-register', 'title' => 'Point of Sale & Transactions', 'href' => '/pos/pos.php'],
    ['icon' => 'fa-bowl-food',     'title' => 'Customer Order & Reservation', 'href' => '/orm/orders.php'],
    ['icon' => 'fa-bullhorn',      'title' => 'Admin Messages',               'href' => '/sc/admin-messages.php'],
    ['icon' => 'fa-calendar-check','title' => 'My Attendance',                'href' => '/sc/attendance.php', 'always_open' => true],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - RAM-YUM STORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="/dashboard.css">
    <link rel="stylesheet" href="/idle-timeout.css">
</head>
<body>
<div class="app-shell">

    <style>
        .shift-modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(30,10,10,0.6);
            z-index: 2000;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .shift-modal-overlay.show { display: flex; }
        .shift-modal {
            background: #fff9e6;
            border: 4px solid var(--ram-red-dark);
            border-radius: 22px;
            max-width: 460px;
            width: 100%;
            padding: 30px 28px;
            text-align: center;
            box-shadow: 0 25px 60px rgba(0,0,0,0.35);
        }
        .shift-modal h3 {
            margin: 0 0 14px;
            color: var(--ram-red, #750b1d);
            font-weight: 900;
            font-size: 1.3rem;
        }
        .shift-modal-stats {
            font-size: 0.88rem;
            color: #3a2f1c;
            margin: 0 0 14px;
            line-height: 1.5;
        }
        .shift-modal-joke {
            font-size: 0.95rem;
            font-style: italic;
            color: var(--ram-muted, #80673b);
            margin: 0 0 22px;
        }
        .shift-modal-ack { width: 100%; justify-content: center; }
        .shift-modal-late { border-color: #b3261e; }
        .shift-modal-late h3 { color: #b3261e; }
        .shift-modal-early { border-color: #2e7d4f; }
        .shift-modal-early h3 { color: #2e7d4f; }

        .pos-btn-primary {
            background: var(--ram-red, #750b1d);
            color: #fff;
            border: 2px solid var(--ram-red, #750b1d);
            border-radius: 50px;
            padding: 12px 20px;
            font-weight: 800;
            font-size: 0.85rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: 0.2s ease;
        }
        .pos-btn-primary:hover { background: var(--ram-red-dark, #5c0916); }

        .pre-shift-notice {
            display: flex;
            align-items: center;
            gap: 8px;
            background: rgba(184,121,11,0.14);
            color: #7a5b06;
            border: 1px solid rgba(184,121,11,0.3);
            border-radius: 12px;
            padding: 10px 16px;
            font-size: 0.85rem;
            margin: 0 0 16px;
        }
        .module-chip-locked {
            opacity: 0.55;
            cursor: not-allowed;
            filter: grayscale(0.4);
        }
        .module-chip-locked .module-chip-icon {
            background: rgba(0,0,0,0.08);
        }
        .module-chip-lock-end {
            margin-left: auto;
            font-size: 0.75rem;
        }
    </style>

    <?php if ($showShiftModal): ?>
    <div class="shift-modal-overlay show" id="shiftModalOverlay">
        <div class="shift-modal shift-modal-<?= htmlspecialchars($shiftModalTone) ?>">
            <h3><?= htmlspecialchars($shiftModalTitle) ?></h3>
            <p class="shift-modal-stats"><?= $shiftModalLine ?></p>
            <p class="shift-modal-joke"><?= htmlspecialchars($shiftModalJoke) ?></p>
            <button type="button" class="pos-btn-primary shift-modal-ack" id="shiftModalAck">
                <i class="fa-solid fa-check"></i> Got it, let's start the shift
            </button>
        </div>
    </div>
    <script>
        // Deliberately no backdrop-click, no Escape-key, no close (X)
        // handler here — cashier must read it and press the button.
        document.getElementById('shiftModalAck')?.addEventListener('click', () => {
            document.getElementById('shiftModalOverlay')?.remove();
        });
    </script>
    <?php endif; ?>

    <?php include __DIR__ . '/sidebar-cashier.php'; ?>

    <div class="main-area">
        <header class="topbar">
            <div style="display:flex; align-items:center; gap:14px;">
                <button class="icon-btn menu-toggle" id="menuToggle" aria-label="Toggle menu">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <button class="icon-btn sidebar-collapse-btn" id="sidebarCollapseBtn" aria-label="Collapse sidebar">
                    <i class="fa-solid fa-angles-left"></i>
                </button>
                <div class="topbar-greet">
                    <h1>Welcome back 🍜</h1>
                    <p id="current-date">Here's your shift so far.</p>
                </div>
            </div>
            <div class="topbar-actions">
                <div class="user-chip">
                    <div class="avatar"><?= htmlspecialchars($initials) ?></div>
                    <div class="who">
                        <strong><?= htmlspecialchars($displayName) ?></strong>
                        <span><?= htmlspecialchars($roleLabel) ?></span>
                    </div>
                    <a href="/logout.php" class="logout-link" id="logoutLink" title="Log out"><i class="fa-solid fa-right-from-bracket"></i></a>
                </div>
            </div>
        </header>

        <main class="content">
            <p class="section-label">Your shift</p>
            <div class="kpi-strip">
                <div class="kpi-card stat-card">
                    <div class="kpi-top">
                        <div class="kpi-icon"><i class="fa-solid fa-clock"></i></div>
                    </div>
                    <div class="kpi-value"><?= htmlspecialchars($shiftStart->format('g:i A')) ?></div>
                    <div class="kpi-label">Time in &middot; <?= htmlspecialchars($shiftStart->format('M j')) ?></div>
                </div>
                <div class="kpi-card stat-card">
                    <div class="kpi-top">
                        <div class="kpi-icon"><i class="fa-solid fa-id-badge"></i></div>
                    </div>
                    <div class="kpi-value"><?= htmlspecialchars($roleLabel) ?></div>
                    <div class="kpi-label">Role</div>
                </div>
                <div class="kpi-card stat-card shift-sales-card">
                    <div class="kpi-top">
                        <div class="kpi-icon"><i class="fa-solid fa-sack-dollar"></i></div>
                        <span class="kpi-trend flat" id="shift-sales-live" title="Refreshes automatically"><i class="fa-solid fa-rotate"></i> live</span>
                    </div>
                    <div class="kpi-value" id="shift-sales-value"><?= peso($shift['sales']) ?></div>
                    <div class="kpi-label">Sales this shift &middot; <span id="shift-trans-count"><?= (int)$shift['trans_count'] ?></span> transactions</div>
                </div>
            </div>

            <p class="section-label">Your modules</p>
            <?php if ($shiftNotStartedYet): ?>
            <p class="pre-shift-notice">
                <i class="fa-solid fa-lock"></i>
                Your shift starts at <strong><?= htmlspecialchars((new DateTime($shiftStartAssigned))->format('g:i A')) ?></strong> —
                modules unlock then. Feel free to review your attendance records in the meantime.
            </p>
            <?php endif; ?>
            <div class="module-grid-compact">
                <?php foreach ($modules as $m): ?>
                    <?php $locked = $shiftNotStartedYet && empty($m['always_open']); ?>
                    <?php if ($locked): ?>
                    <span class="module-chip module-chip-locked" title="Unlocks at <?= htmlspecialchars((new DateTime($shiftStartAssigned))->format('g:i A')) ?>">
                        <span class="module-chip-icon"><i class="fa-solid fa-lock"></i></span>
                        <span><?= htmlspecialchars($m['title']) ?></span>
                        <i class="fa-solid fa-lock module-chip-lock-end"></i>
                    </span>
                    <?php else: ?>
                    <a class="module-chip" href="<?= htmlspecialchars($m['href']) ?>">
                        <span class="module-chip-icon"><i class="fa-solid <?= $m['icon'] ?>"></i></span>
                        <span><?= htmlspecialchars($m['title']) ?></span>
                        <?php if (!empty($m['badge'])): ?>
                            <span class="module-chip-badge"><?= (int) $m['badge'] ?></span>
                        <?php endif; ?>
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>

        </main>
    </div>
</div>

<script>
// Poll shift sales every 30s so the number stays "real-time" without a
// full page reload while the cashier is mid-shift.
async function refreshShiftSales() {
    try {
        const res = await fetch('shift-sales.php', { headers: { 'Accept': 'application/json' } });
        if (!res.ok) return;
        const data = await res.json();
        if (!data.ok) return;
        document.getElementById('shift-sales-value').textContent = data.sales_formatted;
        document.getElementById('shift-trans-count').textContent = data.trans_count;
    } catch (err) {
        console.error('Shift sales refresh failed:', err);
    }
}
setInterval(refreshShiftSales, 30000);
</script>
<div class="shift-modal-overlay" id="earlyOutOverlay">
    <div class="shift-modal" id="earlyOutModal">
        <h3>Shift not over yet ⏳</h3>
        <p class="shift-modal-stats" id="earlyOutStats"></p>
        <div id="earlyOutFormWrap">
            <textarea id="earlyOutReason" rows="3" placeholder="Reason for early out..." style="width:100%; margin-bottom:14px; border-radius:10px; border:1px solid #ddd; padding:10px;"></textarea>
            <button type="button" class="pos-btn-primary" id="earlyOutSend" style="width:100%;"><i class="fa-solid fa-paper-plane"></i> Send request to admin</button>
        </div>
        <div id="earlyOutPending" style="display:none;">
            <p class="shift-modal-joke"><i class="fa-solid fa-hourglass-half"></i> Waiting for admin approval...</p>
        </div>
        <div id="earlyOutDenied" style="display:none;">
            <p class="shift-modal-stats" id="earlyOutDeniedNote"></p>
        </div>
        <button type="button" class="pos-btn-primary" id="earlyOutClose" style="width:100%; background:#888; margin-top:10px;">Cancel, go back to work</button>
    </div>
</div>

<script src="/idle-timeout.js"></script>
<script src="/sidebar.js"></script>
<script>
window.SHIFT_END_TS = <?= $shiftEndTs !== null ? $shiftEndTs * 1000 : 'null' ?>;
</script>
<script>
(function() {
    const logoutLink = document.getElementById('logoutLink');
    const overlay = document.getElementById('earlyOutOverlay');
    if (!logoutLink || !overlay) return;

    const statsEl = document.getElementById('earlyOutStats');
    const formWrap = document.getElementById('earlyOutFormWrap');
    const pendingWrap = document.getElementById('earlyOutPending');
    const deniedBox = document.getElementById('earlyOutDenied');
    const deniedNote = document.getElementById('earlyOutDeniedNote');
    const reasonInput = document.getElementById('earlyOutReason');
    const sendBtn = document.getElementById('earlyOutSend');
    const closeBtn = document.getElementById('earlyOutClose');

    let pollTimer = null;
    let activeRequestId = null;

    function openOverlay() {
        overlay.classList.add('show');
        formWrap.style.display = '';
        pendingWrap.style.display = 'none';
        deniedBox.style.display = 'none';
        const end = new Date(window.SHIFT_END_TS);
        statsEl.textContent = 'Your shift ends at ' + end.toLocaleTimeString('en-PH', {hour:'numeric', minute:'2-digit'}) + '. Need admin permission to leave early.';
    }
    function closeOverlay() {
        overlay.classList.remove('show');
        if (pollTimer) clearInterval(pollTimer);
    }

    logoutLink.addEventListener('click', (e) => {
        if (window.SHIFT_END_TS && Date.now() < window.SHIFT_END_TS) {
            e.preventDefault();
            openOverlay();
        }
    });

    closeBtn.addEventListener('click', closeOverlay);

    sendBtn.addEventListener('click', async () => {
        const reason = reasonInput.value.trim();
        if (!reason) { reasonInput.focus(); return; }
        sendBtn.disabled = true;
        try {
            const res = await fetch('/early-out-request.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'reason=' + encodeURIComponent(reason)
            });
            const data = await res.json();
            if (!data.ok) { sendBtn.disabled = false; return; }
            activeRequestId = data.request_id;
            formWrap.style.display = 'none';
            pendingWrap.style.display = '';
            pollTimer = setInterval(checkStatus, 8000);
            checkStatus();
        } catch (err) {
            console.error('Early out request failed:', err);
            sendBtn.disabled = false;
        }
    });

    async function checkStatus() {
        if (!activeRequestId) return;
        try {
            const res = await fetch('/early-out-request.php?id=' + activeRequestId, {
                headers: {'Accept': 'application/json'}
            });
            const data = await res.json();
            if (!data.ok) return;
            if (data.status === 'approved') {
                clearInterval(pollTimer);
                window.location.href = '/logout.php';
            } else if (data.status === 'denied') {
                clearInterval(pollTimer);
                pendingWrap.style.display = 'none';
                deniedBox.style.display = '';
                deniedNote.textContent = 'Admin denied request' + (data.admin_notes ? ': ' + data.admin_notes : '.');
            }
        } catch (err) {
            console.error('Status check failed:', err);
        }
    }
})();
</script>
</body>
</html>