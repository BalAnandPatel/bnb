<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../include/db.php';

if (!isset($_SESSION['user_code'])) {
    header("Location: login.php");
    exit;
}
$user_code = $_SESSION['user_code'];

include 'user_header.php';
?>

<div class="container mt-4">
<div class="card p-4">
<h5>Trading Profit Withdrawal</h5>

<form method="post">
    <div class="mb-3">
        <label class="form-label">Amount</label>
        <input type="number" name="amount" class="form-control" required>
    </div>
    <button class="btn btn-success">Withdraw Trading Profit</button>
</form>

</div>
</div>

<?php include 'user_footer.php'; ?>
