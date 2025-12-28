<?php
// ================= SESSION START =================
session_start();

// ================= DB =================
include("include/db.php");

$error = "";

/* Already logged in */
if (isset($_SESSION['user_code'])) {
    header("Location: user/user_dashboard.php");
    exit;
}

// ================= HANDLE LOGIN =================
if (isset($_POST['Login'])) {

    $userCode = trim($_POST['fldvUserId'] ?? '');
    $password = trim($_POST['fldvPass'] ?? '');

    if ($userCode === "" || $password === "") {
        $error = "All fields are required";
    } else {

        $stmt = $conn->prepare(
            "SELECT user_code, password_hash, is_active 
             FROM users 
             WHERE user_code = ? 
             LIMIT 1"
        );
        $stmt->bind_param("s", $userCode);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res && $res->num_rows === 1) {

            $user = $res->fetch_assoc();

            // PASSWORD CHECK
            if (password_verify($password, $user['password_hash'])) {

                // ACCOUNT STATUS CHECK
                if ((int)$user['is_active'] !== 1) {
                    $error = "Your account is not activated";
                } else {

                    // SECURITY: REGENERATE SESSION
                    session_regenerate_id(true);

                    // SAVE SESSION
                    $_SESSION['user_code'] = $user['user_code'];

                    // REDIRECT
                    header("Location: user/user_dashboard.php");
                    exit;
                }

            } else {
                $error = "Invalid password";
            }

        } else {
            $error = "Invalid Member ID";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<link rel="stylesheet" href="assets/login.css">
<title>BNB CHAIN - Login</title>
</head>

<body>

<div class="login-container">
  <div class="login-inner">

    <a href="index.html">
        <img src="assets/img/logo.png" alt="BNB CHAIN" />
    </a>

    <h1>Member Login</h1>

    <?php if ($error !== ""): ?>
        <div style="
            background:#fee2e2;
            color:#991b1b;
            padding:8px;
            margin-bottom:10px;
            border-radius:4px;
            font-size:13px;
            text-align:center;">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="post">

      <label for="fldvUserId">Member ID</label>
      <input type="text" name="fldvUserId" id="fldvUserId" class="form-control" required />

      <label for="fldvPass">Password</label>
      <input type="password" name="fldvPass" id="fldvPass" class="form-control" required />

      <a href="forgot-password.php" class="forgot">Forgot Password?</a>

      <button type="submit" name="Login" id="Login">Login</button>
    </form>

    <p>
        Don’t have an account?
        <a href="mem_reg.php" class="register">Register Here</a>
    </p>

  </div>
</div>

<div class="footer">
    &copy; <?php echo date("Y"); ?> BNB CHAIN. All Rights Reserved.
</div>

</body>
</html>
