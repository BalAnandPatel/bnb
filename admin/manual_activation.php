<?php
require_once __DIR__ . '/admin_header.php';

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $user_code = trim($_POST['user_code']);
    $amount    = (float)$_POST['amount'];
    $remark    = trim($_POST['remark']);

    if ($user_code === '' || $amount <= 0) {
        $err = 'User Code and Amount are required';
    } else {

        // Check user exists
        $chk = mysqli_prepare($conn,
            "SELECT id, is_active FROM users WHERE user_code=?"
        );
        mysqli_stmt_bind_param($chk, 's', $user_code);
        mysqli_stmt_execute($chk);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($chk));
        mysqli_stmt_close($chk);

        if (!$user) {
            $err = 'User not found';
        } else {

            // Activate user
            mysqli_query($conn,"
                UPDATE users
                SET is_active=1
                WHERE user_code='$user_code'
            ");

            // Log activation in fund_requests (approved)
            mysqli_query($conn,"
                INSERT INTO fund_requests
                (user_code, amount, status, created_at)
                VALUES
                ('$user_code', '$amount', 'approved', NOW())
            ");

            $msg = 'User activated successfully';
        }
    }
}
?>

<h4 class="mb-3">Manual Activation</h4>

<?php if ($msg): ?>
<div class="alert alert-success"><?= h($msg) ?></div>
<?php endif; ?>

<?php if ($err): ?>
<div class="alert alert-danger"><?= h($err) ?></div>
<?php endif; ?>

<div class="card p-3">
<form method="post" class="row g-3">

<div class="col-md-4">
    <label class="form-label">User Code</label>
    <input type="text" name="user_code" class="form-control" required>
</div>

<div class="col-md-4">
    <label class="form-label">Activation Amount</label>
    <input type="number" step="0.01" name="amount" class="form-control" required>
</div>

<div class="col-md-4">
    <label class="form-label">Remark (optional)</label>
    <input type="text" name="remark" class="form-control">
</div>

<div class="col-12">
    <button class="btn btn-primary">
        Activate User
    </button>
</div>

</form>
</div>

<?php require_once __DIR__ . '/admin_footer.php'; ?>
