<?php
// Shared start-up: error settings, secure session, small helpers. Loaded by every page.
require_once __DIR__ . '/app.php';

ini_set('display_errors', '0');          // never show errors to visitors
ini_set('log_errors', '1');
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']),   // secure on the HTTPS host, still works on localhost
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if (!function_exists('e')) {
    function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }   // XSS
}
function u(string $path): string { return BASE_URL . $path; }

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function csrf_valid(): bool {
    $t = $_POST['csrf_token'] ?? '';
    return is_string($t) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $t);
}
function csrf_check(): void {
    if (!csrf_valid()) { http_response_code(403); exit('Invalid request. Please go back, refresh the page and try again.'); }
}
function require_admin(bool $json = false): void {
    $role = $_SESSION['role'] ?? ($_SESSION['user']['role'] ?? '');
    if ($role !== 'admin') {
        http_response_code(403);
        if ($json) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'Admin access required.']);
        } else {
            exit('Admin access required.');
        }
        exit;
    }
}

function log_audit(
    mysqli $conn,
    int $admin_user_id,
    string $action_type,
    string $entity_type,
    int $entity_id,
    ?string $old_value = null,
    ?string $new_value = null
): void {
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? null;
    if ($ip !== null && str_contains($ip, ',')) {
        $ip = trim(explode(',', $ip)[0]);
    }

    $stmt = $conn->prepare(
        "INSERT INTO audit_logs
            (admin_user_id, action_type, entity_type, entity_id, old_value, new_value, ip_address)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );

    if ($stmt) {
        $stmt->bind_param(
            'ississs',
            $admin_user_id,
            $action_type,
            $entity_type,
            $entity_id,
            $old_value,
            $new_value,
            $ip
        );
        $stmt->execute();
        $stmt->close();
    }
}
