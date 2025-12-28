<?php
session_start();

// Must add your own admin-auth check here
// if (!isset($_SESSION['is_admin'])) { die("Access denied"); }

$uid = isset($_GET['uid']) ? (int)$_GET['uid'] : 0;
if ($uid <= 0) {
    die("Invalid user ID");
}

// Generate secure token
$token = md5(uniqid(mt_rand(), true));

// Store token + uid in admin session
$_SESSION['admin_user_switch_'.$token] = $uid;

// Redirect to user dashboard with token
header("Location: ../user/user_dashboard.php?auth_key=".$token);
exit;
