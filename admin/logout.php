<?php
session_start();

/* Admin session destroy */
unset($_SESSION['admin']);
session_destroy();

/* Redirect to admin login */
header("Location: login.php");
exit;
