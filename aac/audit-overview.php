<?php
/**
 * Audit & Access > Overview
 * High-level pulse of the whole system: today's sales, logins, failed
 * attempts, locked accounts, open staff concerns, and a merged recent
 * activity feed pulled from login_audit + sales + staff_concerns.
 */
require_once __DIR__ . '/../db.php';

session_start();

// Idle session timeout — kill session after 10 min no activity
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

if (!$userEmail) {
    header('Location: login.php');
    exit;
}
if (!in_array($userRole, ['admin', 'manager'], true)) {
    http_response_code(403);
    die('You do not have permission to view this page.');
}

// Pull full_name fresh from the DB (not session) so the user-chip
// picks up name/role edits made via Edit Account without needing to
// log out and back in — session only stores email/role at login time.
$userFullName = null;
if (!empty($_SESSION['user_id'])) {
    $stmt = $conn->prepare("SELECT full_name, role FROM users WHERE id = ?");
    $stmt->bind_param('i', $_SESSION['user_id']);
    $stmt->execute();
    if ($row = $stmt->get_result()->fetch_assoc()) {
        $userFullName = $row['full_name'] ?: null;
        $userRole     = $row['role'];
    }
}
$displayName = $userFullName ?: explode('@', $userEmail)[0];
$initials    = strtoupper(substr($displayName, 0, 1));

$salesToday    = $conn->query("SELECT COUNT(*) c, COALESCE(SUM(total),0) t FROM sales WHERE status='completed' AND DATE(created_at) = CURDATE()")->fetch_assoc();
$loginsToday   = $conn->query("SELECT COUNT(*) c FROM login_audit WHERE success = 1 AND DATE(created_at) = CURDATE()")->fetch_assoc()['c'];
$failedToday   = $conn->query("SELECT COUNT(*) c FROM login_audit WHERE success = 0 AND DATE(created_at) = CURDATE()")->fetch_assoc()['c'];
$lockedNow     = $conn->query("SELECT COUNT(*) c FROM users WHERE locked_until IS NOT NULL AND locked_until > NOW()")->fetch_assoc()['c'];
$openConcerns  = $conn->query("SELECT COUNT(*) c FROM staff_concerns WHERE status = 'open'")->fetch_assoc()['c'];

// Distinct users seen across the three feed sources, for the filter
// dropdown - union so it covers cashiers who never filed a concern etc.
$feedUsers = [];
$userRes = $conn->query(
    "SELECT email FROM (
        SELECT email FROM login_audit WHERE email IS NOT NULL AND email <> ''
        UNION
        SELECT cashier_email AS email FROM sales WHERE cashier_email IS NOT NULL AND cashier_email <> ''
        UNION
        SELECT submitted_by_email AS email FROM staff_concerns WHERE submitted_by_email IS NOT NULL AND submitted_by_email <> ''
        UNION
        SELECT processed_by_email AS email FROM pending_orders WHERE processed_by_email IS NOT NULL AND processed_by_email <> ''
        UNION
        SELECT resolved_by_email AS email FROM reservations WHERE resolved_by_email IS NOT NULL AND resolved_by_email <> ''
        UNION
        SELECT u1.email AS email FROM purchase_requests pr1 JOIN users u1 ON u1.id = pr1.requested_by_id WHERE u1.email IS NOT NULL AND u1.email <> ''
        UNION
        SELECT u2.email AS email FROM purchase_requests pr2 JOIN users u2 ON u2.id = pr2.last_actioned_by_id WHERE u2.email IS NOT NULL AND u2.email <> ''
     ) AS u ORDER BY email ASC"
);
foreach ($userRes as $r) {
    $feedUsers[] = $r['email'];
}

// Selected filter - empty/"all" means unfiltered.
$selectedUser = $_GET['user'] ?? '';
$selectedUser = in_array($selectedUser, $feedUsers, true) ? $selectedUser : '';

