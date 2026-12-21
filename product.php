<?php
require_once __DIR__ . '/config/init.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth_check.php';
require_once __DIR__ . '/includes/catalog.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$p = null;
if ($id) {
    $st = $conn->prepare("SELECT p.*, c.category_name FROM products p JOIN categories c ON c.category_id = p.category_id
                          WHERE p.product_id = ? AND p.is_active = 1 AND p.availability = 'Available'");
    $st->bind_param('i', $id); $st->execute();
    $p = $st->get_result()->fetch_assoc(); $st->close();
}
if (!$p) { http_response_code(404); exit('Product not found.'); }
$title = $p['product_name'];
require __DIR__ . '/includes/header.php';
<p style="margin-bottom: 16px;">
    <a href="<?= e(u('/products.php')) ?>" style="color: #8b3a0e; text-decoration: none; font-weight: bold;">
        &larr; Back to Products
    </a>
</p>
?>
<article class="detail">
  <?= product_img($p['image_path'], $p['product_name']) ?>
  <div>
    <h1><?= e($p['product_name']) ?></h1>
    <p class="muted"><?= e($p['category_name']) ?></p>
    <p class="price">RM <?= number_format((float)$p['price'], 2) ?></p>
    <p><?= nl2br(e($p['description'])) ?></p>
    <?php if ($p['stock'] > 0): ?>
      <p class="muted"><?= (int)$p['stock'] ?> in stock</p>
      <form method="post" action="<?= e(u('/cart.php')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
        <label>Qty <input type="number" name="quantity" value="1" min="1" max="<?= (int)$p['stock'] ?>" required></label>
        <button type="submit">Add to cart</button>
      </form>
    <?php else: ?><p class="muted"><strong>Out of stock</strong></p><?php endif; ?>
  </div>
</article>
<?php require __DIR__ . '/includes/footer.php'; ?>
