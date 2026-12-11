
<?php

// Start session if it has not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check whether user is logged in
function require_login() {

    if (!isset($_SESSION['user_id'])) {
        header("Location: /sarawak-craft-store/auth/login.php");
        exit();
    }
}

// Check user's role
function require_role($required_role) {

    // First, ensure user is logged in
    require_login();

    // Check role permission
    if (
        !isset($_SESSION['role']) ||
        $_SESSION['role'] !== $required_role
    ) {
        http_response_code(403);
        exit("403 Forbidden - You do not have permission to access this page.");
    }
}

// Check whether current user is an admin
function is_admin() {

    return isset($_SESSION['user_id']) &&
           isset($_SESSION['role']) &&
           $_SESSION['role'] === 'admin';
}

// Check whether current user is a member
function is_member() {

    return isset($_SESSION['user_id']) &&
           isset($_SESSION['role']) &&
           $_SESSION['role'] === 'member';
}

?>