// Merge the last 20 events per source into one feed, filtered to the
// selected user when one is chosen. Pull a slightly wider window (40)
// when filtering since a chatty "all users" query would otherwise crowd
// one person's rows out of a plain LIMIT 20.
$feedLimit = $selectedUser ? 40 : 20;

if ($selectedUser) {
    $stmt = $conn->prepare("SELECT email, ip_address, success, reason, created_at FROM login_audit WHERE email = ? ORDER BY created_at DESC LIMIT ?");
    $stmt->bind_param('si', $selectedUser, $feedLimit);
    $stmt->execute();
    $loginRows = $stmt->get_result();
} else {
    $loginRows = $conn->query("SELECT email, ip_address, success, reason, created_at FROM login_audit ORDER BY created_at DESC LIMIT {$feedLimit}");
}

$feed = [];
foreach ($loginRows as $r) {
    $ipSuffix = $r['ip_address'] ? " — {$r['ip_address']}" : '';
    $feed[] = [
        'type' => $r['success'] ? 'login_success' : 'login_failed',
        'label' => ($r['success'] ? "Logged in: {$r['email']}" : "Failed login ({$r['reason']}): {$r['email']}") . $ipSuffix,
        'time' => $r['created_at'],
        'email' => $r['email'],
    ];
}

if ($selectedUser) {
    $stmt = $conn->prepare("SELECT receipt_no, cashier_email, total, created_at FROM sales WHERE status='completed' AND cashier_email = ? ORDER BY created_at DESC LIMIT ?");
    $stmt->bind_param('si', $selectedUser, $feedLimit);
    $stmt->execute();
    $saleRows = $stmt->get_result();
} else {
    $saleRows = $conn->query("SELECT receipt_no, cashier_email, total, created_at FROM sales WHERE status='completed' ORDER BY created_at DESC LIMIT {$feedLimit}");
}
foreach ($saleRows as $r) {
    $feed[] = [
        'type' => 'sale',
        'label' => "Sale {$r['receipt_no']} — ₱" . number_format($r['total'], 2) . " by " . ($r['cashier_email'] ?: 'unknown'),
        'time' => $r['created_at'],
        'email' => $r['cashier_email'] ?: '',
    ];
}

// Orders & Reservations queue actions (orders.php Process/Cancel buttons
// -> orders-process.php). pending_orders already stamps processed_by_email
// on both branches; reservations needed resolved_by_email added (see
// reservations_add_resolved_by.sql) since it only tracked staff_email
// (who created it), never who fulfilled/cancelled it.
if ($selectedUser) {
    $stmt = $conn->prepare("SELECT id, status, total, processed_by_email, processed_at FROM pending_orders WHERE status IN ('completed','cancelled') AND processed_by_email = ? ORDER BY processed_at DESC LIMIT ?");
    $stmt->bind_param('si', $selectedUser, $feedLimit);
    $stmt->execute();
    $orderActionRows = $stmt->get_result();
} else {
    $orderActionRows = $conn->query("SELECT id, status, total, processed_by_email, processed_at FROM pending_orders WHERE status IN ('completed','cancelled') ORDER BY processed_at DESC LIMIT {$feedLimit}");
}
foreach ($orderActionRows as $r) {
    $verb = $r['status'] === 'completed' ? 'processed' : 'cancelled';
    $feed[] = [
        'type' => $r['status'] === 'completed' ? 'order_completed' : 'order_cancelled',
        'label' => "Order #{$r['id']} {$verb} — ₱" . number_format($r['total'], 2) . " by " . ($r['processed_by_email'] ?: 'unknown'),
        'time' => $r['processed_at'],
        'email' => $r['processed_by_email'] ?: '',
    ];
}

