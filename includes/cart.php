<?php
// Cart storage: members use the carts / cart_items tables; guests use the session.
// Guest items are merged into the member cart at login.
require_once __DIR__ . '/includes/catalog.php';   // gives us product_img()

function member_cart_id(mysqli $conn, bool $create = true): ?int {
    $uid = (int)$_SESSION['user_id'];
    $st = $conn->prepare('SELECT cart_id FROM carts WHERE user_id = ?');
    $st->bind_param('i', $uid); $st->execute();
    $row = $st->get_result()->fetch_assoc(); $st->close();
    if ($row) return (int)$row['cart_id'];
    if (!$create) return null;
    $st = $conn->prepare('INSERT INTO carts (user_id) VALUES (?)');
    $st->bind_param('i', $uid); $st->execute(); $id = (int)$st->insert_id; $st->close();
    return $id;
}

function cart_fail(string $m): array { return ['ok' => false, 'msg' => $m]; }

/** product_id => quantity */
function cart_load(mysqli $conn): array {
    if (empty($_SESSION['user_id'])) return $_SESSION['cart'] ?? [];
    $cid = member_cart_id($conn, false);
    if (!$cid) return [];
    $st = $conn->prepare('SELECT product_id, quantity FROM cart_items WHERE cart_id = ?');
    $st->bind_param('i', $cid); $st->execute();
    $out = [];
    foreach ($st->get_result() as $r) $out[(int)$r['product_id']] = (int)$r['quantity'];
    $st->close();
    return $out;
}

function cart_store(mysqli $conn, int $pid, int $qty): void {
    if (empty($_SESSION['user_id'])) { $_SESSION['cart'][$pid] = $qty; return; }
    $cid = member_cart_id($conn);
    $st = $conn->prepare('INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?,?,?)
                          ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)');
    $st->bind_param('iii', $cid, $pid, $qty); $st->execute(); $st->close();
}

function cart_stock(mysqli $conn, int $pid): ?int {
    $st = $conn->prepare('SELECT stock FROM products WHERE product_id = ? AND is_active = 1');
    $st->bind_param('i', $pid); $st->execute();
    $row = $st->get_result()->fetch_assoc(); $st->close();
    return $row ? (int)$row['stock'] : null;
}

function cart_add(mysqli $conn, int $pid, int $qty): array {
    if ($qty < 1) return cart_fail('Quantity must be a whole number of at least 1.');
    $stock = cart_stock($conn, $pid);
    $have = cart_load($conn)[$pid] ?? 0;
    $new  = $have + $qty;
    if ($new > $stock) return cart_fail($have ? "You already have $have in your cart; only $stock in stock." : "Only $stock in stock.");
    if ($new > $stock) return cart_fail("Only $stock in stock.");
    cart_store($conn, $pid, $new);
    return ['ok' => true, 'msg' => 'Added to cart.'];
}

function cart_update(mysqli $conn, int $pid, int $qty): array {
    $stock = cart_stock($conn, $pid);
    if ($stock === null) return cart_fail('This product is not available.');
    if ($qty < 1 || $qty > $stock) return cart_fail("Quantity must be between 1 and $stock.");
    cart_store($conn, $pid, $qty);
    return ['ok' => true, 'msg' => 'Cart updated.'];
}

function cart_remove(mysqli $conn, int $pid): array {
    if (empty($_SESSION['user_id'])) unset($_SESSION['cart'][$pid]);
    else {
        $cid = member_cart_id($conn);
        $st = $conn->prepare('DELETE FROM cart_items WHERE cart_id = ? AND product_id = ?');
        $st->bind_param('ii', $cid, $pid); $st->execute(); $st->close();
    }
    return ['ok' => true, 'msg' => 'Item removed.'];
}

/** Hand-off to Pair 3: items, subtotal and count. Prices ALWAYS come from the products table. */
function cart_totals(mysqli $conn): array {
    $cart = cart_load($conn);
    if (!$cart) return ['items' => [], 'subtotal' => 0.0, 'count' => 0, 'problems' => []];
    $ids = array_keys($cart);
    $ph  = implode(',', array_fill(0, count($ids), '?'));
    $st  = $conn->prepare("SELECT product_id, product_name, price, image_path, stock, is_active
                           FROM products WHERE product_id IN ($ph) ORDER BY product_name");
    $st->bind_param(str_repeat('i', count($ids)), ...$ids);
    $st->execute();
    $items = []; $subtotal = 0.0; $count = 0; $problems = [];
    foreach ($st->get_result() as $p) {
        $qty = $cart[(int)$p['product_id']];
        $p['quantity']   = $qty;
        $p['line_total'] = round((float)$p['price'] * $qty, 2);
        if (!$p['is_active'] || $qty > (int)$p['stock']) $problems[] = $p['product_name'];
        $subtotal += $p['line_total']; $count += $qty;
        $items[] = $p;
    }
    $st->close();
    return ['items' => $items, 'subtotal' => round($subtotal, 2), 'count' => $count, 'problems' => $problems];
}

function cart_count(mysqli $conn): int { return array_sum(cart_load($conn)); }

/** Called by login.php right after the session is set up for the member. */
function merge_guest_cart(mysqli $conn): void {
    $guest = $_SESSION['cart'] ?? [];
    unset($_SESSION['cart']);
    foreach ($guest as $pid => $qty) {
        $pid   = (int)$pid;
        $stock = cart_stock($conn, $pid);
        if ($stock === null) continue;                          // product no longer available
        $new = min((cart_load($conn)[$pid] ?? 0) + (int)$qty, $stock);   // cap at stock instead of dropping
        if ($new >= 1) cart_store($conn, $pid, $new);
    }
}
