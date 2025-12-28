<?php
session_start();
// If admin impersonating, do not destroy entire session — optionally handle separately
if (isset($_SESSION['admin_switched']) && $_SESSION['admin_switched'] === true) {
    // If impersonating, clear only user-specific keys and return to admin
    unset($_SESSION['user_code']);
    unset($_SESSION['admin_switched']);
    header('Location: ' . (isset($_SESSION['admin_return']) ? $_SESSION['admin_return'] : 'admin_dashboard_simple.php'));
    exit;
} else {
    session_unset();
    session_destroy();
    header('Location: ../login.php'); // adjust to your login page
    exit;
}
