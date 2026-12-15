<?php
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth_check.php';
require_once __DIR__ . '/../config/validation.php';
require_once __DIR__ . '/../includes/cart.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $error = 'Invalid request. Please refresh the page.';
    } else {
        $email    = normalize_email($_POST['email'] ?? '');       // emails are stored lowercase
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {
            $error = 'Please enter your email and password.';
        } elseif (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) > 64) {
            $error = 'Invalid email or password.';
        } else {
            $stmt = $conn->prepare('SELECT user_id, full_name, email, password_hash, role, account_status
                                    FROM users WHERE email = ? LIMIT 1');
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($user && password_verify($password, $user['password_hash']) && $user['account_status'] === 'active') {
                session_regenerate_id(true);                      // prevents session fixation
                $_SESSION['user_id']   = (int)$user['user_id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email']     = $user['email'];
                $_SESSION['role']      = $user['role'];
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                merge_guest_cart($conn);

                $dest = $_SESSION['after_login'] ?? ($user['role'] === 'admin' ? '/manage_products.php' : '/');
                unset($_SESSION['after_login']);
                header('Location: ' . u($dest)); exit;
            }
            $error = 'Invalid email or password, or account is inactive.';   // generic: no user enumeration
        }
    }
}
$title = 'Login';
require __DIR__ . '/../includes/header.php';
?>
<h1>Login</h1>
<?php if (isset($_GET['registered'])): ?><p class="notice ok">Account created. Please log in.</p><?php endif; ?>
<?php if (isset($_GET['logout'])): ?><p class="notice ok">You have been logged out.</p><?php endif; ?>
<?php if ($error): ?><p class="notice err"><?= e($error) ?></p><?php endif; ?>
<form method="post" class="form">
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <label>Email <input type="email" name="email" required maxlength="100" autocomplete="username"></label>
  <label>Password <input type="password" name="password" required maxlength="64" autocomplete="current-password"></label>
  <button type="submit">Login</button>
</form>
<p>No account? <a href="<?= e(u('/auth/register.php')) ?>">Register</a></p>
<?php require __DIR__ . '/../includes/footer.php'; ?>
