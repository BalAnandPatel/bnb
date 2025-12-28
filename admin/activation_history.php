<?php
require_once __DIR__ . '/admin_header.php';

/*
Using EXISTING table: fund_requests

Confirmed columns used:
- id
- user_code
- amount
- status        (approved / rejected / pending)
- created_at
*/

$res = mysqli_query($conn, "
    SELECT *
    FROM fund_requests
    WHERE status IN ('approved','rejected')
    ORDER BY id DESC
");
?>

<h4 class="mb-3">Activation History</h4>

<div class="card p-3">
<div class="table-responsive">
<table class="table table-sm table-bordered align-middle">
<thead class="table-light">
<tr>
    <th>ID</th>
    <th>User</th>
    <th>Amount</th>
    <th>Status</th>
    <th>Date</th>
</tr>
</thead>
<tbody>

<?php if (mysqli_num_rows($res) === 0): ?>
<tr>
    <td colspan="5" class="text-center text-muted">
        No activation history found
    </td>
</tr>
<?php endif; ?>

<?php while ($r = mysqli_fetch_assoc($res)): ?>
<tr>
    <td><?= h($r['id']) ?></td>
    <td><?= h($r['user_code']) ?></td>
    <td><?= number_format($r['amount'], 2) ?></td>
    <td>
        <span class="badge bg-<?=
            $r['status'] === 'approved' ? 'success' : 'danger'
        ?>">
            <?= h(ucfirst($r['status'])) ?>
        </span>
    </td>
    <td><?= h($r['created_at']) ?></td>
</tr>
<?php endwhile; ?>

</tbody>
</table>
</div>
</div>

<?php require_once __DIR__ . '/admin_footer.php'; ?>
