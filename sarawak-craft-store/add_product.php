<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth_check.php';
require_once __DIR__ . '/config/validation.php';
require_once __DIR__ . '/config/audit_log.php';

// Only administrators can access this page.
require_role('admin');

// Generate CSRF token.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Retrieve categories.
$categories = $conn->query(
    "SELECT category_id, category_name
     FROM categories
     ORDER BY category_name"
);

if (!$categories) {
    die('Unable to retrieve categories.');
}

// Initialise form values.
$errors = [];

$values = [
    'category_id' => '',
    'product_name' => '',
    'description' => '',
    'price' => '',
    'stock' => '0',
    'image_path' => ''
];

// Process form submission.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validate CSRF token.
    if (
        empty($_SESSION['csrf_token']) ||
        !hash_equals(
            $_SESSION['csrf_token'],
            $_POST['csrf_token'] ?? ''
        )
    ) {
        http_response_code(400);
        exit('Invalid request token. Refresh the page and try again.');
    }

    // Retrieve submitted values.
    foreach ($values as $key => $default) {
        $values[$key] = trim(
            (string)($_POST[$key] ?? $default)
        );
    }

    // Validate category.
    if (
        filter_var(
            $values['category_id'],
            FILTER_VALIDATE_INT
        ) === false ||
        (int)$values['category_id'] < 1
    ) {

        $errors[] = 'Please select a valid category.';

    } else {

        $categoryId = (int)$values['category_id'];

        $check = $conn->prepare(
            'SELECT category_id
             FROM categories
             WHERE category_id = ?'
        );

        $check->bind_param('i', $categoryId);
        $check->execute();

        if (!$check->get_result()->fetch_assoc()) {
            $errors[] = 'The selected category does not exist.';
        }

        $check->close();
    }

    // Validate product name.
    $validation = validate_product_name(
        $values['product_name']
    );

    if ($validation !== true) {
        $errors[] = $validation;
    }

    // Validate description.
    $validation = validate_product_description(
        $values['description']
    );

    if ($validation !== true) {
        $errors[] = $validation;
    }

    // Validate price.
    $validation = validate_product_price(
        $values['price']
    );

    if ($validation !== true) {
        $errors[] = $validation;
    }

    // Validate stock.
    $validation = validate_product_stock(
        $values['stock']
    );

    if ($validation !== true) {
        $errors[] = $validation;
    }

    // Validate image path.
    if (
        $values['image_path'] === '' ||
        strlen($values['image_path']) > 255
    ) {
        $errors[] = 'Image path is required and must not exceed 255 characters.';
    }

    // Insert product if there are no validation errors.
    if (empty($errors)) {

        $categoryId = (int)$values['category_id'];
        $price = (float)$values['price'];
        $stock = (int)$values['stock'];

        $stmt = $conn->prepare(
            "INSERT INTO products
            (
                category_id,
                product_name,
                description,
                price,
                stock,
                image_path
            )
            VALUES (?, ?, ?, ?, ?, ?)"
        );

        if (!$stmt) {
            die('Unable to prepare product creation.');
        }

        $stmt->bind_param(
            'issdis',
            $categoryId,
            $values['product_name'],
            $values['description'],
            $price,
            $stock,
            $values['image_path']
        );

        if ($stmt->execute()) {

            // Retrieve newly created product ID.
            $productId = (int)$stmt->insert_id;

            // Prepare audit log data.
            $newValue = json_encode(
                [
                    'category_id' => $categoryId,
                    'product_name' => $values['product_name'],
                    'description' => $values['description'],
                    'price' => $price,
                    'stock' => $stock,
                    'image_path' => $values['image_path']
                ],
                JSON_UNESCAPED_UNICODE
            );

            // Record administrative activity.
            record_audit_log(
                $conn,
                'CREATE',
                'product',
                $productId,
                null,
                $newValue
            );

            $stmt->close();

            // Redirect after successful insertion.
            header(
                'Location: manage_products.php?message=' .
                urlencode('Product added successfully.')
            );

            exit;

        } else {

            $errors[] = 'Unable to save the product. Please try again.';

            $stmt->close();
        }
    }
}

// Escape output.
function e($value): string {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Add Product - Sarawak Craft Store</title>

<style>

body {
    font-family: Arial, sans-serif;
    background: #f5f5f5;
    margin: 30px;
    color: #222;
}

.box {
    max-width: 850px;
    margin: auto;
    background: #fff;
    padding: 30px;
    border-radius: 10px;
}

h1 {
    margin-top: 0;
}

label {
    display: block;
    margin-top: 16px;
    font-weight: bold;
}

input,
textarea,
select {
    width: 100%;
    padding: 12px;
    margin-top: 7px;
    box-sizing: border-box;
    border: 1px solid #ccc;
    border-radius: 4px;
    font-size: 15px;
}

textarea {
    resize: vertical;
}

button,
.button {
    display: inline-block;
    margin-top: 20px;
    padding: 11px 18px;
    background: #176b45;
    color: white;
    border: none;
    border-radius: 5px;
    text-decoration: none;
    cursor: pointer;
    font-size: 15px;
}

button:hover,
.button:hover {
    background: #125536;
}

.errors {
    background: #fdeaea;
    color: #8a1f1f;
    padding: 12px 20px;
    border-radius: 5px;
    margin-top: 15px;
}

</style>

</head>

<body>

<div class="box">

    <h1>Add Product</h1>

    <p>
        <a class="button" href="manage_products.php">
            Back to Product Management
        </a>
    </p>

    <!-- Display validation errors -->
    <?php if (!empty($errors)): ?>

        <div class="errors">

            <strong>Please correct the following errors:</strong>

            <ul>

                <?php foreach ($errors as $error): ?>

                    <li><?= e($error) ?></li>

                <?php endforeach; ?>

            </ul>

        </div>

    <?php endif; ?>

    <!-- Add Product Form -->
    <form method="POST" action="">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= e($_SESSION['csrf_token']) ?>"
        >

        <label>Category</label>

        <select name="category_id" required>

            <option value="">Select category</option>

            <?php while ($cat = $categories->fetch_assoc()): ?>

                <option
                    value="<?= (int)$cat['category_id'] ?>"
                    <?= (string)$values['category_id'] ===
                        (string)$cat['category_id']
                        ? 'selected'
                        : '' ?>
                >

                    <?= e($cat['category_name']) ?>

                </option>

            <?php endwhile; ?>

        </select>

        <label>Product Name</label>

        <input
            type="text"
            name="product_name"
            maxlength="100"
            required
            value="<?= e($values['product_name']) ?>"
            placeholder="Enter product name"
        >

        <label>Description</label>

        <textarea
            name="description"
            maxlength="1000"
            rows="5"
            required
            placeholder="Enter product description"
        ><?= e($values['description']) ?></textarea>

        <label>Price (RM)</label>

        <input
            type="number"
            name="price"
            min="0.01"
            max="99999.99"
            step="0.01"
            required
            value="<?= e($values['price']) ?>"
            placeholder="Enter product price"
        >

        <label>Stock</label>

        <input
            type="number"
            name="stock"
            min="0"
            max="9999"
            step="1"
            required
            value="<?= e($values['stock']) ?>"
        >

        <label>Image Path</label>

        <input
            type="text"
            name="image_path"
            maxlength="255"
            required
            value="<?= e($values['image_path']) ?>"
            placeholder="e.g. uploads/product-name.jpg"
        >

        <button type="submit">
            Save Product
        </button>

    </form>

</div>

</body>
</html>