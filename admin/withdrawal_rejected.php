<?php
// withdrawal_rejected.php

require_once __DIR__ . '/admin_header.php'; // or config file where $conn exists
session_start();

if (!isset($_GET['id'])) {
    header("Location: withdrawals_pending.php");
    exit;
}

$id = (int)$_GET['id'];

// Ensure withdrawal exists and is pending
$res = mysqli_query($conn, "
    SELECT id FROM withdrawals 
    WHERE id=$id AND status='pending'
");

if (mysqli_num_rows($res) === 0) {
    header("Location: withdrawals_pending.php?error=invalid");
    exit;
}

// Reject withdrawal
mysqli_query($conn, "
    UPDATE withdrawals 
    SET status='rejected'
    WHERE id=$id
");

// Redirect back to pending list
header("Location: withdrawals_pending.php?success=rejected");
exit;
