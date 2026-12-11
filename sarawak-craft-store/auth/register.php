<?php

session_start();

require_once "../config/database.php";
require_once "../config/validation.php";

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errors = [];

$full_name = "";
$email = "";
$contact_number = "";
$delivery_address = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

  // Verify CSRF token
$submitted_token = $_POST['csrf_token'] ?? '';

if (
    !is_string($submitted_token) ||
    !hash_equals($_SESSION['csrf_token'], $submitted_token)
) {
    $errors[] = "Invalid request. Please refresh the page.";
}

    if (empty($errors)) {

        $full_name = trim($_POST['full_name'] ?? "");
        $email = normalize_email($_POST['email'] ?? "");
        $contact_number = trim($_POST['contact_number'] ?? "");
        $delivery_address = trim($_POST['delivery_address'] ?? "");
        $password = $_POST['password'] ?? "";
        $confirm_password = $_POST['confirm_password'] ?? "";

        // Shared validation
        $validations = [
            validate_full_name($full_name),
            validate_email_address($email),
            validate_mobile_number($contact_number),
            validate_delivery_address($delivery_address),
            validate_password_strength($password),
            validate_password_confirmation($password, $confirm_password)
        ];

        foreach ($validations as $validation) {
            if ($validation !== true) {
                $errors[] = $validation;
            }
        }
    }

    // Check duplicate email
    if (empty($errors)) {

        $stmt = $conn->prepare(
            "SELECT user_id FROM users WHERE email = ? LIMIT 1"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $errors[] = "This email is already registered.";
        }

        $stmt->close();
    }

    // Register user
    if (empty($errors)) {

        $password_hash = password_hash($password, PASSWORD_BCRYPT);

        try {

            $conn->begin_transaction();

            $stmt = $conn->prepare(
                "INSERT INTO users
                (full_name, email, contact_number, delivery_address, password_hash, role)
                VALUES (?, ?, ?, ?, ?, 'member')"
            );

            $stmt->bind_param(
                "sssss",
                $full_name,
                $email,
                $contact_number,
                $delivery_address,
                $password_hash
            );

            $stmt->execute();

            $user_id = $conn->insert_id;
            $stmt->close();

            // Automatically create an empty cart
            $stmt = $conn->prepare(
                "INSERT INTO carts (user_id) VALUES (?)"
            );

            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $stmt->close();

            $conn->commit();

            // Regenerate CSRF token
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            header("Location: login.php?registered=1");
            exit();

        } catch (Throwable $e) {

            $conn->rollback();

            // Log technical error without exposing details to users
            error_log("Registration error: " . $e->getMessage());

            $errors[] = "Registration failed. Please try again.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Member Registration</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f4f4;
            padding: 30px;
        }

        .container {
            max-width: 450px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
        }

        input, textarea, button {
            width: 100%;
            padding: 11px;
            margin: 8px 0 15px;
            box-sizing: border-box;
        }

        button {
            background: #28734b;
            color: white;
            border: none;
            cursor: pointer;
        }

        .error {
            color: #b00020;
        }

        .success {
            color: #28734b;
        }
    </style>

</head>

<body>

<div class="container">

    <h2>Create Member Account</h2>

    <?php foreach ($errors as $error): ?>

        <p class="error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </p>

    <?php endforeach; ?>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <label>Full Name</label>

        <input
            type="text"
            name="full_name"
            value="<?= htmlspecialchars($full_name, ENT_QUOTES, 'UTF-8') ?>"
            minlength="3"
            maxlength="100"
            required
        >

        <label>Email</label>

        <input
            type="email"
            name="email"
            value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
            maxlength="100"
            required
        >

        <label>Contact Number</label>

        <input
            type="text"
            name="contact_number"
            value="<?= htmlspecialchars($contact_number, ENT_QUOTES, 'UTF-8') ?>"
            placeholder="0123456789"
            required
        >

        <label>Delivery Address</label>

        <textarea
            name="delivery_address"
            minlength="10"
            maxlength="200"
            required
        ><?= htmlspecialchars($delivery_address, ENT_QUOTES, 'UTF-8') ?></textarea>

        <label>Password</label>

        <input
            type="password"
            name="password"
            minlength="10"
            maxlength="64"
            required
        >

        <label>Confirm Password</label>

        <input
            type="password"
            name="confirm_password"
            minlength="10"
            maxlength="64"
            required
        >

        <button type="submit">Register</button>

    </form>

    <p>
        Already have an account?
        <a href="login.php">Login here</a>
    </p>

</div>

</body>
</html>