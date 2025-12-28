<?php
require_once __DIR__ . '/admin_header.php';

/*
  admin/settings.php
  Uses common admin header & footer
*/

// CSRF
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = md5(uniqid(mt_rand(), true));
}
function csrf_field(){
    return '<input type="hidden" name="csrf_token" value="'.h($_SESSION['csrf_token']).'">';
}
function verify_csrf(){
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Invalid CSRF');
    }
}

// password helpers (PHP5 compatible)
function my_hash_password($plain){
    if (function_exists('password_hash')) {
        return password_hash($plain, PASSWORD_DEFAULT);
    }
    return hash('sha256', $plain);
}
function my_verify_password($plain, $hash){
    if (function_exists('password_verify')) {
        return password_verify($plain, $hash);
    }
    return hash('sha256', $plain) === $hash;
}

$ok = '';
$err = '';

// get first admin
$admin = null;
$res = mysqli_query($conn,"SELECT id, username, password_hash FROM admins ORDER BY id ASC LIMIT 1");
if ($res && ($row = mysqli_fetch_assoc($res))) {
    $admin = $row;
}
if ($res) mysqli_free_result($res);

// handle form
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action']) && $_POST['action']==='update_admin') {
    verify_csrf();

    $username = trim($_POST['username'] ?? '');
    $old      = $_POST['old_password'] ?? '';
    $new      = $_POST['new_password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if ($username === '') {
        $err = 'Username is required.';
    } elseif ($admin === null) {
        // create admin
        if ($new==='' || $confirm==='') {
            $err = 'Password and confirm required.';
        } elseif ($new !== $confirm) {
            $err = 'Passwords do not match.';
        } else {
            $hash = my_hash_password($new);
            $stmt = mysqli_prepare($conn,"INSERT INTO admins (username,password_hash,created_at) VALUES (?,?,NOW())");
            mysqli_stmt_bind_param($stmt,"ss",$username,$hash);
            if (mysqli_stmt_execute($stmt)) {
                $ok = 'Admin created successfully.';
            } else {
                $err = 'Failed to create admin.';
            }
            mysqli_stmt_close($stmt);
        }
    } else {
        // update admin
        if ($old==='') {
            $err = 'Current password required.';
        } elseif (!my_verify_password($old,$admin['password_hash'])) {
            $err = 'Current password incorrect.';
        } elseif ($new==='' || $new!==$confirm) {
            $err = 'New password mismatch.';
        } else {
            $hash = my_hash_password($new);
            $stmt = mysqli_prepare($conn,"UPDATE admins SET username=?, password_hash=? WHERE id=?");
            mysqli_stmt_bind_param($stmt,"ssi",$username,$hash,$admin['id']);
            if (mysqli_stmt_execute($stmt)) {
                $ok = 'Settings updated successfully.';
            } else {
                $err = 'Update failed.';
            }
            mysqli_stmt_close($stmt);
        }
    }
}
?>

<h4 class="mb-4">Admin Settings</h4>

<?php if ($ok): ?>
<div class="alert alert-success"><?= h($ok) ?></div>
<?php endif; ?>

<?php if ($err): ?>
<div class="alert alert-danger"><?= h($err) ?></div>
<?php endif; ?>

<div class="card p-3">
<?php if ($admin === null): ?>

<h5>Create Admin Account</h5>
<form method="post" class="row g-3">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="update_admin">

    <div class="col-md-4">
        <label class="form-label">Username</label>
        <input name="username" class="form-control" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">Password</label>
        <input type="password" name="new_password" class="form-control" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">Confirm Password</label>
        <input type="password" name="confirm_password" class="form-control" required>
    </div>
    <div class="col-12">
        <button class="btn btn-primary">Create Admin</button>
    </div>
</form>

<?php else: ?>

<h5>Update Admin Credentials</h5>
<form method="post" class="row g-3">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="update_admin">

    <div class="col-md-4">
        <label class="form-label">Username</label>
        <input name="username" value="<?= h($admin['username']) ?>" class="form-control" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">Current Password</label>
        <input type="password" name="old_password" class="form-control" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">New Password</label>
        <input type="password" name="new_password" class="form-control" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">Confirm New Password</label>
        <input type="password" name="confirm_password" class="form-control" required>
    </div>
    <div class="col-12">
        <button class="btn btn-primary">Update</button>
    </div>
</form>

<?php endif; ?>
</div>

<?php require_once __DIR__ . '/admin_footer.php'; ?>
