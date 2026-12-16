<?php
// Fetch/AJAX endpoint: returns structured JSON for the live search on products.php
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/catalog.php';
session_write_close();                 // endpoint never uses the session; release the lock so fast typing isn't queued
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode(['error' => 'Method not allowed']); exit;
}
try {
    $input = array_filter($_GET, 'is_string');          // ignore ?q[]=x style input
    echo json_encode(search_products($conn, $input), JSON_UNESCAPED_UNICODE);
} catch (Throwable $ex) {
    error_log($ex->getMessage());                       // log it, never show it
    http_response_code(500);
    echo json_encode(['error' => 'Server error']);
}
