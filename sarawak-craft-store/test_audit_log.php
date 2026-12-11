
<?php

require_once "config/database.php";
require_once "config/audit_log.php";

// Start session if it has not started.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check admin authentication.
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    exit("Please log in using an admin account first.");
}

// Test audit log function.
$result = record_audit_log(
    $conn,
    "UPDATE",
    "product",
    1,
    "RM100.00",
    "RM120.00"
);

// Display result.
echo $result
    ? "Audit log recorded successfully!"
    : "Failed to record audit log.";

?>