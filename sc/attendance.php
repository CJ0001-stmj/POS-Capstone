<?php
/**
 * My Attendance — cashier-facing shift record. Reuses the same
 * time-in/time-out pairing math as user-access-control.php's
 * ajax=activity endpoint (login_audit has no explicit "time out" column,
 * so time out is approximated as the timestamp of whatever login_audit
 * row comes right after a success row), but scoped to the logged-in
 * user's own email only, and grouped into Daily/Weekly/Monthly/Yearly
 * buckets instead of a flat list — this page is "review my own
 * attendance", not the admin's per-user drill-down modal.
 */
require_once __DIR__ . '/../db.php';

session_start();

// Idle session timeout — kill session after 10 min no activity (same as
// admin-messages.php).
$SESSION_IDLE_LIMIT = 600; // seconds (10 min)
if (!empty($_SESSION['user_id']) && isset($_SESSION['last_activity'])) {
    if (time() - $_SESSION['last_activity'] > $SESSION_IDLE_LIMIT) {
        $_SESSION = [];
        session_destroy();
        header('Location: /index.php?timeout=1');
        exit;
    }
}
$_SESSION['last_activity'] = time();

$userEmail = $_SESSION['user_email'] ?? null;
$userRole  = $_SESSION['user_role'] ?? 'cashier';
$userId    = $_SESSION['user_id'] ?? null;

if (!$userEmail) {
    header('Location: /login.php');
    exit;
}

$pdo = get_db_connection();

// Pull full_name + assigned shift fresh from DB every load — session only
// holds email/role from login time.
$meStmt = $pdo->prepare('SELECT full_name, shift_start, shift_end FROM users WHERE id = :uid');
$meStmt->execute([':uid' => $userId]);
$me = $meStmt->fetch();
$userFullName = $me['full_name'] ?? null;
$displayName  = $userFullName ?: explode('@', $userEmail)[0];
$initials     = strtoupper(substr($displayName, 0, 1));
$shiftStartAssigned = $me['shift_start'] ?? null;
$shiftEndAssigned   = $me['shift_end'] ?? null;

// Required shift length in minutes — same-day shift assumed (an overnight
// shift like 22:00-06:00 would need this tweaked).
$requiredMinutes = null;
if ($shiftStartAssigned && $shiftEndAssigned) {
    $diff = (strtotime($shiftEndAssigned) - strtotime($shiftStartAssigned)) / 60;
    $requiredMinutes = $diff > 0 ? (int)$diff : null;
}

$view = strtolower(trim($_GET['view'] ?? 'weekly'));
if (!in_array($view, ['daily', 'weekly', 'monthly', 'yearly'], true)) {
    $view = 'weekly';
}

// Lookback window per view — no point pairing 5 years of logins for a
// daily breakdown, and a 14-day window would make the yearly tab useless.
$lookbackDays = ['daily' => 31, 'weekly' => 180, 'monthly' => 730, 'yearly' => 1825][$view];
$since = (new DateTime())->modify("-{$lookbackDays} days")->format('Y-m-d 00:00:00');

