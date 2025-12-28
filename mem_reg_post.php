<?php
// mem_reg_post.php — FINAL FIXED VERSION (PASSWORD ISSUE SOLVED)

session_start();
header('Content-Type: text/html; charset=utf-8');

/* ------------------ helper ------------------ */
function clean($data) {
    if ($data === null) return '';
    return htmlspecialchars(trim(strip_tags($data)), ENT_QUOTES, 'UTF-8');
}

/* ------------------ DB connection ------------------ */
require_once __DIR__ . '/include/db.php';

/* only POST */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit("Method not allowed");
}

/* ------------------ INPUT (FORM MATCH) ------------------ */
$sponsor_code = clean($_POST['fldvSpUId'] ?? '');
$full_name    = clean($_POST['fldvFullName'] ?? '');
$email        = clean($_POST['fldvEmail'] ?? '');
$country      = clean($_POST['fldvCountry'] ?? '');

/* PASSWORD — FIXED */
$password  = trim((string)($_POST['fldvPassword'] ?? ''));
$cpassword = trim((string)($_POST['fldvCPassword'] ?? ''));

/* ------------------ VALIDATION ------------------ */
$errors = [];

if ($sponsor_code === '') $errors[] = "Sponsor ID is required.";
if ($full_name === '')    $errors[] = "Full name is required.";
if ($email === '')        $errors[] = "Email is required.";
if ($country === '')      $errors[] = "Country is required.";
if ($password === '')     $errors[] = "Password is required.";

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Invalid email format.";
}

if (strlen($password) < 6) {
    $errors[] = "Password must be at least 6 characters.";
}

/* 🔥 SAFE PASSWORD COMPARISON */
if (strcmp($password, $cpassword) !== 0) {
    $errors[] = "Passwords do not match.";
}

if ($errors) {
    echo "<h3>Registration Errors</h3><ul>";
    foreach ($errors as $e) echo "<li>{$e}</li>";
    echo "</ul>";
    exit;
}

/* ------------------ SPONSOR CHECK ------------------ */
$stmt = $conn->prepare(
    "SELECT id FROM users WHERE user_code = ? LIMIT 1"
);
$stmt->bind_param("s", $sponsor_code);
$stmt->execute();
$res = $stmt->get_result();
$sponsor = $res->fetch_assoc();
$stmt->close();

if (!$sponsor) {
    exit("<p style='color:red'>Invalid Sponsor ID</p>");
}

$sponsor_id = (int)$sponsor['id'];

/* ------------------ EMAIL UNIQUE ------------------ */
$stmt = $conn->prepare(
    "SELECT id FROM users WHERE email = ? LIMIT 1"
);
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    exit("<p style='color:red'>Email already registered</p>");
}
$stmt->close();

/* ------------------ GENERATE USER CODE ------------------ */
do {
    $user_code = 'U' . rand(10000000, 99999999);
    $chk = $conn->prepare("SELECT id FROM users WHERE user_code = ?");
    $chk->bind_param("s", $user_code);
    $chk->execute();
    $chk->store_result();
} while ($chk->num_rows > 0);
$chk->close();

/* ------------------ INSERT USER ------------------ */
$password_hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare(
    "INSERT INTO users
    (user_code, name, email, country, sponsor_id, password_hash, is_active, created_at)
    VALUES (?, ?, ?, ?, ?, ?, 1, NOW())"
);

$stmt->bind_param(
    "ssssis",
    $user_code,
    $full_name,
    $email,
    $country,
    $sponsor_id,
    $password_hash
);

if (!$stmt->execute()) {
    die("Registration failed: " . $stmt->error);
}
$stmt->close();

/* ------------------ CREATE WALLET ------------------ */
$stmt = $conn->prepare(
    "INSERT INTO wallet_balance (user_code, balance)
     VALUES (?, 0.00)"
);
$stmt->bind_param("s", $user_code);
$stmt->execute();
$stmt->close();

/* ------------------ SESSION ------------------ */
$_SESSION['reg_success']   = true;
$_SESSION['reg_user_code'] = $user_code;
$_SESSION['reg_password']  = $password;

header("Location: registration_done.php");
exit;
