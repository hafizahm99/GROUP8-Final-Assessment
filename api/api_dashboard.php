<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth_check.php';

// Server-side admin check (matches your config/auth_check.php session structure)
if (function_exists('require_admin')) {
    require_admin(true);
} else {
    $role = $_SESSION['role'] ?? ($_SESSION['user']['role'] ?? '');
    if ($role !== 'admin') {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Admin access required.']);
        exit;
    }
}

header('Content-Type: application/json; charset=utf-8');

const ALL_STATUSES    = ['Pending Payment', 'Confirmed', 'Processing', 'Completed', 'Cancelled', 'Failed'];
const PAID_STATUSES   = ['Confirmed', 'Processing', 'Completed'];
const LOW_STOCK_LIMIT = 5;

function fail(int $code, string $message): never
{
    http_response_code($code);
    echo json_encode(['error' => $message]);
    exit;
}

function valid_date(?string $d): ?string
{
    if ($d === null || $d === '') {
        return null;
    }
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    if (!$dt || $dt->format('Y-m-d') !== $d) {
        fail(400, 'Invalid date. Use YYYY-MM-DD.');
    }
    return $d;
}

$type   = $_GET['type'] ?? '';
$from   = valid_date($_GET['from'] ?? null);
$to     = valid_date($_GET['to'] ?? null);
$status = $_GET['status'] ?? '';

if ($from !== null && $to !== null && $from > $to) {
    fail(400, 'The start date must not be after the end date.');
}
if ($status !== '' && !in_array($status, ALL_STATUSES, true)) {
    fail(400, 'Invalid order status.');
}

function date_filter(?string $from, ?string $to): array
{
    $where  = [];
    $types  = '';
    $params = [];
    if ($from !== null) {
        $where[]  = 'o.created_at >= ?';
        $types   .= 's';
        $params[] = $from . ' 00:00:00';
    }
    if ($to !== null) {
        $where[]  = 'o.created_at < DATE_ADD(?, INTERVAL 1 DAY)';
        $types   .= 's';
        $params[] = $to;
    }
    return [$where, $types, $params];
}

function sales_filter(?string $from, ?string $to, string $status): array
{
    [$where, $types, $params] = date_filter($from, $to);
    if ($status !== '') {
        $where[]  = 'o.order_status = ?';
        $types   .= 's';
        $params[] = $status;
    } else {
        $marks = implode(',', array_fill(0, count(PAID_STATUSES), '?'));
        $where[] = "o.order_status IN ($marks)";
        foreach (PAID_STATUSES as $s) {
            $types   .= 's';
            $params[] = $s;
        }
    }
    return [implode(' AND ', $where), $types, $params];
}

function rows(mysqli $conn, string $sql, string $types = '', array $params = []): array
{
    $stmt = $conn->prepare($sql);
    if ($types !== '' && !empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    $data = $res->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $data;
}

try {
    switch ($type) {
        case 'totals':
            [$where, $types, $params] = sales_filter($from, $to, $status);
            $sales = rows(
                $conn,
                "SELECT COALESCE(SUM(o.total_amount), 0) AS total_sales,
                        COUNT(*)                          AS transactions
                 FROM orders o
                 WHERE $where",
                $types,
                $params
            )[0];
            $members  = (int) rows($conn, "SELECT COUNT(*) AS n FROM users WHERE role = 'member'")[0]['n'];
            $products = (int) rows($conn, 'SELECT COUNT(*) AS n FROM products')[0]['n'];
            $low      = (int) rows(
                $conn,
                'SELECT COUNT(*) AS n FROM products WHERE stock <= ?',
                'i',
                [LOW_STOCK_LIMIT]
            )[0]['n'];

            echo json_encode([
                'total_sales'     => (float) $sales['total_sales'],
                'transactions'    => (int) $sales['transactions'],
                'members'         => $members,
                'products'        => $products,
                'low_stock_count' => $low,
            ]);
            break;

        case 'by_category':
            [$where, $types, $params] = sales_filter($from, $to, $status);
            echo json_encode(rows(
                $conn,
                "SELECT c.category_name AS category,
                        SUM(oi.line_total) AS sales
                 FROM orders o
                 JOIN order_items oi ON oi.order_id = o.order_id
                 JOIN products p     ON p.product_id = oi.product_id
                 JOIN categories c   ON c.category_id = p.category_id
                 WHERE $where
                 GROUP BY c.category_id, c.category_name
                 ORDER BY sales DESC",
                $types,
                $params
            ));
            break;

        case 'over_time':
            [$where, $types, $params] = sales_filter($from, $to, $status);
            echo json_encode(rows(
                $conn,
                "SELECT DATE(o.created_at) AS day,
                        SUM(o.total_amount) AS sales,
                        COUNT(*)            AS orders
                 FROM orders o
                 WHERE $where
                 GROUP BY DATE(o.created_at)
                 ORDER BY day ASC",
                $types,
                $params
            ));
            break;

        case 'by_status':
            [$where, $types, $params] = date_filter($from, $to);
            $clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
            echo json_encode(rows(
                $conn,
                "SELECT o.order_status AS status, COUNT(*) AS orders
                 FROM orders o
                 $clause
                 GROUP BY o.order_status
                 ORDER BY orders DESC",
                $types,
                $params
            ));
            break;

        case 'low_stock':
            echo json_encode(rows(
                $conn,
                'SELECT p.product_id, p.product_name AS name, c.category_name AS category, p.stock
                 FROM products p
                 JOIN categories c ON c.category_id = p.category_id
                 WHERE p.stock <= ?
                 ORDER BY p.stock ASC, p.product_name ASC
                 LIMIT 20',
                'i',
                [LOW_STOCK_LIMIT]
            ));
            break;

        default:
            fail(400, 'Unknown report type.');
    }
} catch (Throwable $e) {
    error_log('dashboard api: ' . $e->getMessage());
    fail(500, 'Something went wrong. Please try again.');
}
