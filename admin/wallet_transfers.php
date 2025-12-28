<?php
require_once __DIR__ . '/admin_header.php';

/*
Expected table: wallet_transfers
Common columns assumed (adjust names ONLY if yours differ):
- id
- from_user
- to_user
- amount
- type            (wallet / income / usdt etc.)
- status          (pending / completed / rejected)
- created_at
*/

$res = mysqli_query($conn,"
    SELECT *
    FROM wallet_transfers
    ORDER BY id DESC
");
?>

<h4 class="mb-3">Wallet Transfers</h4>

<div class="card p-3">
<div class="table-responsive">
<table class="table table-sm table-bordered align-middle">
<thead class="table-light">
<tr>
    <th>ID</th>
    <th>From User</th>
    <th>To User</th>
    <th>Amount</th>
    <th>Type</th>
    <th>Status</th>
    <th>Date</th>
</tr>
</thead>
<tbody>

<?php if (mysqli_num_rows($res) == 0): ?>
<tr>
    <td colspan="7" class="text-center text-muted">No wallet transfers found</td>
</tr>
<?php endif; ?>

<?php while($r = mysqli_fetch_assoc($res)): ?>
<tr>
    <td><?= h($r['id']) ?></td>
    <td><?= h($r['from_user']) ?></td>
    <td><?= h($r['to_user']) ?></td>
    <td><?= h(number_format($r['amount'], 2)) ?></td>
    <td><?= h(ucfirst($r['type'])) ?></td>
    <td>
        <span class="badge bg-<?=
            $r['status'] === 'completed' ? 'success' :
            ($r['status'] === 'pending' ? 'warning' : 'danger')
        ?>">
            <?= h($r['status']) ?>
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
