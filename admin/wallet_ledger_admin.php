<?php
require_once __DIR__ . '/admin_header.php';

/*
Expected table: wallet_ledger  (or similar you already created)
Common columns assumed (adjust ONLY column names if needed):
- id
- user_code
- credit
- debit
- balance
- remark
- created_at
*/

$res = mysqli_query($conn, "
    SELECT *
    FROM wallet_ledger
    ORDER BY id DESC
");
?>

<h4 class="mb-3">Wallet Ledger (Admin)</h4>

<div class="card p-3">
<div class="table-responsive">
<table class="table table-sm table-bordered align-middle">
<thead class="table-light">
<tr>
    <th>ID</th>
    <th>User</th>
    <th class="text-end">Credit</th>
    <th class="text-end">Debit</th>
    <th class="text-end">Balance</th>
    <th>Remark</th>
    <th>Date</th>
</tr>
</thead>
<tbody>

<?php if (mysqli_num_rows($res) === 0): ?>
<tr>
    <td colspan="7" class="text-center text-muted">No wallet ledger records found</td>
</tr>
<?php endif; ?>

<?php while ($r = mysqli_fetch_assoc($res)): ?>
<tr>
    <td><?= h($r['id']) ?></td>
    <td><?= h($r['user_code']) ?></td>

    <td class="text-end text-success">
        <?= $r['credit'] > 0 ? number_format($r['credit'], 2) : '-' ?>
    </td>

    <td class="text-end text-danger">
        <?= $r['debit'] > 0 ? number_format($r['debit'], 2) : '-' ?>
    </td>

    <td class="text-end fw-bold">
        <?= number_format($r['balance'], 2) ?>
    </td>

    <td><?= h($r['remark']) ?></td>
    <td><?= h($r['created_at']) ?></td>
</tr>
<?php endwhile; ?>

</tbody>
</table>
</div>
</div>

<?php require_once __DIR__ . '/admin_footer.php'; ?>
