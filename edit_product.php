<?php
require_once __DIR__ . '/config/init.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth_check.php';
require_once __DIR__ . '/config/validation.php';
require_once __DIR__ . '/config/audit_log.php';
require_once __DIR__ . '/includes/catalog.php';
require_once __DIR__ . '/includes/upload.php';
require_role('admin');

$productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$productId || $productId < 1) { http_response_code(400); exit('Invalid product ID.'); }

$st = $conn->prepare('SELECT product_id, category_id, product_name, description, price, stock, image_path, is_active FROM products WHERE product_id = ?');
$st->bind_param('i', $productId); $st->execute();
$product = $st->get_result()->fetch_assoc(); $st->close();
if (!$product) { http_response_code(404); exit('Product not found.'); }
if ((int)$product['is_active'] !== 1) { http_response_code(403); exit('Inactive products cannot be edited.'); }

$categories = $conn->query('SELECT category_id, category_name FROM categories ORDER BY category_name')->fetch_all(MYSQLI_ASSOC);
$errors = [];
$values = $product;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (['category_id','product_name','description','price','stock'] as $k) $values[$k] = trim((string)($_POST[$k] ?? ''));

    $cid = filter_var($values['category_id'], FILTER_VALIDATE_INT);
    $catOk = false;
    foreach ($categories as $c) if ($cid !== false && (int)$c['category_id'] === $cid) $catOk = true;
    if (!$catOk) $errors[] = 'Please select a valid category.';

    foreach ([validate_product_name($values['product_name']), validate_product_description($values['description']),
              validate_product_price($values['price']), validate_product_stock($values['stock'])] as $v)
        if ($v !== true) $errors[] = $v;

    if ($catOk && !$errors) {
        $st = $conn->prepare('SELECT product_id FROM products WHERE category_id = ? AND product_name = ? AND product_id <> ?');
        $st->bind_param('isi', $cid, $values['product_name'], $productId); $st->execute();
        if ($st->get_result()->num_rows) $errors[] = 'A product with this name already exists in that category.';
        $st->close();
    }

    $newImage = $product['image_path'];
    if (!$errors && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        [$ok, $res] = save_product_image($_FILES['image']);
        if ($ok) $newImage = $res; else $errors[] = $res;
    }

    if (!$errors) {
        $price = (float)$values['price']; $stock = (int)$values['stock'];
        $st = $conn->prepare('UPDATE products SET category_id=?, product_name=?, description=?, price=?, stock=?, image_path=? WHERE product_id=?');
        $st->bind_param('issdisi', $cid, $values['product_name'], $values['description'], $price, $stock, $newImage, $productId);
        if ($st->execute()) {
            $st->close();
            // One audit row per kind of change, so price and stock changes are easy to find (test F5)
            if ((float)$product['price'] !== $price)
                record_audit_log($conn, 'PRICE_CHANGE', 'product', $productId, 'RM' . number_format((float)$product['price'], 2), 'RM' . number_format($price, 2));
            if ((int)$product['stock'] !== $stock)
                record_audit_log($conn, 'STOCK_CHANGE', 'product', $productId, (string)$product['stock'], (string)$stock);
            if ($product['product_name'] !== $values['product_name'] || $product['description'] !== $values['description']
                || (int)$product['category_id'] !== $cid || $product['image_path'] !== $newImage)
                record_audit_log($conn, 'UPDATE', 'product', $productId,
                    json_encode(['name'=>$product['product_name'],'category_id'=>(int)$product['category_id'],'image'=>$product['image_path']], JSON_UNESCAPED_UNICODE),
                    json_encode(['name'=>$values['product_name'],'category_id'=>$cid,'image'=>$newImage], JSON_UNESCAPED_UNICODE));
            header('Location: ' . u('/manage_products.php?message=' . urlencode('Product updated successfully.'))); exit;
        }
        $errors[] = 'Unable to update the product. Please try again.';
        $st->close();
    }
}
$title = 'Edit product'; $isEdit = true;
require __DIR__ . '/includes/header.php';
?>
<h1>Edit product #<?= (int)$productId ?></h1>
<p><a href="<?= e(u('/manage_products.php')) ?>">&larr; Back to product management</a></p>
<?php require __DIR__ . '/includes/product_form.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
