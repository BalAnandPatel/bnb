<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__.'/../include/db.php';

if (!isset($_SESSION['user_code'])) {
    header("Location: login.php"); exit;
}
include 'user_header.php';
?>

<div class="container mt-4">
<div class="card p-4">
<h5>Income To E-Wallet Transfer</h5>

<form method="post">
  <input name="amount" class="form-control mb-2" placeholder="Amount" required>
  <button class="btn btn-success">Transfer</button>
</form>

</div>
</div>

<?php include 'user_footer.php'; ?>
