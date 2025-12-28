<?php
// end_impersonation.php - used when admin impersonated a user and wants to stop
session_start();
// remove impersonation state and user_code, return to admin return url
unset($_SESSION['admin_switched']);
unset($_SESSION['user_code']);
$dest = isset($_SESSION['admin_return']) ? $_SESSION['admin_return'] : 'admin_dashboard_simple.php';
unset($_SESSION['admin_return']);
header('Location: ' . $dest);
exit;
