<?php
include 'user_header.php';
$user_code = $_SESSION['user_code'];

$total = 0;
$stmt = mysqli_prepare($conn,"
    SELECT IFNULL(SUM(amount),0)
    FROM transactions_demo
    WHERE user_code=? AND category='referral' AND type='credit'
");
mysqli_stmt_bind_param($stmt,"i",$user_code);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt,$total);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

$rows = [];
$q = mysqli_prepare($conn,"
    SELECT amount, created_at
    FROM transactions_demo
    WHERE user_code=? AND category='referral' AND type='credit'
    ORDER BY id DESC
");
mysqli_stmt_bind_param($q,"i",$user_code);
mysqli_stmt_execute($q);
$r = mysqli_stmt_get_result($q);
while($x=mysqli_fetch_assoc($r)) $rows[]=$x;
mysqli_stmt_close($q);
?>

<h4>Referral Income</h4>
<h3 class="text-primary"><?php echo human_money($total); ?></h3>

<table class="table table-sm">
<tr><th>Amount</th><th>Date</th></tr>
<?php if(!$rows): ?>
<tr><td colspan="2">No records</td></tr>
<?php else: foreach($rows as $r): ?>
<tr>
<td><?php echo human_money($r['amount']); ?></td>
<td><?php echo h($r['created_at']); ?></td>
</tr>
<?php endforeach; endif; ?>
</table>

<?php include 'user_footer.php'; ?>
