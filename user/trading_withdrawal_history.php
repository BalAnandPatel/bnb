<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../include/db.php';

if (!isset($_SESSION['user_code'])) {
    header("Location: login.php");
    exit;
}
$user_code = $_SESSION['user_code'];

$rows = [];
$check = mysqli_query($conn, "SHOW TABLES LIKE 'trading_withdrawals'");
if (mysqli_num_rows($check) > 0) {
    $res = mysqli_query($conn,"
        SELECT amount, status, created_at
        FROM trading_withdrawals
        WHERE user_code='$user_code'
        ORDER BY id DESC
    ");
    while ($r = mysqli_fetch_assoc($res)) $rows[] = $r;
}

include 'user_header.php';
?>

<div class="container mt-4">
<div class="card p-4">
<h5>Trading Withdrawal History</h5>

<table class="table table-sm">
<tr><th>Amount</th><th>Status</th><th>Date</th></tr>
<?php foreach ($rows as $r): ?>
<tr>
<td>$<?=number_format($r['amount'],2)?></td>
<td><?=htmlspecialchars($r['status'])?></td>
<td><?=htmlspecialchars($r['created_at'])?></td>
</tr>
<?php endforeach; ?>
</table>

</div>
</div>

<?php include 'user_footer.php'; ?>
