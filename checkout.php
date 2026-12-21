<?php
require_once __DIR__ . '/config/init.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth_check.php';
require_once __DIR__ . '/includes/cart.php';
require_once __DIR__ . '/config/order_rules.php';
require_once __DIR__ . '/includes/order_mail.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require_login();

$title = 'Checkout';
$checkoutError = '';
$orderSuccess = false;
$orderNumber = '';
$orderTotal = 0;
$paymentStatus = '';

$userId = (int) $_SESSION['user_id'];

// Get customer details
$st = $conn->prepare(
    'SELECT full_name, email, contact_number, delivery_address, postcode, city, state
     FROM users WHERE user_id = ?'
);
$st->bind_param('i', $userId);
$st->execute();
$customer = $st->get_result()->fetch_assoc();
$st->close();

if (!$customer) {
    exit('Customer account not found.');
}

// Process submitted checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    csrf_check();

    $paymentMethod = $_POST['payment_method'] ?? '';
    $allowedMethods = [
        'Demo Card',
        'Online Banking (Demo)',
        'Cash on Delivery (Demo)'
    ];

    if (!in_array($paymentMethod, $allowedMethods, true)) {
        $checkoutError = 'Please select a valid payment method.';
    } else {
        $deliveryAddress = implode(', ', array_filter([
            trim($customer['delivery_address'] ?? ''),
            trim($customer['postcode'] ?? ''),
            trim($customer['city'] ?? ''),
            trim($customer['state'] ?? '')
        ]));

        if ($deliveryAddress === '' || strlen($deliveryAddress) > 200) {
            $checkoutError = 'Please check your delivery address. It must not exceed 200 characters.';
        } else {
            try {
                $conn->begin_transaction();

                // Find and lock the member's cart items and products
                $cartId = member_cart_id($conn, false);

                if (!$cartId) {
                    throw new Exception('Your cart is empty.');
                }

                $st = $conn->prepare(
                    'SELECT ci.product_id, ci.quantity,
                            p.product_name, p.price, p.stock, p.is_active
                     FROM cart_items ci
                     INNER JOIN products p ON ci.product_id = p.product_id
                     WHERE ci.cart_id = ?
                     ORDER BY ci.product_id
                     FOR UPDATE'
                );
                $st->bind_param('i', $cartId);
                $st->execute();
                $result = $st->get_result();

                $items = [];
                $subtotal = 0;

                while ($item = $result->fetch_assoc()) {
                    $quantity = (int) $item['quantity'];
                    $stock = (int) $item['stock'];

                    if ($quantity < 1 || !$item['is_active']) {
                        throw new Exception(
                            $item['product_name'] . ' is no longer available.'
                        );
                    }

                    if ($quantity > $stock) {
                        throw new Exception(
                            'Insufficient stock for ' . $item['product_name'] .
                            '. Available stock: ' . $stock
                        );
                    }

                    $item['quantity'] = $quantity;
                    $item['price'] = (float) $item['price'];
                    $item['line_total'] = round($item['price'] * $quantity, 2);

                    $subtotal += $item['line_total'];
                    $items[] = $item;
                }

                $st->close();

                if (empty($items)) {
                    throw new Exception('Your cart is empty.');
                }

                $subtotal = round($subtotal, 2);
                $orderTotal = $subtotal;

                // Demo payments succeed immediately.
                // Cash on Delivery remains unpaid until collection.
                $isCOD = ($paymentMethod === 'Cash on Delivery (Demo)');
                $newOrderStatus = 'Confirmed';
                $newPaymentStatus = $isCOD ? 'Pending' : 'Successful';
                $paidAt = $isCOD ? null : date('Y-m-d H:i:s');

                // Generate unique order and payment references
                $orderNumber = 'SC-' . date('Ymd') . '-' .
                    strtoupper(bin2hex(random_bytes(4)));

                $paymentReference = 'PAY-' .
                    strtoupper(bin2hex(random_bytes(6)));

                // Create order
                $st = $conn->prepare(
                    'INSERT INTO orders
                     (user_id, order_number, order_status, delivery_address,
                      subtotal, total_amount)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );

                $st->bind_param(
                    'isssdd',
                    $userId,
                    $orderNumber,
                    $newOrderStatus,
                    $deliveryAddress,
                    $subtotal,
                    $orderTotal
                );

                $st->execute();
                $orderId = $conn->insert_id;
                $st->close();

                // Create order items and deduct stock
                $stItem = $conn->prepare(
                    'INSERT INTO order_items
                     (order_id, product_id, product_name_snapshot,
                      unit_price, quantity, line_total)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );

                $stStock = $conn->prepare(
                    'UPDATE products
                     SET stock = stock - ?
                     WHERE product_id = ?
                       AND stock >= ?
                       AND is_active = 1'
                );

                foreach ($items as $item) {
                    $productId = (int) $item['product_id'];
                    $productName = $item['product_name'];
                    $price = $item['price'];
                    $quantity = $item['quantity'];
                    $lineTotal = $item['line_total'];

                    $stItem->bind_param(
                        'iisdid',
                        $orderId,
                        $productId,
                        $productName,
                        $price,
                        $quantity,
                        $lineTotal
                    );
                    $stItem->execute();

                    $stStock->bind_param(
                        'iii',
                        $quantity,
                        $productId,
                        $quantity
                    );
                    $stStock->execute();

                    if ($stStock->affected_rows !== 1) {
                        throw new Exception(
                            'Stock changed during checkout. Please try again.'
                        );
                    }
                }

                $stItem->close();
                $stStock->close();

                // Record payment
                $st = $conn->prepare(
                    'INSERT INTO payments
                     (order_id, payment_reference, payment_method,
                      payment_status, amount, paid_at)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );

                $st->bind_param(
                    'isssds',
                    $orderId,
                    $paymentReference,
                    $paymentMethod,
                    $newPaymentStatus,
                    $orderTotal,
                    $paidAt
                );

                $st->execute();
                $st->close();

                // Empty cart only after all order operations succeed
                $st = $conn->prepare(
                    'DELETE FROM cart_items WHERE cart_id = ?'
                );
                $st->bind_param('i', $cartId);
                $st->execute();
                $st->close();

                // Commit the complete order
                $conn->commit();

                $orderSuccess = true;
                $paymentStatus = $newPaymentStatus;

                // Confirmation e-mail after the commit; never throws, so it cannot undo the order
                order_email_notify($conn, (int) $orderId, 'placed');

            } catch (Throwable $e) {
                $conn->rollback();
                error_log('Checkout failed: ' . $e->getMessage());
                $checkoutError = $e instanceof mysqli_sql_exception
                    ? 'Checkout could not be completed. Please try again.'
                    : $e->getMessage();
            }
        }
    }
}

