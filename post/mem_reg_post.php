<?php
// ------------------------------
// CONFIG: Database Connection
// ------------------------------
$host = "localhost";
$user = "root";
$pass = "root";
$dbname = "bnbchain";  // change this

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Database failed: " . $conn->connect_error);
}

// ------------------------------
// READ FORM VALUES
// ------------------------------
$sp_uid     = trim($_POST['fldvSpUId']);
$full_name  = trim($_POST['fldvFullName']);
$email      = trim($_POST['fldvEmail']);
$country    = trim($_POST['fldvCountry']);
$mobile     = trim($_POST['fldvMobile']);
$wallet     = trim($_POST['fldvBEPAdrs']);
$password   = trim($_POST['fldvPassword']);   // You MUST add password field in form
$cpassword  = trim($_POST['fldvCPassword']);  // confirm password

// ------------------------------
// BASIC VALIDATION
// ------------------------------
if ($password !== $cpassword) {
    die("<script>alert('Passwords do not match'); window.history.back();</script>");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die("<script>alert('Invalid Email'); window.history.back();</script>");
}

// Check if email already exists
$chk = $conn->query("SELECT id FROM users WHERE email='$email'");
if ($chk->num_rows > 0) {
    die("<script>alert('Email already registered!'); window.history.back();</script>");
}

// ------------------------------
// FIND SPONSOR
// fldvSpUId = sponsor user_code
// ------------------------------
$sponsor_id = NULL;

if ($sp_uid != "") {
    $sqlSponsor = $conn->query("SELECT id FROM users WHERE user_code='$sp_uid'");

    if ($sqlSponsor->num_rows == 0) {
        die("<script>alert('Invalid Sponsor ID'); window.history.back();</script>");
    } else {
        $row = $sqlSponsor->fetch_assoc();
        $sponsor_id = $row['id'];
    }
}

// ------------------------------
// GENERATE USER CODE
// ------------------------------
function generateUserCode($conn) {
    $code = "RF" . rand(100000,999999);

    $check = $conn->query("SELECT id FROM users WHERE user_code='$code'");
    if ($check->num_rows > 0) {
        return generateUserCode($conn); // regenerate if duplicate
    }
    return $code;
}

$user_code = generateUserCode($conn);

// ------------------------------
// PASSWORD HASHING
// ------------------------------
$password_hash = password_hash($password, PASSWORD_BCRYPT);

// ------------------------------
// INSERT INTO DATABASE
// ------------------------------
$stmt = $conn->prepare("
    INSERT INTO users(
        user_code, name, email, country, phone,
        trust_wallet_address, sponsor_id, password_hash
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
");

$stmt->bind_param(
    "ssssssis",
    $user_code,
    $full_name,
    $email,
    $country,
    $mobile,
    $wallet,
    $sponsor_id,
    $password_hash
);

if ($stmt->execute()) {

    echo "<script>
            alert('Registration Successful! Your Member ID: $user_code');
            window.location='login.html';
          </script>";
} else {
    echo "Error: " . $stmt->error;
}

$stmt->close();
$conn->close();

?>
