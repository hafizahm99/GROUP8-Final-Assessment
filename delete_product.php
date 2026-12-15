<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth_check.php';
require_once __DIR__ . '/config/audit_log.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed.'); }
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) { http_response_code(400); exit('Invalid request token. Refresh the page and try again.'); }
$productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
if (!$productId || $productId < 1) { http_response_code(400); exit('Invalid product ID.'); }
$get = $conn->prepare('SELECT product_id, product_name, is_active FROM products WHERE product_id = ?');
$get->bind_param('i', $productId); $get->execute(); $product = $get->get_result()->fetch_assoc(); $get->close();
if (!$product) { http_response_code(404); exit('Product not found.'); }
if ((int)$product['is_active'] === 0) { header('Location: manage_products.php?message='.urlencode('Product is already inactive.')); exit; }
$update = $conn->prepare('UPDATE products SET is_active = 0 WHERE product_id = ?');
$update->bind_param('i', $productId);
if ($update->execute()) {
    $oldValue = json_encode(['product_name'=>$product['product_name'],'is_active'=>1], JSON_UNESCAPED_UNICODE);
    $newValue = json_encode(['product_name'=>$product['product_name'],'is_active'=>0], JSON_UNESCAPED_UNICODE);
    record_audit_log($conn, 'DEACTIVATE', 'product', (int)$productId, $oldValue, $newValue);
    $update->close(); header('Location: manage_products.php?message='.urlencode('Product deactivated successfully.')); exit;
}
$update->close(); http_response_code(500); exit('Unable to deactivate product.');
