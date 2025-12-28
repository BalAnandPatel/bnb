<?php
require_once __DIR__ . '/admin_header.php';

$res = mysqli_query($conn,"
    SELECT * FROM withdrawals
    WHERE type='working' AND status='pending'
    ORDER BY id DESC
");
?>

<h4 class="mb-4">Working Withdrawals (Pending)</h4>

<div class="card p-3">
<table class="table table-sm table-bordered">
<thead class="table-light">
<tr>
    <th>ID</th>
    <th>User</th>
    <th>Amount</th>
    <th>Action</th>
</tr>
</thead>
<tbody>
<?php while($r=mysqli_fetch_assoc($res)): ?>
<tr>
    <td><?= $r['id'] ?></td>
    <td><?= h($r['user_code']) ?></td>
    <td><?= human_money($r['amount']) ?></td>
    <td>
        <a href="withdrawal_action.php?id=<?= $r['id'] ?>&action=approve"
           class="btn btn-success btn-sm"
           onclick="return confirm('Approve this withdrawal?')">
           Approve
        </a>

        <a href="withdrawal_action.php?id=<?= $r['id'] ?>&action=reject"
           class="btn btn-danger btn-sm"
           onclick="return confirm('Reject this withdrawal?')">
           Reject
        </a>
    </td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
</div>

<?php require_once __DIR__ . '/admin_footer.php'; ?>
