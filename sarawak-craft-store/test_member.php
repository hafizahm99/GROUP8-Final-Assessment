
<?php
require_once "config/auth_check.php";

require_role('member');

echo "<h1>Member Access Granted!</h1>";
echo "<p>Welcome, " .
    htmlspecialchars($_SESSION['full_name'], ENT_QUOTES, 'UTF-8') .
    "</p>";
echo "<p>Your role: member</p>";
?>
