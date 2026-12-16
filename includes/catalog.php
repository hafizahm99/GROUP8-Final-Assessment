<?php
const SORTS = [
    'name_asc'   => 'p.product_name ASC',
    'price_asc'  => 'p.price ASC, p.product_name ASC',
    'price_desc' => 'p.price DESC, p.product_name ASC',
    'newest'     => 'p.created_at DESC, p.product_id DESC',
];

/** One search function used by BOTH products.php and api/search.php, so results always match. */
function search_products(mysqli $conn, array $in): array {
    $where = ['p.is_active = 1', 'p.stock > 0'];       // only available products
    $types = ''; $args = [];

    $q = trim((string)($in['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . addcslashes(mb_substr($q, 0, 100), '%_\\') . '%';
        $where[] = '(p.product_name LIKE ? OR p.description LIKE ?)';
        $types .= 'ss'; array_push($args, $like, $like);
    }
    $cat = (int)($in['category'] ?? 0);
    if ($cat > 0) { $where[] = 'p.category_id = ?'; $types .= 'i'; $args[] = $cat; }

    $min = $in['min'] ?? ''; $max = $in['max'] ?? '';
    if (is_numeric($min) && $min >= 0) { $where[] = 'p.price >= ?'; $types .= 'd'; $args[] = (float)$min; }
    if (is_numeric($min) && is_numeric($max) && (float)$max > 0 && (float)$min > (float)$max) {[$min, $max] = [$max, $min];}  // swap instead of showing an empty page
    if (is_numeric($max) && $max > 0)  { $where[] = 'p.price <= ?'; $types .= 'd'; $args[] = (float)$max; }

    $order    = SORTS[$in['sort'] ?? ''] ?? SORTS['name_asc'];   // whitelist: never raw user input in ORDER BY
    $whereSql = implode(' AND ', $where);

    $st = $conn->prepare("SELECT COUNT(*) FROM products p WHERE $whereSql");
    if ($args) $st->bind_param($types, ...$args);
    $st->execute();
    $total = (int)$st->get_result()->fetch_row()[0];
    $st->close();

    $pages  = max(1, (int)ceil($total / PER_PAGE));
    $page   = min(max(1, (int)($in['page'] ?? 1)), $pages);
    $offset = ($page - 1) * PER_PAGE;
    $limit  = PER_PAGE;

    $st = $conn->prepare(
        "SELECT p.product_id, p.product_name, p.price, p.image_path, p.stock, c.category_name
         FROM products p JOIN categories c ON c.category_id = p.category_id
         WHERE $whereSql ORDER BY $order LIMIT $limit OFFSET $offset");
    if ($args) $st->bind_param($types, ...$args);
    $st->execute();
    $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    $st->close();

    return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
}

function product_img(string $file, string $alt): string {
    return '<img src="' . e(u('/assets/img/products/' . $file)) . '" alt="' . e($alt) . '" loading="lazy" '
         . 'onerror="this.onerror=null;this.src=\'' . e(u('/assets/img/placeholder.svg')) . '\'">';
}

function product_card(array $p): string {
    return '<a class="card" href="' . e(u('/product.php?id=' . (int)$p['product_id'])) . '">'
        . product_img($p['image_path'], $p['product_name'])
        . '<h3>' . e($p['product_name']) . '</h3><p class="muted">' . e($p['category_name']) . '</p>'
        . '<p class="price">RM ' . number_format((float)$p['price'], 2) . '</p></a>';
}
