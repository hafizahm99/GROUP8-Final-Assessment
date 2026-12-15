<?php
require_once __DIR__ . '/config/init.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth_check.php';
require_once __DIR__ . '/config/validation.php';
require_once __DIR__ . '/config/audit_log.php';
require_once __DIR__ . '/includes/catalog.php';
require_once __DIR__ . '/includes/upload.php';
require_role('admin');                                   // server-side permission check

$categories = $conn->query('SELECT category_id, category_name FROM categories ORDER BY category_name')->fetch_all(MYSQLI_ASSOC);
$errors = [];
$values = ['category_id'=>'','product_name'=>'','description'=>'','price'=>'','stock'=>'','image_path'=>''];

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

    if ($catOk && !$errors) {                              // name must be unique inside its category
        $st = $conn->prepare('SELECT product_id FROM products WHERE category_id = ? AND product_name = ?');
        $st->bind_param('is', $cid, $values['product_name']); $st->execute();
        if ($st->get_result()->num_rows) $errors[] = 'A product with this name already exists in that category.';
        $st->close();
    }

    $img = null;
    if (!$errors) {
        [$ok, $img] = save_product_image($_FILES['image'] ?? []);
        if (!$ok) { $errors[] = $img; $img = null; }
    }

    if (!$errors && $img) {
        $price = (float)$values['price']; $stock = (int)$values['stock'];
        $st = $conn->prepare('INSERT INTO products (category_id, product_name, description, price, stock, image_path) VALUES (?,?,?,?,?,?)');
        $st->bind_param('issdis', $cid, $values['product_name'], $values['description'], $price, $stock, $img);
        if ($st->execute()) {
            $pid = (int)$st->insert_id; $st->close();
            record_audit_log($conn, 'CREATE', 'product', $pid, null, json_encode([
                'category_id'=>$cid, 'product_name'=>$values['product_name'], 'price'=>$price, 'stock'=>$stock, 'image_path'=>$img
            ], JSON_UNESCAPED_UNICODE));
            header('Location: ' . u('/manage_products.php?message=' . urlencode('Product added successfully.'))); exit;
        }
        $errors[] = 'Unable to save the product. Please try again.';
        $st->close();
    }
}
$title = 'Add product'; $isEdit = false;
require __DIR__ . '/includes/header.php';
?>
<h1>Add product</h1>
<p><a href="<?= e(u('/manage_products.php')) ?>">&larr; Back to product management</a></p>
<?php require __DIR__ . '/includes/product_form.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
