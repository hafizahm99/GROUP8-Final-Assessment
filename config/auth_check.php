<?php
require_once __DIR__ . '/init.php';      // starts the secure session

function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . u('/auth/login.php'));
        exit();
    }
}

// Server-side permission check: hiding a link is not access control.
function require_role($required_role) {
    require_login();
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== $required_role) {
        http_response_code(403);
        exit('403 Forbidden - You do not have permission to access this page.');
    }
}

function is_admin()  { return isset($_SESSION['user_id'], $_SESSION['role']) && $_SESSION['role'] === 'admin'; }
function is_member() { return isset($_SESSION['user_id'], $_SESSION['role']) && $_SESSION['role'] === 'member'; }
