<?php
require_once __DIR__ . '/config/init.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth_check.php';
require_once __DIR__ . '/includes/orders.php';
require_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$order = $id ? order_load($conn, $id, is_admin() ? null : (int)$_SESSION['user_id']) : null;
if (!$order) { http_response_code(404); exit('Order not found.'); }
$items = order_items_load($conn, (int)$order['order_id']);

$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
$next  = ORDER_TRANSITIONS[$order['order_status']] ?? [];
$canReceipt = !in_array($order['order_status'], ['Cancelled', 'Failed'], true);
$title = 'Order ' . $order['order_number'];
require __DIR__ . '/includes/header.php';
?>
<h1>Order <?= e($order['order_number']) ?></h1>
<p><a href="<?= e(u(is_admin() ? '/admin_orders.php' : '/my_orders.php')) ?>">&larr; Back to orders</a></p>
<?php if ($flash): ?><p class="notice <?= $flash['ok'] ? 'ok' : 'err' ?>"><?= e($flash['msg']) ?></p><?php endif; ?>

<p>Status: <?= order_badge($order['order_status']) ?></p>
<p>Placed on: <?= e(order_date($order['created_at'])) ?></p>
<p>Payment: <?= e($order['payment_method'] ?? '-') ?> (<?= e($order['payment_status'] ?? '-') ?>)
   <?php if (!empty($order['paid_at'])): ?>, paid <?= e(order_date($order['paid_at'])) ?><?php endif; ?></p>
<p>Payment reference: <?= e($order['payment_reference'] ?? '-') ?></p>
<?php if (is_admin()): ?><p>Customer: <?= e($order['full_name']) ?> (<?= e($order['email']) ?>, <?= e($order['contact_number']) ?>)</p><?php endif; ?>
<p>Delivery address: <?= e($order['delivery_address']) ?></p>

<div class="table-wrap"><table>
  <thead><tr><th>Product</th><th>Unit price</th><th>Qty</th><th>Line total</th></tr></thead>
  <tbody>
  <?php foreach ($items as $i): ?>
    <tr>
      <td><?= e($i['product_name_snapshot']) ?></td>
      <td>RM <?= number_format((float)$i['unit_price'], 2) ?></td>
      <td><?= (int)$i['quantity'] ?></td>
      <td>RM <?= number_format((float)$i['line_total'], 2) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
  <tfoot><tr><th colspan="3">Total</th><th>RM <?= number_format((float)$order['total_amount'], 2) ?></th></tr></tfoot>
</table></div>

<p>
  <?php if ($canReceipt): ?>
    <a class="btn" href="<?= e(u('/receipt.php?id=' . (int)$order['order_id'])) ?>" target="_blank" rel="noopener">View receipt</a>
  <?php else: ?>
    <span class="muted">No receipt is available for <?= e(strtolower($order['order_status'])) ?> orders.</span>
  <?php endif; ?>
</p>

<?php if (is_admin()): ?>
  <h2>Update status</h2>
  <?php if (!$next): ?>
    <p class="muted"><?= e($order['order_status']) ?> is a final status and cannot be changed.</p>
  <?php else: ?>
    <form method="post" action="<?= e(u('/admin_orders.php')) ?>" class="inline"
          onsubmit="return confirm('Change the status of this order?');">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="order_id" value="<?= (int)$order['order_id'] ?>">
      <input type="hidden" name="back" value="details">
      <select name="new_status" required>
        <option value="">Move to...</option>
        <?php foreach ($next as $s): ?><option value="<?= e($s) ?>"><?= e($s) ?></option><?php endforeach; ?>
      </select>
      <button type="submit">Update</button>
    </form>
  <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
