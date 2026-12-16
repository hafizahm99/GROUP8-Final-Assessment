<?php
require_once __DIR__ . '/config/init.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth_check.php';
require_once __DIR__ . '/includes/cart.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $pid = filter_var($_POST['product_id'] ?? '', FILTER_VALIDATE_INT);
    $qty = filter_var($_POST['quantity'] ?? '', FILTER_VALIDATE_INT);
    $action = $_POST['action'] ?? '';

    if ($pid === false || $pid < 1)  $r = cart_fail('Invalid product.');
    elseif ($action === 'remove')    $r = cart_remove($conn, $pid);
    elseif (in_array($action, ['add', 'update'], true)) {
        if ($qty === false) $r = cart_fail('Quantity must be a whole number.');
        else $r = $action === 'add' ? cart_add($conn, $pid, $qty) : cart_update($conn, $pid, $qty);
    } else $r = cart_fail('Unknown action.');

    $_SESSION['flash'] = $r;
    header('Location: ' . u('/cart.php')); exit;      // POST-redirect-GET: refresh will not re-add
}

$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
$cart  = cart_totals($conn);
$title = 'Your cart';
require __DIR__ . '/includes/header.php';
?>
<h1>Your cart</h1>
<?php if ($flash): ?><p class="notice <?= $flash['ok'] ? 'ok' : 'err' ?>"><?= e($flash['msg']) ?></p><?php endif; ?>
<?php if ($cart['problems']): ?><p class="notice err">Check quantity or availability: <?= e(implode(', ', $cart['problems'])) ?></p><?php endif; ?>

<?php if (!$cart['items']): ?>
  <p>Your cart is empty. <a href="<?= e(u('/products.php')) ?>">Browse products</a></p>
<?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Product</th><th>Price</th><th>Qty</th><th>Total</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($cart['items'] as $i): ?>
      <tr>
       <td data-label="Product">
           <a class="cart-product" href="<?= e(u('/product.php?id=' . (int)$i['product_id'])) ?>">
               <span class="cart-thumb"><?= product_img($i['image_path'], $i['product_name']) ?></span>
               <?= e($i['product_name']) ?>
            </a>
        </td>
          
        <td data-label="Price">RM <?= number_format((float)$i['price'], 2) ?></td>  
        <td data-label="Qty">

        <td><?= e($i['product_name']) ?></td>
        <td>RM <?= number_format((float)$i['price'], 2) ?></td>
        <td>
          <form method="post" class="inline">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="product_id" value="<?= (int)$i['product_id'] ?>">
            <input type="number" name="quantity" value="<?= (int)$i['quantity'] ?>" min="1" max="<?= (int)$i['stock'] ?>" required>
            <button type="submit">Update</button>
          </form>
        </td>
        <td data-label="Total">RM <?= number_format((float)$i['line_total'], 2) ?></td>
        <td>
          <form method="post" class="inline">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="remove">
            <input type="hidden" name="product_id" value="<?= (int)$i['product_id'] ?>">
            <button type="submit" class="danger">Remove</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><th colspan="3">Subtotal (<?= (int)$cart['count'] ?> items)</th>
      <th colspan="2">RM <?= number_format($cart['subtotal'], 2) ?></th></tr></tfoot>
  </table></div>
  <?php if ($cart['problems']): ?>
      <p class="muted">Please fix the highlighted items before checking out.</p>
  <?php else: ?>
      <p><a class="btn" href="<?= e(u('/checkout.php')) ?>">Proceed to checkout</a></p>
  <?php endif; ?>
  <?php require __DIR__ . '/includes/footer.php'; ?>
