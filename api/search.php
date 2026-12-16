<?php
// Fetch/AJAX endpoint: returns structured JSON for the live search on products.php
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/catalog.php';
$_GET = array_filter($_GET, 'is_string');   // ignore ?q[]=x style input
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']); exit;
}
try {
    echo json_encode(search_products($conn, $_GET), JSON_UNESCAPED_UNICODE);
} catch (Throwable $ex) {
    error_log($ex->getMessage());                 // log it, never show it
    http_response_code(500);
    echo json_encode(['error' => 'Server error']);
}
