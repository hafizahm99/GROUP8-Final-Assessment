<?php
// Printable receipt (use the Print button, then "Save as PDF" if a PDF copy is needed).
require_once __DIR__ . '/config/init.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth_check.php';
require_once __DIR__ . '/includes/orders.php';
require_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$order = $id ? order_load($conn, $id, is_admin() ? null : (int)$_SESSION['user_id']) : null;
if (!$order) { http_response_code(404); exit('Order not found.'); }
if (in_array($order['order_status'], ['Cancelled', 'Failed'], true)) { http_response_code(403); exit('No receipt is available for this order.'); }
$items = order_items_load($conn, (int)$order['order_id']);
?>
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Receipt <?= e($order['order_number']) ?></title>
<style>
  body{font-family:Arial,sans-serif;color:#222;margin:0;padding:24px;background:#f4f4f4}
  .receipt{max-width:700px;margin:auto;background:#fff;padding:32px;border-radius:8px}
  h1{margin:0 0 4px} .muted{color:#666} table{width:100%;border-collapse:collapse;margin:20px 0}
  th,td{padding:8px;border-bottom:1px solid #ddd;text-align:left} td.r,th.r{text-align:right}
  .total td{font-weight:bold;border-top:2px solid #222;border-bottom:none}
  .actions{max-width:700px;margin:0 auto 12px;display:flex;justify-content:space-between}
  button{padding:8px 16px;cursor:pointer}
  @media print{body{background:#fff;padding:0}.actions{display:none}.receipt{box-shadow:none;padding:0}}
</style></head><body>
<div class="actions">
  <a href="<?= e(u('/order_details.php?id=' . (int)$order['order_id'])) ?>">&larr; Back to order</a>
  <button type="button" onclick="window.print()">Print / Save as PDF</button>
</div>
<div class="receipt">
  <h1>Sarawak Crafts</h1>
  <p class="muted">Receipt (demo store, course project)</p>
  <p><strong>Receipt for order <?= e($order['order_number']) ?></strong><br>
     Date: <?= e(order_date($order['created_at'])) ?><br>
     Order status: <?= e($order['order_status']) ?></p>
  <p><strong>Billed to</strong><br><?= e($order['full_name']) ?><br><?= e($order['email']) ?><br>
     Deliver to: <?= e($order['delivery_address']) ?></p>
  <table>
    <thead><tr><th>Item</th><th class="r">Unit price</th><th class="r">Qty</th><th class="r">Amount</th></tr></thead>
    <tbody>
    <?php foreach ($items as $i): ?>
      <tr><td><?= e($i['product_name_snapshot']) ?></td>
          <td class="r">RM <?= number_format((float)$i['unit_price'], 2) ?></td>
          <td class="r"><?= (int)$i['quantity'] ?></td>
          <td class="r">RM <?= number_format((float)$i['line_total'], 2) ?></td></tr>
    <?php endforeach; ?>
      <tr class="total"><td colspan="3">Total</td><td class="r">RM <?= number_format((float)$order['total_amount'], 2) ?></td></tr>
    </tbody>
  </table>
  <p>Payment method: <?= e($order['payment_method'] ?? '-') ?><br>
     Payment status: <?= e($order['payment_status'] ?? '-') ?><br>
     Payment reference: <?= e($order['payment_reference'] ?? '-') ?>
     <?php if (!empty($order['paid_at'])): ?><br>Paid on: <?= e(order_date($order['paid_at'])) ?><?php endif; ?></p>
  <p class="muted">Thank you for supporting Sarawak crafts.</p>
</div>
</body></html>