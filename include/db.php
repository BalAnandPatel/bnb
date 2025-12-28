<?php
// db.php - common database connection

$DB_HOST = 'localhost';
$DB_NAME = 'bnbchain';
$DB_USER = 'root';
$DB_PASS = ''; // set password if any

// mysqli connection
$mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

if ($mysqli->connect_errno) {
    http_response_code(500);
    die("Database connection failed");
}

// charset
$mysqli->set_charset('utf8mb4');

// -------------------- IMPORTANT --------------------
// alias connection for old/new files
$conn = $mysqli;
//session_start();
// --------------------------------------------------
