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

/* ================= FETCH USER ================= */
$stmt = mysqli_prepare(
    $conn,
    "SELECT tx_password_hash FROM users WHERE user_code=? LIMIT 1"
);
mysqli_stmt_bind_param($stmt,"s",$user_code);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

$has_tx = !empty($user['tx_password_hash']);

/* ================= SET / CHANGE TX PASSWORD ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $old = $_POST['old_tx_password'] ?? '';
    $new = $_POST['new_tx_password'] ?? '';
    $confirm = $_POST['confirm_tx_password'] ?? '';

    if ($new === '' || $confirm === '') {
        $err = 'All fields are required.';
    }
    elseif (strlen($new) < 4) {
        $err = 'Transaction password must be at least 4 digits.';
    }
    elseif ($new !== $confirm) {
        $err = 'New and confirm password do not match.';
    }
    elseif ($has_tx && !password_verify($old, $user['tx_password_hash'])) {
        $err = 'Old transaction password is incorrect.';
    }
    else {

        $hash = password_hash($new, PASSWORD_DEFAULT);

        $u = mysqli_prepare(
            $conn,
            "UPDATE users SET tx_password_hash=? WHERE user_code=?"
        );
        mysqli_stmt_bind_param($u,"ss",$hash,$user_code);

        if (mysqli_stmt_execute($u)) {
            $ok = $has_tx
                ? 'Transaction password updated successfully.'
                : 'Transaction password created successfully.';
        } else {
            $err = 'Failed to save transaction password.';
        }
        mysqli_stmt_close($u);
    }
}
?>

<h6 class="mb-3">
  <?= $has_tx ? 'Change Transaction Password' : 'Set Transaction Password' ?>
</h6>

<?php if ($ok): ?>
  <div class="alert alert-success"><?=htmlspecialchars($ok)?></div>
<?php endif; ?>

<?php if ($err): ?>
  <div class="alert alert-danger"><?=htmlspecialchars($err)?></div>
<?php endif; ?>

<div class="card p-3" style="max-width:480px">
<form method="post" autocomplete="off">
  <?= csrf_field(); ?>

  <?php if ($has_tx): ?>
    <label class="form-label">Old Transaction Password</label>
    <input type="password" name="old_tx_password" class="form-control" required>
  <?php endif; ?>

  <label class="form-label mt-2">New Transaction Password</label>
  <input type="password" name="new_tx_password" class="form-control" required>

  <label class="form-label mt-2">Confirm Transaction Password</label>
  <input type="password" name="confirm_tx_password" class="form-control" required>

  <button class="btn btn-primary mt-3">
    <i class="fa-solid fa-shield-halved"></i>
    <?= $has_tx ? 'Update' : 'Create' ?> Transaction Password
  </button>
</form>
</div>

<?php include 'user_footer.php'; ?>
