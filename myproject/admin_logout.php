<?php
session_start();

// Unset all admin-related session variables
unset($_SESSION['admin_id']);
unset($_SESSION['admin_username']);
unset($_SESSION['is_admin']);

// Optionally destroy the whole session
session_destroy();

// Redirect to admin login
header("Location: admin_login.php");
exit;
?>
