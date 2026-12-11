
<?php

/**
 * Record an administrative action in the audit_logs table.
 *
 * @return bool True if recorded successfully, otherwise false.
 */

function record_audit_log(
    mysqli $conn,
    string $action_type,
    string $entity_type,
    int $entity_id,
    ?string $old_value = null,
    ?string $new_value = null
): bool {

    // Start session if it has not started.
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Only authenticated administrators can create audit records.
    if (
        !isset($_SESSION['user_id']) ||
        !isset($_SESSION['role']) ||
        $_SESSION['role'] !== 'admin'
    ) {
        return false;
    }

    $admin_user_id = (int) $_SESSION['user_id'];
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;

    // Insert audit record using a prepared statement.
    $sql = "INSERT INTO audit_logs
            (admin_user_id, action_type, entity_type, entity_id,
             old_value, new_value, ip_address)
            VALUES (?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        return false;
    }

    $stmt->bind_param(
        "ississs",
        $admin_user_id,
        $action_type,
        $entity_type,
        $entity_id,
        $old_value,
        $new_value,
        $ip_address
    );

    $success = $stmt->execute();

    $stmt->close();

    return $success;
}

?>
