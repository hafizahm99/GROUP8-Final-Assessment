<?php
require_once __DIR__ . '/config/init.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth_check.php';
require_once __DIR__ . '/includes/cart.php';

// Public users are sent to login, then returned here (path is set by the server, so no open redirect).
if (empty($_SESSION['user_id'])) {
    $_SESSION['after_login'] = '/checkout.php';
    header('Location: ' . u('/auth/login.php')); exit;
}
// PAIR 3 continues from here: one DB transaction, server stock recheck, order creation,
// using cart_totals($conn) and the statuses in config/order_rules.php.
$cart  = cart_totals($conn);
$title = 'Checkout';
require __DIR__ . '/includes/header.php';
?>
<h1>Checkout</h1>
<p>You have <?= (int)$cart['count'] ?> item(s), subtotal RM <?= number_format($cart['subtotal'], 2) ?>.</p>
<p class="muted">The checkout transaction is built by Pair 3.</p>
<?php require __DIR__ . '/includes/footer.php'; ?>
