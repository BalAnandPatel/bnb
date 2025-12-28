<?php require_once __DIR__ . '/admin_header.php'; ?>

<h4 class="mb-3">Fund Requests</h4>

<div class="card p-3">
<?php
$res=mysqli_query($conn,"
    SELECT * FROM fund_requests
    ORDER BY id DESC
");
?>
<table class="table table-sm">
<tr><th>User</th><th>Amount</th><th>Status</th></tr>
<?php while($r=mysqli_fetch_assoc($res)): ?>
<tr>
<td><?=h($r['user_code'])?></td>
<td><?=h($r['amount'])?></td>
<td><?=h($r['status'])?></td>
</tr>
<?php endwhile; ?>
</table>
</div>

<?php require_once __DIR__ . '/admin_footer.php'; ?>
