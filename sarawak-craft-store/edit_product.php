<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth_check.php';
require_once __DIR__ . '/config/validation.php';
require_once __DIR__ . '/config/audit_log.php';
require_role('admin');

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$productId || $productId < 1) { http_response_code(400); exit('Invalid product ID.'); }
$get = $conn->prepare('SELECT product_id, category_id, product_name, description, price, stock, image_path, is_active FROM products WHERE product_id = ?');
$get->bind_param('i', $productId); $get->execute(); $product = $get->get_result()->fetch_assoc(); $get->close();
if (!$product) { http_response_code(404); exit('Product not found.'); }
if ((int)$product['is_active'] !== 1) { http_response_code(403); exit('Inactive products cannot be edited.'); }
$categories = $conn->query('SELECT category_id, category_name FROM categories ORDER BY category_name');
$errors = []; $values = $product;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) { http_response_code(400); exit('Invalid request token. Refresh the page and try again.'); }
    foreach (['category_id','product_name','description','price','stock','image_path'] as $key) $values[$key] = trim((string)($_POST[$key] ?? ''));
    if (filter_var($values['category_id'], FILTER_VALIDATE_INT) === false) $errors[] = 'Please select a valid category.';
    else { $categoryIdCheck=(int)$values['category_id']; $check=$conn->prepare('SELECT category_id FROM categories WHERE category_id=?'); $check->bind_param('i',$categoryIdCheck); $check->execute(); if(!$check->get_result()->fetch_assoc()) $errors[]='The selected category does not exist.'; $check->close(); }
    foreach ([validate_product_name($values['product_name']), validate_product_description($values['description']), validate_product_price($values['price']), validate_product_stock($values['stock'])] as $v) if ($v !== true) $errors[] = $v;
    if ($values['image_path']==='' || strlen($values['image_path'])>255) $errors[]='Image path is required and must not exceed 255 characters.';
    if (!$errors) {
        $categoryId=(int)$values['category_id']; $price=(float)$values['price']; $stock=(int)$values['stock'];
        $stmt=$conn->prepare('UPDATE products SET category_id=?, product_name=?, description=?, price=?, stock=?, image_path=? WHERE product_id=?');
        if (!$stmt) die('Unable to prepare product update.');
        $stmt->bind_param('issdisi',$categoryId,$values['product_name'],$values['description'],$price,$stock,$values['image_path'],$productId);
        if ($stmt->execute()) {
            $oldValue=json_encode(['category_id'=>$product['category_id'],'product_name'=>$product['product_name'],'description'=>$product['description'],'price'=>$product['price'],'stock'=>$product['stock'],'image_path'=>$product['image_path']],JSON_UNESCAPED_UNICODE);
            $newValue=json_encode(['category_id'=>$categoryId,'product_name'=>$values['product_name'],'description'=>$values['description'],'price'=>$price,'stock'=>$stock,'image_path'=>$values['image_path']],JSON_UNESCAPED_UNICODE);
            record_audit_log($conn,'UPDATE','product',(int)$productId,$oldValue,$newValue);
            $stmt->close(); header('Location: manage_products.php?message='.urlencode('Product updated successfully.')); exit;
        }
        $errors[]='Unable to update the product. Please try again.'; $stmt->close();
    }
}
function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Edit Product</title>
<style>body{font-family:Arial,sans-serif;background:#f5f5f5;margin:30px}.box{max-width:650px;margin:auto;background:#fff;padding:24px;border-radius:10px}label{display:block;margin-top:14px;font-weight:bold}input,textarea,select{width:100%;padding:10px;margin-top:6px;box-sizing:border-box}button,a{display:inline-block;margin-top:18px;padding:10px 14px;background:#176b45;color:#fff;border:0;border-radius:5px;text-decoration:none;cursor:pointer}.errors{background:#fdeaea;padding:12px;color:#8a1f1f}</style></head><body><div class="box">
<h1>Edit Product #<?= (int)$productId ?></h1><p><a href="manage_products.php">Back to Product Management</a></p>
<?php if ($errors): ?><div class="errors"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
<label>Category</label><select name="category_id" required><?php while($cat=$categories->fetch_assoc()): ?><option value="<?= (int)$cat['category_id'] ?>" <?= (string)$values['category_id']==(string)$cat['category_id']?'selected':'' ?>><?= e($cat['category_name']) ?></option><?php endwhile; ?></select>
<label>Product Name</label><input name="product_name" maxlength="100" required value="<?= e($values['product_name']) ?>">
<label>Description</label><textarea name="description" maxlength="1000" rows="5" required><?= e($values['description']) ?></textarea>
<label>Price (RM)</label><input type="number" name="price" min="0.01" max="99999.99" step="0.01" required value="<?= e($values['price']) ?>">
<label>Stock</label><input type="number" name="stock" min="0" max="9999" required value="<?= e($values['stock']) ?>">
<label>Image Path</label><input name="image_path" maxlength="255" required value="<?= e($values['image_path']) ?>">
<button type="submit">Update Product</button></form></div></body></html>