// Load cart for display
$cart = cart_totals($conn);

if (!$orderSuccess && empty($cart['items'])) {
    header('Location: ' . u('/cart.php'));
    exit;
}

require __DIR__ . '/includes/header.php';
?>

<h1>Checkout</h1>

<?php if ($orderSuccess): ?>

    <h2>Order Placed Successfully!</h2>

    <p>Your order has been created.</p>
    <p>Order Number: <strong><?= e($orderNumber) ?></strong></p>
    <p>Total: RM <?= number_format($orderTotal, 2) ?></p>
    <p>Payment Status: <?= e($paymentStatus) ?></p>

    <?php if ($paymentStatus === 'Pending'): ?>
        <p>Payment will be collected when your order is delivered.</p>
    <?php else: ?>
        <p>Your demo payment was successful.</p>
    <?php endif; ?>

    <p><a href="<?= e(u('/my_orders.php')) ?>">View my orders</a> |
       <a href="<?= e(u('/products.php')) ?>">Continue Shopping</a></p>

<?php else: ?>

    <p style="margin-bottom: 16px;">
        <a href="<?= e(u('/cart.php')) ?>" style="color: #8b3a0e; text-decoration: none; font-weight: bold;">
            &larr; Back to Cart
        </a>
    </p>

    <?php if ($checkoutError): ?>
        <p class="error"><?= e($checkoutError) ?></p>
    <?php endif; ?>

    <?php if ($cart['problems']): ?>
        <p class="error">
            Some products have insufficient stock. Please update your cart.
        </p>
    <?php endif; ?>

    <h2>Order Summary</h2>

    <?php foreach ($cart['items'] as $item): ?>
        <p>
            <?= e($item['product_name']) ?>
            × <?= (int) $item['quantity'] ?>
            — RM <?= number_format($item['line_total'], 2) ?>
        </p>
    <?php endforeach; ?>

    <h3>Total: RM <?= number_format($cart['subtotal'], 2) ?></h3>

    <h2>Delivery Details</h2>

    <p>Name: <?= e($customer['full_name'] ?? '') ?></p>
    <p>Email: <?= e($customer['email'] ?? '') ?></p>
    <p>Contact: <?= e($customer['contact_number'] ?? '') ?></p>
    <p>Address: <?= e($customer['delivery_address'] ?? '') ?></p>
    <p>Postcode: <?= e($customer['postcode'] ?? '') ?></p>
    <p>City: <?= e($customer['city'] ?? '') ?></p>
    <p>State: <?= e($customer['state'] ?? '') ?></p>

    <h2>Payment Method</h2>

    <form method="POST" action="<?= e(u('/checkout.php')) ?>">
        <input type="hidden" name="csrf_token"
               value="<?= e(csrf_token()) ?>">

        <label>
            <input type="radio" name="payment_method"
                   value="Demo Card" required>
            Demo Card
        </label>

        <br>

        <label>
            <input type="radio" name="payment_method"
                   value="Online Banking (Demo)" required>
            Online Banking (Demo)
        </label>

        <br>

        <label>
            <input type="radio" name="payment_method"
                   value="Cash on Delivery (Demo)" required>
            Cash on Delivery (Demo)
        </label>

        <br><br>

        <button type="submit" name="place_order"
                <?= $cart['problems'] ? 'disabled' : '' ?>>
            Place Order
        </button>
    </form>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
