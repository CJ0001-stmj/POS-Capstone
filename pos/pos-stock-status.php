<?php
/**
 * Live stock levels for the POS grid — polled by pos.js every few
 * seconds so a card flips from "Out of stock" back to "N in stock"
 * the moment a restock request gets marked Delivered in
 * restock-review.php, without the cashier needing to reload the page.
 */
session_start();
header('Content-Type: application/json');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Not logged in.']);
    exit;
}
require_once __DIR__ . '/../db.php';
$db = get_db_connection();

$stmt = $db->query('SELECT id, stock_qty, low_stock_threshold FROM products WHERE is_active = 1');
echo json_encode(['ok' => true, 'products' => $stmt->fetchAll(PDO::FETCH_ASSOC)], JSON_NUMERIC_CHECK);
