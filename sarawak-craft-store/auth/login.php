
<?php

// ========================================
// 1. SECURE SESSION CONFIGURATION
// ========================================

ini_set('session.use_strict_mode', '1');

session_set_cookie_params([
    'httponly' => true,
    'secure' => false, // Set true when using HTTPS
    'samesite' => 'Lax'
]);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ========================================
// 2. DATABASE CONNECTION
// ========================================

require_once __DIR__ . '/../config/database.php';

// ========================================
// 3. GENERATE CSRF TOKEN
// ========================================

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$success = '';

// ========================================
// 4. HANDLE LOGIN FORM
// ========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF token
    $submitted_token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submitted_token) ||
        !hash_equals($_SESSION['csrf_token'], $submitted_token)
    ) {
        $error = 'Invalid request. Please refresh the page.';

    } else {

        // Get user input
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        // ========================================
        // 5. SERVER-SIDE INPUT VALIDATION
        // ========================================

        if ($email === '' || $password === '') {

            $error = 'Please enter your email and password.';

        } elseif (
            strlen($email) > 100 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {

            $error = 'Please enter a valid email address.';

        } elseif (strlen($password) > 64) {

            $error = 'Invalid email or password.';

        } else {

            // ========================================
            // 6. PREPARED STATEMENT
            // ========================================

            $stmt = $conn->prepare(
                "SELECT
                    user_id,
                    full_name,
                    email,
                    password_hash,
                    role,
                    account_status
                 FROM users
                 WHERE email = ?
                 LIMIT 1"
            );

            if (!$stmt) {

                error_log(
                    'Login query preparation failed: ' . $conn->error
                );

                $error = 'Something went wrong. Please try again.';

            } else {

                $stmt->bind_param("s", $email);

                $stmt->execute();

                $result = $stmt->get_result();

                $user = $result->fetch_assoc();

                $stmt->close();

                // ========================================
                // 7. VERIFY PASSWORD AND ACCOUNT STATUS
                // ========================================

                if (
                    $user &&
                    password_verify(
                        $password,
                        $user['password_hash']
                    ) &&
                    $user['account_status'] === 'active'
                ) {

                    // ========================================
                    // 8. REGENERATE SESSION ID
                    // ========================================

                    session_regenerate_id(true);

                    // ========================================
                    // 9. STORE USER SESSION
                    // ========================================

                    $_SESSION['user_id'] = $user['user_id'];

                    $_SESSION['full_name'] = $user['full_name'];

                    $_SESSION['email'] = $user['email'];

                    $_SESSION['role'] = $user['role'];

                    // Generate new CSRF token after login
                    $_SESSION['csrf_token'] =
                        bin2hex(random_bytes(32));

                    $success = 'Login Successful!';

                } else {

                    // Generic error message
                    $error =
                        'Invalid email or password, or account is inactive.';
                }
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Member Login</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f4f4;
            margin: 0;
            padding: 30px;
        }

        .container {
            max-width: 420px;
            margin: 60px auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
        }

        h2 {
            text-align: center;
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 12px;
            margin-top: 7px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        button {
            width: 100%;
            padding: 13px;
            margin-top: 22px;
            background: #176b3a;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }

        button:hover {
            background: #12552e;
        }

        .error {
            color: #b00020;
            text-align: center;
            margin-bottom: 15px;
        }

        .success {
            color: #176b3a;
            text-align: center;
            font-weight: bold;
        }

        .message {
            text-align: center;
            margin-top: 15px;
        }

        a {
            color: #176b3a;
        }

    </style>

</head>

<body>

<div class="container">

    <?php if ($success !== ''): ?>

        <h2>Login Successful!</h2>

        <p class="success">
            Welcome,
            <?= htmlspecialchars(
                $_SESSION['full_name'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>!
        </p>

        <p class="message">
            Your role:
            <strong>
                <?= htmlspecialchars(
                    $_SESSION['role'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </strong>
        </p>

        <p class="message">
            You are now logged in.
        </p>

        <p class="message">
            <a href="logout.php">Logout</a>
        </p>

    <?php else: ?>

        <h2>Member Login</h2>

        <?php if (isset($_GET['registered'])): ?>

            <p class="success">
                Registration successful! Please login.
            </p>

        <?php endif; ?>

        <?php if (isset($_GET['logout'])): ?>

            <p class="success">
                You have logged out successfully.
            </p>

        <?php endif; ?>

        <?php if ($error !== ''): ?>

            <p class="error">
                <?= htmlspecialchars(
                    $error,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </p>

        <?php endif; ?>

        <form method="POST" action="">

            <!-- CSRF Protection -->

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(
                    $_SESSION['csrf_token'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
            >

            <!-- Email -->

            <label for="email">Email</label>

            <input
                type="email"
                id="email"
                name="email"
                maxlength="100"
                required
            >

            <!-- Password -->

            <label for="password">Password</label>

            <input
                type="password"
                id="password"
                name="password"
                maxlength="64"
                required
            >

            <!-- Login Button -->

            <button type="submit">
                Login
            </button>

        </form>

        <p class="message">
            Don't have an account?
            <a href="register.php">Register here</a>
        </p>

    <?php endif; ?>

</div>

</body>
</html>
