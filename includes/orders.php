<?php
// Order helpers shared by my_orders, order_details, receipt and admin_orders.
require_once __DIR__ . '/../config/order_rules.php';
require_once __DIR__ . '/../config/audit_log.php';
require_once __DIR__ . '/order_mail.php';

function order_result(bool $ok, string $msg): array { return ['ok' => $ok, 'msg' => $msg]; }

/** One order with customer + payment. Pass $userId to restrict it to that member's own orders. */
function order_load(mysqli $conn, int $orderId, ?int $userId = null): ?array {
    $sql = 'SELECT o.order_id, o.user_id, o.order_number, o.order_status, o.delivery_address, o.subtotal, o.total_amount,
                   o.created_at, o.updated_at, u.full_name, u.email, u.contact_number,
                   p.payment_reference, p.payment_method, p.payment_status, p.paid_at
            FROM orders o JOIN users u ON u.user_id = o.user_id
            LEFT JOIN payments p ON p.order_id = o.order_id
            WHERE o.order_id = ?' . ($userId !== null ? ' AND o.user_id = ?' : '');
    $st = $conn->prepare($sql);
    if ($userId !== null) $st->bind_param('ii', $orderId, $userId); else $st->bind_param('i', $orderId);
    $st->execute();
    $row = $st->get_result()->fetch_assoc(); $st->close();
    return $row ?: null;
}

function order_items_load(mysqli $conn, int $orderId): array {
    $st = $conn->prepare('SELECT product_id, product_name_snapshot, unit_price, quantity, line_total
                          FROM order_items WHERE order_id = ? ORDER BY order_item_id');
    $st->bind_param('i', $orderId); $st->execute();
    $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC); $st->close();
    return $rows;
}

function order_badge(string $status): string {
    $c = ['Pending Payment' => ['#8a6d00', '#fff4cc'], 'Confirmed' => ['#0b5394', '#e1efff'],
          'Processing' => ['#6a3d9a', '#efe5fa'], 'Completed' => ['#176b45', '#e1f5e9'],
          'Cancelled' => ['#b52f35', '#fbe4e5'], 'Failed' => ['#7a1f23', '#f5d0d2']][$status] ?? ['#333', '#eee'];
    return '<span style="display:inline-block;padding:2px 10px;border-radius:12px;font-size:.9em;font-weight:bold;color:'
         . $c[0] . ';background:' . $c[1] . '">' . e($status) . '</span>';
}

function order_date(?string $ts): string { return $ts ? date('d M Y, H:i', strtotime($ts)) : '-'; }

/**
 * Move an order to a new status. One transaction: lock the order, re-check the transition on the
 * locked row (so two admins cannot both win), update payment/stock, write the audit row, commit.
 * Admin-only: record_audit_log() refuses non-admin sessions, which rolls the change back.
 */
function order_change_status(mysqli $conn, int $orderId, string $new): array {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    if (!in_array($new, ORDER_STATUSES, true)) return order_result(false, 'Unknown order status.');

    try {
        $conn->begin_transaction();

        $st = $conn->prepare('SELECT order_status FROM orders WHERE order_id = ? FOR UPDATE');
        $st->bind_param('i', $orderId); $st->execute();
        $row = $st->get_result()->fetch_assoc(); $st->close();
        if (!$row) { $conn->rollback(); return order_result(false, 'Order not found.'); }

        $old = $row['order_status'];
        if ($old === $new) { $conn->rollback(); return order_result(false, "The order is already $new."); }
        if (!can_transition($old, $new)) {                       // invalid-transition handling
            $conn->rollback();
            $allowed = ORDER_TRANSITIONS[$old] ?? [];
            return order_result(false, "Invalid status change: $old to $new is not allowed. "
                . ($allowed ? 'Allowed next status: ' . implode(', ', $allowed) . '.' : "$old is a final status.")); 
        }

        $st = $conn->prepare('UPDATE orders SET order_status = ? WHERE order_id = ?');
        $st->bind_param('si', $new, $orderId); $st->execute(); $st->close();

        if ($new === 'Completed') {                              // COD is collected on delivery
            $st = $conn->prepare("UPDATE payments SET payment_status = 'Successful', paid_at = COALESCE(paid_at, NOW())
                                  WHERE order_id = ? AND payment_status = 'Pending'");
            $st->bind_param('i', $orderId); $st->execute(); $st->close();
        }
        if ($new === 'Cancelled' || $new === 'Failed') {
            $st = $conn->prepare("UPDATE payments SET payment_status = CASE payment_status
                                      WHEN 'Successful' THEN 'Refunded' WHEN 'Pending' THEN 'Failed' ELSE payment_status END
                                  WHERE order_id = ?");
            $st->bind_param('i', $orderId); $st->execute(); $st->close();

            foreach (order_items_load($conn, $orderId) as $it) { // checkout deducted stock, so give it back
                $st = $conn->prepare('UPDATE products SET stock = stock + ? WHERE product_id = ?');
                $q = (int)$it['quantity']; $pid = (int)$it['product_id'];
                $st->bind_param('ii', $q, $pid); $st->execute(); $st->close();
            }
        }

        if (!record_audit_log($conn, 'STATUS_CHANGE', 'order', $orderId, $old, $new))
            throw new RuntimeException('Audit log could not be written.');

        $conn->commit();
    } catch (Throwable $e) {
        try { $conn->rollback(); } catch (Throwable $ignored) {}
        error_log('Order status change failed: ' . $e->getMessage());
        return order_result(false, 'The status could not be updated. Please try again.');
    }

    order_email_notify($conn, $orderId, 'status', $old);
    return order_result(true, "Order status changed from $old to $new.");
}