$stmt = $pdo->prepare(
    "SELECT success, created_at FROM login_audit
     WHERE email = :email AND created_at >= :since
     ORDER BY created_at DESC"
);
$stmt->execute([':email' => $userEmail, ':since' => $since]);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Pair each successful login with the next row chronologically (same
// approximation used in user-access-control.php's activity modal).
$sessions = [];
for ($i = 0; $i < count($logs); $i++) {
    if ((int)$logs[$i]['success'] !== 1) continue;
    $timeIn  = $logs[$i]['created_at'];
    $timeOut = $i > 0 ? $logs[$i - 1]['created_at'] : null;

    $durationMinutes = null;
    $shortfall = false;
    if ($timeOut) {
        $durationMinutes = (int)round((strtotime($timeOut) - strtotime($timeIn)) / 60);
        if ($requiredMinutes !== null && $durationMinutes < $requiredMinutes) {
            $shortfall = true;
        }
    }
    $sessions[] = [
        'time_in'  => $timeIn,
        'time_out' => $timeOut,
        'duration_minutes' => $durationMinutes,
        'shortfall' => $shortfall,
    ];
}

function fmt_duration(?int $minutes): string {
    if ($minutes === null) return '—';
    $h = intdiv($minutes, 60);
    $m = $minutes % 60;
    return "{$h}h {$m}m";
}
function fmt_clock(?string $timestamp, string $view): string {
    if ($timestamp === null) return '—';
    // Daily buckets already show the date in the period column, so just
    // the time is enough there. Wider buckets can span several days, so
    // include the date too.
    return (new DateTime($timestamp))->format($view === 'daily' ? 'g:i A' : 'M j, g:i A');
}

// Bucket key + label per view, derived from each session's time_in.
function bucket_key(string $timeIn, string $view): string {
    $dt = new DateTime($timeIn);
    switch ($view) {
        case 'daily':   return $dt->format('Y-m-d');
        case 'weekly':  return $dt->format('o-\WW'); // ISO year-week
        case 'monthly': return $dt->format('Y-m');
        case 'yearly':  return $dt->format('Y');
    }
    return $dt->format('Y-m-d');
}
function bucket_label(string $key, string $view): string {
    switch ($view) {
        case 'daily':
            return (new DateTime($key))->format('M j, Y (D)');
        case 'weekly':
            [$y, $w] = explode('-W', $key);
            $d = new DateTime();
            $d->setISODate((int)$y, (int)$w);
            $end = (clone $d)->modify('+6 days');
            return $d->format('M j') . ' – ' . $end->format('M j, Y');
        case 'monthly':
            return (new DateTime($key . '-01'))->format('F Y');
        case 'yearly':
            return $key;
    }
    return $key;
}

$buckets = [];
foreach ($sessions as $s) {
    $key = bucket_key($s['time_in'], $view);
    if (!isset($buckets[$key])) {
        $buckets[$key] = [
            'key' => $key, 'sessions' => 0, 'total_minutes' => 0, 'shortfalls' => 0,
            'ongoing' => false, 'time_in' => null, 'time_out' => null,
        ];
    }
    $buckets[$key]['sessions']++;
    if ($s['duration_minutes'] !== null) {
        $buckets[$key]['total_minutes'] += $s['duration_minutes'];
    } else {
        $buckets[$key]['ongoing'] = true;
    }
    if ($s['shortfall']) {
        $buckets[$key]['shortfalls']++;
    }
    // Earliest time in / latest time out across every session in this bucket.
    if ($buckets[$key]['time_in'] === null || strtotime($s['time_in']) < strtotime($buckets[$key]['time_in'])) {
        $buckets[$key]['time_in'] = $s['time_in'];
    }
    if ($s['time_out'] !== null) {
        if ($buckets[$key]['time_out'] === null || strtotime($s['time_out']) > strtotime($buckets[$key]['time_out'])) {
            $buckets[$key]['time_out'] = $s['time_out'];
        }
    }
}
krsort($buckets); // newest bucket first

// Summary strip — over the current lookback window.
$totalSessions  = count($sessions);
$totalShortfall = count(array_filter($sessions, fn($s) => $s['shortfall']));
$totalMinutes   = array_sum(array_column($sessions, 'duration_minutes'));
$onTimeRate = $totalSessions > 0
    ? round((($totalSessions - $totalShortfall) / $totalSessions) * 100)
    : null;

$assignedShiftLabel = 'Not set';
if ($shiftStartAssigned && $shiftEndAssigned) {
    $assignedShiftLabel = (new DateTime($shiftStartAssigned))->format('g:i A')
        . ' – ' . (new DateTime($shiftEndAssigned))->format('g:i A');
}

$VIEW_LABELS = ['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly', 'yearly' => 'Yearly'];

// Set by shift-guard.php's redirect when a cashier hit a locked page
// outside their assigned shift window — shows a one-time modal on landing
// here so it reads as "you got redirected, here's why" instead of a
// silent bounce.
$outOfShiftRedirect = isset($_GET['out_of_shift']) && $_GET['out_of_shift'] === '1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Attendance — RAM-YUM STORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="/../dashboard.css">
    <link rel="stylesheet" href="/sc/attendance.css">
    <link rel="stylesheet" href="/../idle-timeout.css">
    <link rel="stylesheet" href="/ai-chatbot.css">
</head>
<body>
<div class="app-shell">

    <?php if ($outOfShiftRedirect): ?>
    <div class="shift-modal-overlay" id="shiftModalOverlay">
        <div class="shift-modal" role="alertdialog" aria-modal="true" aria-labelledby="shiftModalTitle">
            <div class="shift-modal-icon"><i class="fa-solid fa-clock"></i></div>
            <h2 id="shiftModalTitle">Outside your shift</h2>
            <p>
                Your assigned shift is <strong><?= htmlspecialchars($assignedShiftLabel) ?></strong>.
                POS, Orders, are locked until you're
                back within that window — you can still check your attendance
                record here anytime.
            </p>
            <button type="button" class="pos-btn-primary" id="shiftModalClose">Got it</button>
        </div>
    </div>
    <script>
    (function () {
        var overlay = document.getElementById('shiftModalOverlay');
        var closeBtn = document.getElementById('shiftModalClose');
        function close() {
            overlay.remove();
            // Strip ?out_of_shift=1 from the URL so a refresh/back-nav
            // doesn't keep re-showing the modal.
            var url = new URL(window.location.href);
            url.searchParams.delete('out_of_shift');
            window.history.replaceState({}, '', url);
        }
        closeBtn?.addEventListener('click', close);
        overlay?.addEventListener('click', function (e) {
            if (e.target === overlay) close();
        });
    })();
    </script>
    <?php endif; ?>

    <?php include __DIR__ . '/../sidebar-cashier.php'; ?>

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
                    <h1><i class="fa-solid fa-calendar-check" style="margin-right:8px;"></i>My Attendance</h1>
                    <p>Review your shift record and check for shortfalls against your assigned schedule.</p>
                </div>
            </div>
            <div class="topbar-actions">
                <div class="user-chip">
                    <div class="avatar"><?= htmlspecialchars($initials) ?></div>
                    <div class="who">
                        <strong><?= htmlspecialchars($displayName) ?></strong>
                        <span><?= htmlspecialchars(ucfirst($userRole)) ?></span>
                    </div>
                    <a href="/logout.php" class="logout-link" title="Log out"><i class="fa-solid fa-right-from-bracket"></i></a>
                </div>
            </div>
        </header>

        <main class="content attendance-content">
            <div class="kpi-strip">
                <div class="kpi-card stat-card">
                    <div class="kpi-top"><div class="kpi-icon"><i class="fa-solid fa-clock"></i></div></div>
                    <div class="kpi-value"><?= htmlspecialchars($assignedShiftLabel) ?></div>
                    <div class="kpi-label">Your assigned shift</div>
                </div>
                <div class="kpi-card stat-card">
                    <div class="kpi-top"><div class="kpi-icon"><i class="fa-solid fa-right-to-bracket"></i></div></div>
                    <div class="kpi-value"><?= (int)$totalSessions ?></div>
                    <div class="kpi-label">Sessions in range</div>
                </div>
                <div class="kpi-card stat-card">
                    <div class="kpi-top">
                        <div class="kpi-icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
                        <?php if ($totalShortfall > 0): ?><span class="kpi-trend down">Watch</span><?php endif; ?>
                    </div>
                    <div class="kpi-value"><?= (int)$totalShortfall ?></div>
                    <div class="kpi-label">Shortfalls in range</div>
                </div>
                <div class="kpi-card stat-card">
                    <div class="kpi-top"><div class="kpi-icon"><i class="fa-solid fa-chart-line"></i></div></div>
                    <div class="kpi-value"><?= $onTimeRate === null ? '—' : $onTimeRate . '%' ?></div>
                    <div class="kpi-label">Met assigned shift</div>
                </div>
            </div>

            <section class="panel">
                <div class="panel-head">
                    <h3><i class="fa-solid fa-table-list"></i> Shift Record</h3>
                    <div class="an-tabs" id="attendanceViewTabs">
                        <?php foreach ($VIEW_LABELS as $v => $label): ?>
                            <a class="an-tab <?= $view === $v ? 'active' : '' ?>" href="?view=<?= $v ?>"><?= $label ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <?php if (empty($buckets)): ?>
                    <p class="empty-note">No login activity recorded in this range yet.</p>
                <?php else: ?>
                <div class="table-scroll">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th><?= htmlspecialchars($VIEW_LABELS[$view]) ?> period</th>
                                <th>Sessions</th>
                                <th>Time In</th>
                                <th>Time Out</th>
                                <th>Time worked</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($buckets as $b): ?>
                            <?php
                                $statusLabel = 'Present';
                                $statusClass = 'status-fulfilled';
                                if ($b['shortfalls'] > 0) {
                                    $statusLabel = $b['shortfalls'] . ' short';
                                    $statusClass = 'status-cancelled';
                                } elseif ($b['ongoing']) {
                                    $statusLabel = 'Ongoing';
                                    $statusClass = 'status-preparing';
                                }
                            ?>
                            <tr>
                                <td><?= htmlspecialchars(bucket_label($b['key'], $view)) ?></td>
                                <td><?= (int)$b['sessions'] ?></td>
                                <td><?= htmlspecialchars(fmt_clock($b['time_in'], $view)) ?></td>
                                <td><?= $b['time_out'] === null ? '<em>Ongoing</em>' : htmlspecialchars(fmt_clock($b['time_out'], $view)) ?></td>
                                <td><?= htmlspecialchars(fmt_duration($b['total_minutes'])) ?><?= $b['ongoing'] ? ' <em>(+ ongoing)</em>' : '' ?></td>
                                <td><span class="status-badge <?= $statusClass ?>"><?= htmlspecialchars($statusLabel) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </section>
        </main>
    </div>
</div>

<script src="/../sidebar.js"></script>
<script src="/../idle-timeout.js"></script>
<?php include __DIR__ . '/../ai-chatbot-widget.php'; ?>
</body>
</html>