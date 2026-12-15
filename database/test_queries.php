<?php
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/auth_check.php";
require_role('admin');   // demo pages are admin-only

// HTML Header
echo '<!DOCTYPE html>
<html>
<head>
    <title>Database SQL Query Testing</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f4f4;
            padding: 30px;
        }

        .container {
            max-width: 1000px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
        }

        table {
            border-collapse: collapse;
            width: 100%;
            margin-bottom: 30px;
        }

        th, td {
            border: 1px solid #ccc;
            padding: 10px;
            text-align: left;
        }

        th {
            background: #e8e8e8;
        }

        h2 {
            margin-top: 35px;
        }
    </style>
</head>
<body>
<div class="container">';

echo "<h1>Database SQL Query Testing</h1>";

// ==========================================
// TEST 1: Product Listing with Category JOIN
// ==========================================

echo "<h2>Test 1: Product Listing with Category JOIN</h2>";

$sql = "SELECT
            p.product_name,
            c.category_name,
            p.price,
            p.stock
        FROM products p
        INNER JOIN categories c
            ON p.category_id = c.category_id
        ORDER BY c.category_name ASC, p.product_name ASC";

$result = $conn->query($sql);

echo "<table>
        <tr>
            <th>Product</th>
            <th>Category</th>
            <th>Price</th>
            <th>Stock</th>
        </tr>";

while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($row['product_name']) . "</td>";
    echo "<td>" . htmlspecialchars($row['category_name']) . "</td>";
    echo "<td>RM " . number_format($row['price'], 2) . "</td>";
    echo "<td>" . (int)$row['stock'] . "</td>";
    echo "</tr>";
}

echo "</table>";


// ==========================================
// TEST 2: Number of Products in Each Category
// ==========================================

echo "<h2>Test 2: Number of Products in Each Category</h2>";

$sql = "SELECT
            c.category_name,
            COUNT(p.product_id) AS total_products
        FROM categories c
        LEFT JOIN products p
            ON c.category_id = p.category_id
        GROUP BY c.category_id, c.category_name
        ORDER BY c.category_name ASC";

$result = $conn->query($sql);

echo "<table>
        <tr>
            <th>Category</th>
            <th>Total Products</th>
        </tr>";

while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($row['category_name']) . "</td>";
    echo "<td>" . (int)$row['total_products'] . "</td>";
    echo "</tr>";
}

echo "</table>";


// ==========================================
// TEST 3: Product Price Analysis
// ==========================================

echo "<h2>Test 3: Product Price Analysis</h2>";

$sql = "SELECT
            MIN(price) AS lowest_price,
            MAX(price) AS highest_price,
            AVG(price) AS average_price,
            COUNT(*) AS total_products
        FROM products";

$result = $conn->query($sql);
$row = $result->fetch_assoc();

echo "<table>
        <tr>
            <th>Metric</th>
            <th>Value</th>
        </tr>";

echo "<tr>
        <td>Lowest Price</td>
        <td>RM " . number_format($row['lowest_price'], 2) . "</td>
      </tr>";

echo "<tr>
        <td>Highest Price</td>
        <td>RM " . number_format($row['highest_price'], 2) . "</td>
      </tr>";

echo "<tr>
        <td>Average Price</td>
        <td>RM " . number_format($row['average_price'], 2) . "</td>
      </tr>";

echo "<tr>
        <td>Total Products</td>
        <td>" . (int)$row['total_products'] . "</td>
      </tr>";

echo "</table>";


// ==========================================
// TEST 4: Product Filtering and Sorting
// ==========================================

echo "<h2>Test 4: Product Filtering and Sorting</h2>";

echo "<p>Showing products priced above RM100, sorted by lowest price first.</p>";

$sql = "SELECT product_name, price, stock
        FROM products
        WHERE price > ?
        ORDER BY price ASC";

$stmt = $conn->prepare($sql);

$minimum_price = 100;

$stmt->bind_param("d", $minimum_price);
$stmt->execute();

$result = $stmt->get_result();

echo "<table>
        <tr>
            <th>Product</th>
            <th>Price</th>
            <th>Stock</th>
        </tr>";

while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($row['product_name']) . "</td>";
    echo "<td>RM " . number_format($row['price'], 2) . "</td>";
    echo "<td>" . (int)$row['stock'] . "</td>";
    echo "</tr>";
}

echo "</table>";

$stmt->close();


// ==========================================
// TEST 5: Product Pagination
// ==========================================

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

echo "<p>Page " . $page . " - Showing 5 products per page.</p>";

echo "<table>
        <tr>
            <th>Product</th>
            <th>Price</th>
        </tr>";

while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($row['product_name']) . "</td>";
    echo "<td>RM " . number_format($row['price'], 2) . "</td>";
    echo "</tr>";
}

echo "</table>";

$stmt->close();

// ==========================================
// TEST 6: Calculated Values (stock value per category)
// ==========================================

echo "<h2>Test 6: Calculated Values - Stock Value per Category</h2>";

$sql = "SELECT
            c.category_name,
            COUNT(p.product_id) AS products,
            SUM(p.stock) AS units_in_stock,
            SUM(p.price * p.stock) AS stock_value,
            ROUND(SUM(p.price * p.stock) / NULLIF(SUM(p.stock), 0), 2) AS avg_price_per_unit
        FROM categories c
        JOIN products p ON p.category_id = c.category_id
        WHERE p.is_active = 1
        GROUP BY c.category_id, c.category_name
        HAVING units_in_stock > 0
        ORDER BY stock_value DESC";

$result = $conn->query($sql);

echo "<table>
        <tr>
            <th>Category</th>
            <th>Products</th>
            <th>Units in stock</th>
            <th>Stock value (price x stock)</th>
            <th>Average price per unit</th>
        </tr>";

while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($row['category_name']) . "</td>";
    echo "<td>" . (int)$row['products'] . "</td>";
    echo "<td>" . (int)$row['units_in_stock'] . "</td>";
    echo "<td>RM " . number_format($row['stock_value'], 2) . "</td>";
    echo "<td>RM " . number_format($row['avg_price_per_unit'], 2) . "</td>";
    echo "</tr>";
}

echo "</table>";

echo '</div>
</body>
</html>';

$conn->close();
?>