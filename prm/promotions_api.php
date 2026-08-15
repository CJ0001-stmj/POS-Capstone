<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/promotion_engine.php';

function api_respond(int $status, array $body): void {
    http_response_code($status);
    echo json_encode($body);
    exit;
}

if (empty($_SESSION['user_id']) || empty($_SESSION['user_email'])) {
    api_respond(401, ['ok' => false, 'message' => 'Please log in again.']);
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$pdo = get_db_connection();

if ($action === 'ai_scan') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        api_respond(405, ['ok' => false, 'message' => 'Method not allowed.']);
    }

    $cooldownSeconds = 300;
    $rawInput = json_decode(file_get_contents('php://input'), true) ?? [];
    $force = filter_var($rawInput['force'] ?? false, FILTER_VALIDATE_BOOLEAN);
    $lastRun = $_SESSION['ai_scan_last_run'] ?? 0;
    $elapsed = time() - $lastRun;
    if (!$force && $lastRun && $elapsed < $cooldownSeconds) {
        api_respond(429, [
            'ok' => false,
            'cooldown' => true,
            'retry_after' => $cooldownSeconds - $elapsed,
            'message' => 'AI scan was just run. Please wait ' . ($cooldownSeconds - $elapsed) . ' more second(s), or force a re-scan.',
        ]);
    }

    require_once __DIR__ . '/promotion_ai_engine.php';
    try {
        $summary = apply_ai_seasonal_promotions($pdo);
        $_SESSION['ai_scan_last_run'] = time();
        api_respond(200, ['ok' => true, 'summary' => $summary]);
    } catch (RuntimeException $e) {
        api_respond(502, ['ok' => false, 'message' => $e->getMessage()]);
    }
}

if ($action === 'preview') {
    $preview = preview_auto_promotions($pdo);
    // Trim raw product rows out of the JSON payload - the page already
    // has counts server-side; this endpoint is only for a lightweight refresh.
    foreach ($preview as &$info) {
        $info['products'] = array_map(fn($p) => ['id' => (int)$p['id'], 'name' => $p['name']], $info['products']);
    }
    api_respond(200, ['ok' => true, 'preview' => $preview]);
}

api_respond(400, ['ok' => false, 'message' => 'Unknown action.']);