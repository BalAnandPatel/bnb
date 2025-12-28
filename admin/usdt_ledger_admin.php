<?php
require_once __DIR__ . '/admin_header.php';

/*
Expected table: usdt_wallet_ledger (or similar you already created)

Common columns assumed (ONLY rename if your table differs):
- id
- user_code
- credit
- debit
- balance
- tx_hash
- remark
- created_at
*/

$res = mysqli_query($conn, "
    SELECT *
    FROM usdt_wallet_ledger
    ORDER BY id DESC
");
?>

<h4 class="mb-3">USDT Wallet Ledger (Admin)</h4>

<div class="card p-3">
<div class="table-responsive">
<table class="table table-sm table-bordered align-middle">
<thead class="table-light">
<tr>
    <th>ID</th>
    <th>User</th>
    <th class="text-end">Credit (USDT)</th>
    <th class="text-end">Debit (USDT)</th>
    <th class="text-end">Balance</th>
    <th>TX Hash</th>
    <th>Remark</th>
    <th>Date</th>
</tr>
</thead>
<tbody>

<?php if (mysqli_num_rows($res) === 0): ?>
<tr>
    <td colspan="8" class="text-center text-muted">
        No USDT ledger records found
    </td>
</tr>
<?php endif; ?>

<?php while ($r = mysqli_fetch_assoc($res)): ?>
<tr>
    <td><?= h($r['id']) ?></td>
    <td><?= h($r['user_code']) ?></td>

    <td class="text-end text-success">
        <?= $r['credit'] > 0 ? number_format($r['credit'], 4) : '-' ?>
    </td>

    <td class="text-end text-danger">
        <?= $r['debit'] > 0 ? number_format($r['debit'], 4) : '-' ?>
    </td>

    <td class="text-end fw-bold">
        <?= number_format($r['balance'], 4) ?>
    </td>

    <td style="max-width:180px;word-break:break-all">
        <?= h($r['tx_hash'] ?? '-') ?>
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
