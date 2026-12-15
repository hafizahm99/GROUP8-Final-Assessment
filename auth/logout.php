<?php
require_once __DIR__ . '/../config/init.php';

// POST + CSRF token, so another website cannot log a member out
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid()) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    header('Location: ' . u('/auth/login.php?logout=1')); exit;
}
header('Location: ' . u('/')); exit;
