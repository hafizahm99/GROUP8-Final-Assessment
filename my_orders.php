<?php
require_once __DIR__ . '/config/init.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth_check.php';
require_once __DIR__ . '/includes/orders.php';
require_login();

$uid = (int)$_SESSION['user_id'];
$st = $conn->prepare('SELECT COUNT(*) FROM orders WHERE user_id = ?');
$st->bind_param('i', $uid); $st->execute();
$total = (int)$st->get_result()->fetch_row()[0]; $st->close();

$pages  = max(1, (int)ceil($total / PER_PAGE));
$page   = min(max(1, (int)($_GET['page'] ?? 1)), $pages);
$offset = ($page - 1) * PER_PAGE; $limit = PER_PAGE;

$st = $conn->prepare("SELECT order_id, order_number, order_status, total_amount, created_at
                      FROM orders WHERE user_id = ? ORDER BY created_at DESC, order_id DESC LIMIT $limit OFFSET $offset");
$st->bind_param('i', $uid); $st->execute();
$orders = $st->get_result()->fetch_all(MYSQLI_ASSOC); $st->close();

$title = 'My orders';
require __DIR__ . '/includes/header.php';
?>
<h1>My orders</h1>
<?php if (!$orders): ?>
  <p>You have not placed any orders yet. <a href="<?= e(u('/products.php')) ?>">Browse products</a></p>
<?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Order number</th><th>Date</th><th>Total</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($orders as $o): ?>
      <tr>
        <td><?= e($o['order_number']) ?></td>
        <td><?= e(order_date($o['created_at'])) ?></td>
        <td>RM <?= number_format((float)$o['total_amount'], 2) ?></td>
        <td><?= order_badge($o['order_status']) ?></td>
        <td><a href="<?= e(u('/order_details.php?id=' . (int)$o['order_id'])) ?>">View details</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <nav class="pager">
    <?php for ($i = 1; $i <= $pages; $i++): ?>
      <a href="?page=<?= $i ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
    <?php endfor; ?>
  </nav>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>