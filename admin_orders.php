<?php
require_once __DIR__ . '/config/init.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth_check.php';
require_once __DIR__ . '/includes/orders.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $oid = filter_var($_POST['order_id'] ?? '', FILTER_VALIDATE_INT);
    $new = (string)($_POST['new_status'] ?? '');
    $r = ($oid === false || $oid < 1) ? order_result(false, 'Invalid order.') : order_change_status($conn, $oid, $new);
    $_SESSION['flash'] = $r;

    if (($_POST['back'] ?? '') === 'details' && $oid) { header('Location: ' . u('/order_details.php?id=' . $oid)); exit; }
    $qs = [];
    $f = (string)($_POST['filter'] ?? ''); if (in_array($f, ORDER_STATUSES, true)) $qs['status'] = $f;
    $p = (int)($_POST['page'] ?? 1);       if ($p > 1) $qs['page'] = $p;
    header('Location: ' . u('/admin_orders.php' . ($qs ? '?' . http_build_query($qs) : ''))); exit;   // PRG
}

$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
$filter = (string)($_GET['status'] ?? '');
if (!in_array($filter, ORDER_STATUSES, true)) $filter = '';

$where = $filter !== '' ? 'WHERE o.order_status = ?' : '';
$st = $conn->prepare("SELECT COUNT(*) FROM orders o $where");
if ($filter !== '') $st->bind_param('s', $filter);
$st->execute(); $total = (int)$st->get_result()->fetch_row()[0]; $st->close();

$pages  = max(1, (int)ceil($total / PER_PAGE));
$page   = min(max(1, (int)($_GET['page'] ?? 1)), $pages);
$offset = ($page - 1) * PER_PAGE; $limit = PER_PAGE;

$st = $conn->prepare("SELECT o.order_id, o.order_number, o.order_status, o.total_amount, o.created_at,
                             u.full_name, p.payment_status
                      FROM orders o JOIN users u ON u.user_id = o.user_id
                      LEFT JOIN payments p ON p.order_id = o.order_id
                      $where ORDER BY o.created_at DESC, o.order_id DESC LIMIT $limit OFFSET $offset");
if ($filter !== '') $st->bind_param('s', $filter);
$st->execute(); $orders = $st->get_result()->fetch_all(MYSQLI_ASSOC); $st->close();

$title = 'Manage orders';
require __DIR__ . '/includes/header.php';
?>
<h1>Manage orders</h1>
<?php if ($flash): ?><p class="notice <?= $flash['ok'] ? 'ok' : 'err' ?>"><?= e($flash['msg']) ?></p><?php endif; ?>

<form method="get" class="filters">
  <select name="status">
    <option value="">All statuses</option>
    <?php foreach (ORDER_STATUSES as $s): ?><option value="<?= e($s) ?>" <?= $s === $filter ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
  </select>
  <button type="submit">Filter</button>
</form>
<p><?= $total ?> order(s) found</p>

<div class="table-wrap"><table>
  <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Total</th><th>Payment</th><th>Status</th><th>Update status</th></tr></thead>
  <tbody>
  <?php foreach ($orders as $o): $next = ORDER_TRANSITIONS[$o['order_status']] ?? []; ?>
    <tr>
      <td><a href="<?= e(u('/order_details.php?id=' . (int)$o['order_id'])) ?>"><?= e($o['order_number']) ?></a></td>
      <td><?= e($o['full_name']) ?></td>
      <td><?= e(order_date($o['created_at'])) ?></td>
      <td>RM <?= number_format((float)$o['total_amount'], 2) ?></td>
      <td><?= e($o['payment_status'] ?? '-') ?></td>
      <td><?= order_badge($o['order_status']) ?></td>
      <td>
      <?php if (!$next): ?><span class="muted">Final</span>
      <?php else: ?>
        <form method="post" class="inline" onsubmit="return confirm('Change the status of this order?');">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="order_id" value="<?= (int)$o['order_id'] ?>">
          <input type="hidden" name="filter" value="<?= e($filter) ?>">
          <input type="hidden" name="page" value="<?= (int)$page ?>">
          <select name="new_status" required>
            <option value="">Move to...</option>
            <?php foreach ($next as $s): ?><option value="<?= e($s) ?>"><?= e($s) ?></option><?php endforeach; ?>
          </select>
          <button type="submit">Update</button>
        </form>
      <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$orders): ?><tr><td colspan="7">No orders found.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<nav class="pager">
  <?php for ($i = 1; $i <= $pages; $i++): ?>
    <a href="?<?= e(http_build_query(array_filter(['status' => $filter, 'page' => $i]))) ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
  <?php endfor; ?>
</nav>
<?php require __DIR__ . '/includes/footer.php'; ?>