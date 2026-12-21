<?php
require_once __DIR__ . '/cart.php';
$cartCount = cart_count($conn);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(($title ?? 'Home') . ' | Sarawak Crafts') ?></title>
  <link rel="stylesheet" href="<?= e(u('/assets/css/style.css')) ?>">
</head>
<body data-base="<?= e(BASE_URL) ?>">
<header class="site-header">
  <a class="brand" href="<?= e(u('/')) ?>">Sarawak Crafts</a>
  <nav>
    <a href="<?= e(u('/products.php')) ?>">Products</a>
    <a href="<?= e(u('/cart.php')) ?>">Cart (<?= (int)$cartCount ?>)</a>
    <?php if (!empty($_SESSION['user_id'])): ?><a href="<?= e(u('/my_orders.php')) ?>">My orders</a><?php endif; ?>
    <?php if (is_admin()): ?><a href="<?= e(u('/manage_products.php')) ?>">Manage products</a>
      <a href="<?= e(u('/admin_orders.php')) ?>">Manage orders</a><?php endif; ?>
    <?php if (!empty($_SESSION['user_id'])): ?>
      <a href="<?= e(u('/profile.php')) ?>"><?= e($_SESSION['full_name'] ?? $_SESSION['user']['full_name'] ?? $_SESSION['name'] ?? 'Profile') ?></a>
      <form method="post" action="<?= e(u('/auth/logout.php')) ?>" class="inline">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <button type="submit" class="link">Logout</button>
      </form>
    <?php else: ?>
      <a href="<?= e(u('/auth/login.php')) ?>">Login</a>
      <a href="<?= e(u('/auth/register.php')) ?>">Register</a>
    <?php endif; ?>
  </nav>
</header>
<main class="container">