if ($selectedUser) {
    $stmt = $conn->prepare("SELECT id, reservation_no, status, total, resolved_by_email, COALESCE(fulfilled_at, cancelled_at) AS resolved_at FROM reservations WHERE status IN ('fulfilled','cancelled') AND resolved_by_email = ? ORDER BY resolved_at DESC LIMIT ?");
    $stmt->bind_param('si', $selectedUser, $feedLimit);
    $stmt->execute();
    $reservationActionRows = $stmt->get_result();
} else {
    $reservationActionRows = $conn->query("SELECT id, reservation_no, status, total, resolved_by_email, COALESCE(fulfilled_at, cancelled_at) AS resolved_at FROM reservations WHERE status IN ('fulfilled','cancelled') ORDER BY resolved_at DESC LIMIT {$feedLimit}");
}
foreach ($reservationActionRows as $r) {
    $verb = $r['status'] === 'fulfilled' ? 'fulfilled' : 'cancelled';
    $feed[] = [
        'type' => $r['status'] === 'fulfilled' ? 'reservation_fulfilled' : 'reservation_cancelled',
        'label' => "Reservation {$r['reservation_no']} {$verb} — ₱" . number_format($r['total'], 2) . " by " . ($r['resolved_by_email'] ?: 'unknown'),
        'time' => $r['resolved_at'],
        'email' => $r['resolved_by_email'] ?: '',
    ];
}

// Restock (Purchase Requests) activity — filed by requesters on
// restock.php, resolved by reviewers on restock-review.php. Each row is
// updated in place (no per-transition history table), so this reflects
// the most recent action taken on a request, same convention as the
// order/reservation feed above.
if ($selectedUser) {
    $stmt = $conn->prepare(
        "SELECT pr.id, pr.quantity_requested, pr.created_at, p.name AS product_name, u.email AS requester_email
         FROM purchase_requests pr LEFT JOIN products p ON p.id = pr.product_id
         JOIN users u ON u.id = pr.requested_by_id
         WHERE u.email = ? ORDER BY pr.created_at DESC LIMIT ?"
    );
    $stmt->bind_param('si', $selectedUser, $feedLimit);
    $stmt->execute();
    $restockCreatedRows = $stmt->get_result();
} else {
    $restockCreatedRows = $conn->query(
        "SELECT pr.id, pr.quantity_requested, pr.created_at, p.name AS product_name, u.email AS requester_email
         FROM purchase_requests pr LEFT JOIN products p ON p.id = pr.product_id
         JOIN users u ON u.id = pr.requested_by_id
         ORDER BY pr.created_at DESC LIMIT {$feedLimit}"
    );
}
foreach ($restockCreatedRows as $r) {
    $feed[] = [
        'type' => 'restock_requested',
        'label' => "Restock request filed: " . ($r['product_name'] ?: 'Unknown product') . " x{$r['quantity_requested']} by {$r['requester_email']}",
        'time' => $r['created_at'],
        'email' => $r['requester_email'],
    ];
}

if ($selectedUser) {
    $stmt = $conn->prepare(
        "SELECT pr.id, pr.stage, pr.quantity_received, pr.decline_reason, p.name AS product_name, u.email AS actor_email,
                COALESCE(pr.delivered_at, pr.sent_at, pr.reviewed_at) AS action_time
         FROM purchase_requests pr LEFT JOIN products p ON p.id = pr.product_id
         JOIN users u ON u.id = pr.last_actioned_by_id
         WHERE pr.stage IN ('reviewed','sent_to_supplier','delivered','declined') AND u.email = ?
         ORDER BY action_time DESC LIMIT ?"
    );
    $stmt->bind_param('si', $selectedUser, $feedLimit);
    $stmt->execute();
    $restockActionRows = $stmt->get_result();
} else {
    $restockActionRows = $conn->query(
        "SELECT pr.id, pr.stage, pr.quantity_received, pr.decline_reason, p.name AS product_name, u.email AS actor_email,
                COALESCE(pr.delivered_at, pr.sent_at, pr.reviewed_at) AS action_time
         FROM purchase_requests pr LEFT JOIN products p ON p.id = pr.product_id
         JOIN users u ON u.id = pr.last_actioned_by_id
         WHERE pr.stage IN ('reviewed','sent_to_supplier','delivered','declined')
         ORDER BY action_time DESC LIMIT {$feedLimit}"
    );
}
$restockStageVerb = [
    'reviewed'         => 'reviewed',
    'sent_to_supplier' => 'sent to supplier',
    'delivered'        => 'delivered',
    'declined'         => 'declined',
];
foreach ($restockActionRows as $r) {
    $name = $r['product_name'] ?: 'Unknown product';
    $verb = $restockStageVerb[$r['stage']] ?? $r['stage'];
    $extra = $r['stage'] === 'delivered' ? " (+{$r['quantity_received']})" : ($r['stage'] === 'declined' && $r['decline_reason'] ? " — {$r['decline_reason']}" : '');
    $feed[] = [
        'type' => 'restock_' . $r['stage'],
        'label' => "Restock #{$r['id']} ({$name}) {$verb}{$extra} by {$r['actor_email']}",
        'time' => $r['action_time'],
        'email' => $r['actor_email'],
    ];
}

