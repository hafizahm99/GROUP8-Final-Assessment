
<?php
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/auth_check.php";
require_role('admin');   // demo pages are admin-only

echo "<h1>Database SQL Query Testing</h1>";
echo "<h2>Test 5: Product Pagination</h2>";

$limit = 5;
$page = 1;
$offset = ($page - 1) * $limit;

$sql = "SELECT product_name, price
        FROM products
        ORDER BY product_name ASC
        LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $limit, $offset);
$stmt->execute();

$result = $stmt->get_result();

echo "<p>Page 1 - Showing 5 products per page.</p>";
echo "<table border='1' cellpadding='8'>";
echo "<tr><th>Product</th><th>Price</th></tr>";

while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($row['product_name']) . "</td>";
    echo "<td>RM " . number_format($row['price'], 2) . "</td>";
    echo "</tr>";
}

echo "</table>";

$stmt->close();
?>
