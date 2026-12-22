<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth_check.php';

// Only administrators can access this page.
require_role('admin');

// Generate CSRF token if it does not exist.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Retrieve success or error message.
$message = $_GET['message'] ?? '';
$message = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');

// Retrieve only active products.
// Display products in ascending Product ID order.
$sql = "SELECT
            p.product_id,
            p.product_name,
            p.price,
            p.stock,
            p.availability,
            p.is_active,
            c.category_name
        FROM products p
        LEFT JOIN categories c
            ON p.category_id = c.category_id
        WHERE p.is_active = 1
        ORDER BY p.product_id ASC";

$result = $conn->query($sql);

if (!$result) {
    die("Unable to retrieve products.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Product Management</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 30px;
        }

        .container {
            max-width: 1400px;
            margin: auto;
            background-color: white;
            padding: 30px;
            border-radius: 8px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
        }

        h1 {
            margin: 0;
            font-size: 36px;
            color: #222;
        }

        .add-button {
            background-color: #176b45;
            color: white;
            padding: 12px 18px;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
        }

        .add-button:hover {
            background-color: #105437;
        }

        .header-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.back-button {
    background-color: #6c757d;
    color: white;
    padding: 12px 18px;
    text-decoration: none;
    border-radius: 6px;
    font-weight: bold;
}

.back-button:hover {
    background-color: #545b62;
}

        .user-info {
            color: #666;
            font-size: 18px;
            margin-bottom: 20px;
        }

        .message {
            background-color: #e8f5e9;
            color: #256b35;
            padding: 14px;
            margin-bottom: 25px;
            border-radius: 4px;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        th {
            background-color: #eeeeee;
            padding: 14px;
            text-align: left;
            font-size: 18px;
        }

        td {
            padding: 14px;
            border-bottom: 1px solid #ddd;
            font-size: 17px;
        }

        .status-active {
            font-weight: bold;
            color: #222;
        }

        .edit-button {
            display: inline-block;
            background-color: #2864a5;
            color: white;
            padding: 11px 16px;
            text-decoration: none;
            border-radius: 6px;
            margin-right: 5px;
        }

        .edit-button:hover {
            background-color: #1d4e85;
        }

        .deactivate-button {
            background-color: #b52f35;
            color: white;
            padding: 11px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
        }

        .deactivate-button:hover {
            background-color: #922329;
        }

        .empty-message {
            text-align: center;
            padding: 25px;
            color: #666;
        }

        @media (max-width: 600px) {
            body {
                padding: 10px;
            }

            .container {
                padding: 15px;
            }

            .header {
                align-items: flex-start;
                flex-direction: column;
            }

            h1 {
                font-size: 28px;
            }
        }
    </style>

</head>

<body>

<div class="container">

    <div class="header">

        <h1>Product Management</h1>

        <div class="header-actions">
        <a href="index.php" class="back-button">
            &larr; Back to Store
        </a>
             <a href="admin_orders.php" class="add-button" style="background-color:#2864a5;">
            Manage Orders
        </a>

        <a href="add_product.php" class="add-button">
            + Add Product
        </a>

    </div>
    </div>
    <div class="user-info">
        Signed in as
        <?php echo (int) $_SESSION['user_id']; ?>
        (admin)
    </div>

    <?php if (!empty($message)): ?>

        <div class="message">
            <?php echo $message; ?>
        </div>

    <?php endif; ?>

    <div class="table-wrapper">

        <table>

            <thead>

                <tr>
                    <th>ID</th>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Price (RM)</th>
                    <th>Stock</th>
                    <th>Availability</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>

            </thead>

            <tbody>

                <?php if ($result->num_rows > 0): ?>

                    <?php while ($product = $result->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <?php echo (int) $product['product_id']; ?>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    $product['product_name'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                                ?>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    $product['category_name'] ?? 'Uncategorised',
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                                ?>
                            </td>

                            <td>
                                <?php
                                echo number_format(
                                    (float) $product['price'],
                                    2
                                );
                                ?>
                            </td>

                            <td>
                                <?php echo (int) $product['stock']; ?>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    $product['availability'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                                ?>
                            </td>

                            <td class="status-active">
                                Active
                            </td>

                            <td>

                                <a
                                    href="edit_product.php?id=<?php echo (int) $product['product_id']; ?>"
                                    class="edit-button">
                                    Edit
                                </a>

                                <form
                                    action="delete_product.php"
                                    method="POST"
                                    style="display:inline;"
                                    onsubmit="return confirm('Are you sure you want to deactivate this product?');">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?php
                                        echo htmlspecialchars(
                                            $_SESSION['csrf_token'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        );
                                        ?>">

                                    <input
                                        type="hidden"
                                        name="product_id"
                                        value="<?php echo (int) $product['product_id']; ?>">

                                    <button
                                        type="submit"
                                        class="deactivate-button">
                                        Deactivate
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="empty-message">
                            No active products found.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</body>
</html>

<?php
$result->free();
?>