if ($selectedUser) {
    $stmt = $conn->prepare("SELECT subject, submitted_by_email, created_at FROM staff_concerns WHERE submitted_by_email = ? ORDER BY created_at DESC LIMIT ?");
    $stmt->bind_param('si', $selectedUser, $feedLimit);
    $stmt->execute();
    $concernRows = $stmt->get_result();
} else {
    $concernRows = $conn->query("SELECT subject, submitted_by_email, created_at FROM staff_concerns ORDER BY created_at DESC LIMIT {$feedLimit}");
}
foreach ($concernRows as $r) {
    $feed[] = [
        'type' => 'concern',
        'label' => "New concern: \"{$r['subject']}\" from {$r['submitted_by_email']}",
        'time' => $r['created_at'],
        'email' => $r['submitted_by_email'] ?: '',
    ];
}

usort($feed, fn($a, $b) => strtotime($b['time']) <=> strtotime($a['time']));
$feed = array_slice($feed, 0, 25);

// Group the same 25 merged events by user — each card is one user,
// the modal behind it just lists their slice of this same feed.
$userCards = [];
foreach ($feed as $f) {
    $email = $f['email'] ?: 'unknown';
    if (!isset($userCards[$email])) {
        $userCards[$email] = ['email' => $email, 'events' => [], 'counts' => [], 'last_time' => $f['time']];
    }
    $userCards[$email]['events'][] = ['type' => $f['type'], 'label' => $f['label'], 'time' => $f['time']];
    $userCards[$email]['counts'][$f['type']] = ($userCards[$email]['counts'][$f['type']] ?? 0) + 1;
    if (strtotime($f['time']) > strtotime($userCards[$email]['last_time'])) {
        $userCards[$email]['last_time'] = $f['time'];
    }
}
uasort($userCards, fn($a, $b) => strtotime($b['last_time']) <=> strtotime($a['last_time']));

// Map email -> current full_name so cards/modal show the up-to-date name
// from User Access Control instead of guessing from the email prefix.
$emailNameMap = [];
$cardEmails = array_filter(array_keys($userCards), fn($e) => $e !== 'unknown');
if (!empty($cardEmails)) {
    $placeholders = implode(',', array_fill(0, count($cardEmails), '?'));
    $types = str_repeat('s', count($cardEmails));
    $nameStmt = $conn->prepare("SELECT email, full_name FROM users WHERE email IN ($placeholders)");
    $nameStmt->bind_param($types, ...$cardEmails);
    $nameStmt->execute();
    $nameRes = $nameStmt->get_result();
    foreach ($nameRes as $r) {
        if (!empty($r['full_name'])) {
            $emailNameMap[$r['email']] = $r['full_name'];
        }
    }
}
foreach ($userCards as $email => &$card) {
    $card['name'] = $emailNameMap[$email] ?? null;
}
unset($card);

