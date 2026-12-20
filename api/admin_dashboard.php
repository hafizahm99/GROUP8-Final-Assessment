<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../config/auth_check.php';

if (function_exists('require_admin')) {
    require_admin();
} else {
    $role = $_SESSION['role'] ?? ($_SESSION['user']['role'] ?? '');
    if ($role !== 'admin') {
        http_response_code(403);
        exit('Admin access required.');
    }
}
?>
