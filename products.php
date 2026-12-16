<?php
require_once __DIR__ . '/config/init.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth_check.php';
require_once __DIR__ . '/includes/catalog.php';
$_GET = array_filter($_GET, 'is_string');   // ignore ?q[]=x style input
$title = 'Products';
$result = search_products($conn, $_GET);
$cats = $conn->query(
 "SELECT c.category_id, c.category_name, COUNT(p.product_id) AS in_stock
  FROM categories c
  LEFT JOIN products p ON p.category_id = c.category_id AND p.is_active = 1 AND p.stock > 0
  GROUP BY c.category_id, c.category_name
  ORDER BY c.category_name")->fetch_all(MYSQLI_ASSOC);
$sel = fn($k, $v) => (($_GET[$k] ?? '') == $v) ? 'selected' : '';
require __DIR__ . '/includes/header.php';
?>
<h1>Sarawak Crafts</h1>
<form id="filters" method="get" class="filters">
  <input type="search" name="q" placeholder="Search products..." value="<?= e($_GET['q'] ?? '') ?>" maxlength="100">
  <select name="category">
    <option value="">All categories</option>
    <?php foreach ($cats as $c): ?>
      <option value="<?= (int)$c['category_id'] ?>" <?= $sel('category', $c['category_id']) ?>><?= e($c['category_name']) ?></option>
    <?php endforeach; ?>
  </select>
  <input type="number" name="min" min="0" step="0.01" placeholder="Min RM" value="<?= e($_GET['min'] ?? '') ?>">
  <input type="number" name="max" min="0" step="0.01" placeholder="Max RM" value="<?= e($_GET['max'] ?? '') ?>">
  <select name="sort">
    <option value="name_asc"   <?= $sel('sort','name_asc') ?>>Name A-Z</option>
    <option value="price_asc"  <?= $sel('sort','price_asc') ?>>Price: low to high</option>
    <option value="price_desc" <?= $sel('sort','price_desc') ?>>Price: high to low</option>
    <option value="newest"     <?= $sel('sort','newest') ?>>Newest</option>
  </select>
  <button type="submit">Search</button>
</form>

<p id="count" aria-live="polite"><?= (int)$result['total'] ?> product(s) found</p>
<div id="grid" class="grid">
  <?php foreach ($result['rows'] as $p) echo product_card($p); ?>
  <?php if (!$result['rows']) echo '<p>No products match your search.</p>'; ?>
</div>
<nav id="pager" class="pager">
  <?php for ($i = 1; $i <= $result['pages']; $i++):
    $qs = http_build_query(array_merge($_GET, ['page' => $i])); ?>
    <a href="?<?= e($qs) ?>" class="<?= $i === $result['page'] ? 'active' : '' ?>"><?= $i ?></a>
  <?php endfor; ?>
</nav>
<script src="<?= e(u('/assets/js/search.js')) ?>"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
