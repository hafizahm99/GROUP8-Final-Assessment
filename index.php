<?php
require_once __DIR__ . '/config/init.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth_check.php';
require_once __DIR__ . '/includes/catalog.php';
$title = 'Home';
$featured = $conn->query("SELECT p.product_id, p.product_name, p.price, p.image_path, p.stock, c.category_name
    FROM products p JOIN categories c ON c.category_id = p.category_id
    WHERE p.is_active = 1 AND p.stock > 0 ORDER BY p.created_at DESC, p.product_id DESC LIMIT 4")->fetch_all(MYSQLI_ASSOC);
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
  <h1>Handmade crafts from Sarawak</h1>
  <p>Beadwork, traditional textiles, rattan products and wood carvings.</p>
  <a class="btn" href="<?= e(u('/products.php')) ?>">Shop now</a>
</section>
<h2>New arrivals</h2>
<div class="grid"><?php foreach ($featured as $p) echo product_card($p); ?></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
