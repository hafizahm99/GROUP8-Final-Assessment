<?php
mysqli_report(MYSQLI_REPORT_OFF);        // handle errors ourselves, never print them

$host = getenv('MYSQLHOST') ?: 'localhost';
$user = getenv('MYSQLUSER') ?: 'root';
$pass = getenv('MYSQLPASSWORD') !== false ? getenv('MYSQLPASSWORD') : '';
$db   = getenv('MYSQLDATABASE') ?: 'sarawak_craft_store';
$port = (int)(getenv('MYSQLPORT') ?: 3306);

$conn = new mysqli($host, $user, $pass, $db, $port);

if ($conn->connect_error) {
    error_log('DB connection failed: ' . $conn->connect_error);
    http_response_code(500);
    die('Service temporarily unavailable.');
}
$conn->set_charset('utf8mb4');