$iconFor = [
    'login_success'          => 'fa-right-to-bracket',
    'login_failed'           => 'fa-triangle-exclamation',
    'sale'                   => 'fa-cash-register',
    'concern'                => 'fa-inbox',
    'order_completed'        => 'fa-list-check',
    'order_cancelled'        => 'fa-ban',
    'reservation_fulfilled'  => 'fa-clock',
    'reservation_cancelled'  => 'fa-ban',
    'restock_requested'      => 'fa-dolly',
    'restock_reviewed'       => 'fa-magnifying-glass',
    'restock_sent_to_supplier' => 'fa-truck',
    'restock_delivered'      => 'fa-box-open',
    'restock_declined'       => 'fa-ban',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Audit Overview — RAM-YUM</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="../dashboard.css">
<link rel="stylesheet" href="audit-access.css">
<link rel="stylesheet" href="/../idle-timeout.css">
<link rel="stylesheet" href="/ai-chatbot.css">
</head>
<body>
<?php include __DIR__ . '/../sidebar.php'; ?>

<main class="main-content">
    <header class="topbar">
        <div style="display:flex; align-items:center; gap:14px;">
            <button class="icon-btn menu-toggle" id="menuToggle" aria-label="Toggle menu">
                <i class="fa-solid fa-bars"></i>
            </button>
                <button class="icon-btn sidebar-collapse-btn" id="sidebarCollapseBtn" aria-label="Collapse sidebar">
                    <i class="fa-solid fa-angles-left"></i>
                </button>
            <div class="topbar-greet">
                <h1>Audit & Access</h1>
                <p>A single view of today's activity across the whole system.</p>
            </div>
        </div>
        <div class="topbar-actions">
            <?php include __DIR__ . '/../notif-bell.php'; ?>
            <div class="user-chip">
                <div class="avatar"><?= htmlspecialchars($initials) ?></div>
                <div class="who">
                    <strong><?= htmlspecialchars($displayName) ?></strong>
                    <span><?= htmlspecialchars(ucfirst($userRole)) ?></span>
                </div>
                <a href="/../logout.php" class="logout-link" title="Log out"><i class="fa-solid fa-right-from-bracket"></i></a>
            </div>
        </div>
    </header>

    <div class="page-header">
        <h1><i class="fa-solid fa-chart-pie"></i> Audit & Access Overview</h1>
        <p class="subtitle">A single view of today's activity across the whole system.</p>
    </div>

    <div class="kpi-strip">
        <div class="kpi-card">
            <div class="kpi-top">
                <div class="kpi-icon"><i class="fa-solid fa-cash-register"></i></div>
            </div>
            <div class="kpi-value"><?= (int)$salesToday['c'] ?></div>
            <div class="kpi-label">Sales Today &middot; ₱<?= number_format((float)$salesToday['t'], 2) ?></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-top">
                <div class="kpi-icon"><i class="fa-solid fa-right-to-bracket"></i></div>
            </div>
            <div class="kpi-value"><?= (int)$loginsToday ?></div>
            <div class="kpi-label">Logins Today</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-top">
                <div class="kpi-icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
                <?php if ($failedToday > 0): ?><span class="kpi-trend down">Watch</span><?php endif; ?>
            </div>
            <div class="kpi-value"><?= (int)$failedToday ?></div>
            <div class="kpi-label">Failed Logins Today</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-top">
                <div class="kpi-icon"><i class="fa-solid fa-lock"></i></div>
                <?php if ($lockedNow > 0): ?><span class="kpi-trend down">Locked</span><?php endif; ?>
            </div>
            <div class="kpi-value"><?= (int)$lockedNow ?></div>
            <div class="kpi-label">Accounts Locked Now</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-top">
                <div class="kpi-icon"><i class="fa-solid fa-inbox"></i></div>
                <?php if ($openConcerns > 0): ?><span class="kpi-trend down">Open</span><?php endif; ?>
            </div>
            <div class="kpi-value"><?= (int)$openConcerns ?></div>
            <div class="kpi-label">Open Staff Concerns</div>
        </div>
    </div>


    <section class="panel ai-threat-panel" id="aiThreatCard">
        <div class="panel-head">
            <h3><i class="fa-solid fa-shield-halved"></i> AI threat read <span class="ai-badge">Gemini 3.5 Flash</span></h3>
            <div class="panel-actions">
                <span class="ai-updated" id="aiThreatUpdated"></span>
                <button type="button" class="action-btn" id="aiThreatRefresh" title="Refresh threat read"><i class="fa-solid fa-rotate"></i> Refresh</button>
            </div>
        </div>
        <div class="ai-threat-body" id="aiThreatBody">
            <p class="empty-note">Scanning login activity…</p>
        </div>
    </section>

    <section class="activity-feed">
        <div class="activity-feed-head">
            <h2>Recent Activity</h2>
            <form method="get" class="user-filter-form" id="userFilterForm">
                <label for="userFilterSelect" class="user-filter-label">
                    <i class="fa-solid fa-user"></i> Filter by user
                </label>
                <select name="user" id="userFilterSelect" class="pos-select" onchange="document.getElementById('userFilterForm').submit()">
                    <option value="">All users</option>
                    <?php foreach ($feedUsers as $email): ?>
                        <option value="<?= htmlspecialchars($email) ?>" <?= $selectedUser === $email ? 'selected' : '' ?>>
                            <?= htmlspecialchars($email) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if ($selectedUser): ?>
                    <a href="audit-overview.php" class="user-filter-clear"><i class="fa-solid fa-xmark"></i> Clear</a>
                <?php endif; ?>
            </form>
        </div>
        <div class="activity-user-grid" id="activityUserGrid">
        <?php foreach ($userCards as $email => $u): ?>
            <div class="activity-user-card" onclick="openUserActivityModal('<?= htmlspecialchars(addslashes($email), ENT_QUOTES) ?>')">
                <div class="activity-user-card-head">
                    <div class="avatar"><?= htmlspecialchars(strtoupper(substr($u['name'] ?? $email, 0, 1))) ?></div>
                    <div class="who">
                        <strong><?= $email === 'unknown' ? 'Unknown user' : htmlspecialchars($u['name'] ?? explode('@', $email)[0]) ?></strong>
                        <span><?= count($u['events']) ?> <?= count($u['events']) === 1 ? 'activity' : 'activities' ?></span>
                    </div>
                </div>
                <div class="activity-user-badges">
                    <?php foreach ($u['counts'] as $type => $c): ?>
                        <span class="badge-mini"><i class="fa-solid <?= $iconFor[$type] ?>"></i> <?= $c ?></span>
                    <?php endforeach; ?>
                </div>
                <time class="activity-user-last"><?= htmlspecialchars($u['last_time']) ?></time>
            </div>
        <?php endforeach; ?>
        <?php if (empty($userCards)): ?>
            <p class="empty-row"><?= $selectedUser ? 'No activity recorded for this user yet.' : 'No activity recorded yet.' ?></p>
        <?php endif; ?>
        </div>
    </section>

    <div class="modal-overlay" id="userActivityModal">
        <div class="modal modal-wide">
            <div class="modal-header">
                <h2 id="userActivityModalTitle">Activity</h2>
                <button type="button" class="modal-close" onclick="closeModal('userActivityModal')">&times;</button>
            </div>
            <div class="activity-body" id="userActivityModalBody"></div>
        </div>
    </div>

    <script>window.RAMYUM_USER_ACTIVITY = <?= json_encode($userCards, JSON_UNESCAPED_UNICODE) ?>;</script>
</main>
<script src="/../sidebar.js"></script>
<script src="/../notif-bell.js"></script>
<script src="/../idle-timeout.js"></script>
<script src="audit-insights.js"></script>
<?php include __DIR__ . '/../ai-chatbot-widget.php'; ?>
</body>
</html>