<?php
$current_menu = 'profile';
include 'user_header.php';

/* ================= AUTH ================= */
if (!isset($_SESSION['user_code'])) {
    header("Location: login.php");
    exit;
}
$user_code = $_SESSION['user_code'];

/* ================= CSRF ================= */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}
function csrf_field(){
    return '<input type="hidden" name="csrf_token" value="'.htmlspecialchars($_SESSION['csrf_token']).'">';
}
function verify_csrf(){
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Invalid CSRF token');
    }
}

/* ================= HELPERS ================= */
function clean($s){ return trim((string)$s); }

/* ================= STATUS ================= */
$ok = '';
$err = '';

/* ================= FETCH PASSWORD ================= */
$stmt = mysqli_prepare(
    $conn,
    "SELECT password_hash FROM users WHERE user_code = ? LIMIT 1"
);
mysqli_stmt_bind_param($stmt,"s",$user_code);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$user) {
    $err = 'User not found.';
}

/* ================= CHANGE PASSWORD ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$err) {

    verify_csrf();

    $old = $_POST['old_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($old === '' || $new === '' || $confirm === '') {
        $err = 'All fields are required.';
    }
    elseif (!password_verify($old, $user['password_hash'])) {
        $err = 'Current password is incorrect.';
    }
    elseif (strlen($new) < 6) {
        $err = 'New password must be at least 6 characters.';
    }
    elseif ($new !== $confirm) {
        $err = 'New password and confirm password do not match.';
    }
    else {

        $hash = password_hash($new, PASSWORD_DEFAULT);

        $upd = mysqli_prepare(
            $conn,
            "UPDATE users SET password_hash = ? WHERE user_code = ?"
        );
        mysqli_stmt_bind_param($upd,"ss",$hash,$user_code);

        if (mysqli_stmt_execute($upd)) {
            $ok = 'Password changed successfully.';
        } else {
            $err = 'Failed to update password.';
        }
        mysqli_stmt_close($upd);
    }
}
?>

<h6 class="mb-3">Change Password</h6>

<?php if ($ok): ?>
  <div class="alert alert-success"><?=htmlspecialchars($ok)?></div>
<?php endif; ?>

<?php if ($err): ?>
  <div class="alert alert-danger"><?=htmlspecialchars($err)?></div>
<?php endif; ?>

<div class="card p-3" style="max-width:480px">
<form method="post" autocomplete="off">
  <?= csrf_field(); ?>

  <label class="form-label">Current Password</label>
  <input type="password" name="old_password" class="form-control" required>

  <label class="form-label mt-2">New Password</label>
  <input type="password" name="new_password" class="form-control" required>

  <label class="form-label mt-2">Confirm New Password</label>
  <input type="password" name="confirm_password" class="form-control" required>

  <button class="btn btn-primary mt-3">
    <i class="fa-solid fa-lock"></i> Change Password
  </button>
</form>
</div>

<?php include 'user_footer.php'; ?>
