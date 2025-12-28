<?php
require_once __DIR__ . '/admin_header.php';

/*
Expected table (already created by you):
- transactions_demo   OR   trading_income   (use the one you already have)

Below query assumes:
transactions_demo with:
- user_code
- amount
- category = 'trading'
- created_at

👉 If your category name differs, just change WHERE condition.
*/

$res = mysqli_query($conn, "
    SELECT user_code, amount, created_at
    FROM transactions_demo
    WHERE category = 'trading'
    ORDER BY created_at DESC
");
?>

<h4 class="mb-3">Trading Income</h4>

<div class="card p-3">
<div class="table-responsive">
<table class="table table-sm table-bordered align-middle">
<thead class="table-light">
<tr>
    <th>#</th>
    <th>User</th>
    <th class="text-end">Trading Income</th>
    <th>Date</th>
</tr>
</thead>
<tbody>

<?php if (mysqli_num_rows($res) === 0): ?>
<tr>
    <td colspan="4" class="text-center text-muted">
        No trading income records found
    </td>
</tr>
<?php endif; ?>

<?php $i=1; while($r = mysqli_fetch_assoc($res)): ?>
<tr>
    <td><?= $i++ ?></td>
    <td><?= h($r['user_code']) ?></td>
    <td class="text-end text-success fw-bold">
        <?= number_format($r['amount'], 2) ?>
    </td>
    <td><?= h($r['created_at']) ?></td>
</tr>
<?php endwhile; ?>

</tbody>
</table>
</div>
</div>

<?php require_once __DIR__ . '/admin_footer.php'; ?>
