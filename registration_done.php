<?php
session_start();
require_once __DIR__ . '/include/db.php';

/* Stop direct access */
if (!isset($_SESSION['reg_success'], $_SESSION['reg_user_code'], $_SESSION['reg_password'])) {
    header("Location: register.html");
    exit;
}

$user_code = $_SESSION['reg_user_code'];
$password  = $_SESSION['reg_password'];

/* Fetch email & created_at from database */
$stmt = $conn->prepare(
    "SELECT email, created_at 
     FROM users 
     WHERE user_code = ? 
     LIMIT 1"
);
$stmt->bind_param("s", $user_code);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

$email     = $user['email'] ?? 'N/A';
$datetime  = $user['created_at'] ?? 'N/A';

/* Clear session (one-time view) */
unset(
    $_SESSION['reg_success'],
    $_SESSION['reg_user_code'],
    $_SESSION['reg_password']
);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Registration Done</title>
<style>
body{font-family:Arial;background:#f2f2f2}
.box{width:420px;margin:80px auto;background:#fff;padding:25px;border-radius:6px}
h2{color:green;text-align:center}
.row{margin:15px 0;font-size:16px}
.btn{display:block;background:#007bff;color:#fff;text-align:center;padding:10px;text-decoration:none;border-radius:4px}
.warn{color:red;font-size:13px}
</style>
</head>

<body>
<div class="box">
    <h2>🎉 Registration Successful</h2>

    <div class="row">
        <b>User ID / User Code:</b><br>
        <?= htmlspecialchars($user_code) ?>
    </div>

    <div class="row">
        <b>Password:</b><br>
        <?= htmlspecialchars($password) ?>
    </div>

    <div class="row">
        <b>Email:</b><br>
        <?= htmlspecialchars($email) ?>
    </div>

    <div class="row">
        <b>Registered On:</b><br>
        <?= htmlspecialchars($datetime) ?>
    </div>

    <div class="warn">
        ⚠ Save these details. Password will not be shown again.
    </div>

    <br>
    <a href="login.php" class="btn">Login Now</a>
</div>
</body>
</html>
