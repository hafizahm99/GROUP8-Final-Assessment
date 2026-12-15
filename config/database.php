<?php
mysqli_report(MYSQLI_REPORT_OFF);        // handle errors ourselves, never print them

$host = getenv('DB_HOST') ?: 'localhost';
$username = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$database = getenv('DB_NAME') ?: 'sarawak_craft_store';

$conn = @new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    error_log('DB connection failed: ' . $conn->connect_error);
    http_response_code(500);
    die('Service temporarily unavailable.');
}
$conn->set_charset('utf8mb4');
