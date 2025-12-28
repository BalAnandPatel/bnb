<?php
session_start();
include("../include/db.php");

/* ===== REDIRECT IF ALREADY LOGGED IN ===== */
if (!empty($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";

/* ================= HANDLE LOGIN ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = "All fields are required";
    } else {

        $stmt = $conn->prepare(
            "SELECT id, username, password_hash
             FROM admins
             WHERE username = ?
             LIMIT 1"
        );
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows === 1) {

            $admin = $result->fetch_assoc();
//print_r($admin);
            if (!empty($admin['password_hash']) &&
                password_verify($password, $admin['password_hash'])) {

                // 🔐 Secure session
                session_regenerate_id(true);

                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];

                // ✅ REDIRECT TO DASHBOARD
                header("Location: dashboard.php");
                exit;

            } else {
                $error = "Invalid username or password";
            }

        } else {
            $error = "Invalid username or password";
        }

        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Login</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<style>
body{
    margin:0;
    height:100vh;
    display:flex;
    align-items:center;
    justify-content:center;
    background:linear-gradient(135deg,#020617,#0f172a);
    font-family:Segoe UI, Arial, sans-serif;
}
.login-box{
    width:360px;
    background:#ffffff;
    padding:25px;
    border-radius:10px;
    box-shadow:0 15px 40px rgba(0,0,0,.3);
}
.login-box h2{
    text-align:center;
    margin-bottom:20px;
    color:#0f172a;
}
.input-group{
    margin-bottom:15px;
}
.input-group label{
    display:block;
    font-size:14px;
    margin-bottom:5px;
    color:#333;
}
.input-group input{
    width:100%;
    padding:10px;
    border:1px solid #ddd;
    border-radius:5px;
    font-size:14px;
}
.btn{
    width:100%;
    padding:12px;
    background:#2563eb;
    color:#fff;
    border:none;
    border-radius:6px;
    font-size:15px;
    cursor:pointer;
}
.btn:hover{
    background:#1d4ed8;
}
.error{
    background:#fee2e2;
    color:#991b1b;
    padding:8px;
    border-radius:5px;
    margin-bottom:15px;
    font-size:13px;
    text-align:center;
}
</style>
</head>

<body>

<div class="login-box">
    <h2>Admin Login</h2>

    <?php if ($error !== ""): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post" autocomplete="off">
        <div class="input-group">
            <label>Username</label>
            <input type="text" name="username" required autofocus>
        </div>

        <div class="input-group">
            <label>Password</label>
            <input type="password" name="password" required>
        </div>

        <button type="submit" name="login" class="btn">Login</button>
    </form>
</div>

</body>
</html>
