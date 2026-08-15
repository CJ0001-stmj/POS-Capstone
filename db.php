<?php
// Database connection settings. Adjust to match your local/production MySQL.
// In a real deployment, load these from environment variables instead of
// hardcoding credentials in a file that sits in your web root.

// --------------------------------------------------------------
// PSR-4‑like autoloader for the Psr\Log namespace (stub).
// This project does not use Composer, but PHPMailer references
// Psr\Log\LoggerInterface.  The stub avoids "undefined type" errors.
// --------------------------------------------------------------
spl_autoload_register(function (string $class): void {
    $prefix   = 'Psr\\Log\\';
    $baseDir  = __DIR__ . DIRECTORY_SEPARATOR . 'Psr' . DIRECTORY_SEPARATOR . 'Log' . DIRECTORY_SEPARATOR;
    $len      = strlen($prefix);

    if (strncmp($prefix, $class, $len) !== 0) {
        return; // not our namespace
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'mms');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Store timezone — set once here so every page that does
// require_once __DIR__ . '/db.php' (or '/../db.php') inherits it.
// Covers PHP's own clock (date(), DateTime, date_default_timezone_get())
// AND each DB connection's session timezone, so NOW()/CURDATE() in
// mysqli/PDO queries line up with what PHP displays as "now".
date_default_timezone_set('Asia/Manila');
define('DB_TIMEZONE_OFFSET', '+08:00');

function get_db_connection(): PDO {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        $pdo->exec("SET time_zone = '" . DB_TIMEZONE_OFFSET . "'");
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'message' => 'Database connection failed.']);
        exit;
    }
}

// mysqli connection, for pages using $conn->query(...) style (audit-overview.php,
// user-access-control.php, etc). Kept alongside get_db_connection() so PDO-based
// pages (shift-sales.php) keep working too.
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    http_response_code(500);
    die('Database connection failed.');
}
$conn->set_charset(DB_CHARSET);
$conn->query("SET time_zone = '" . DB_TIMEZONE_OFFSET . "'");