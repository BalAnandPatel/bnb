<?php
require_once __DIR__ . '/admin_header.php';

/* ===== FILTERS ===== */
$user   = $_GET['user'] ?? '';
$from   = $_GET['from'] ?? '';
$to     = $_GET['to'] ?? '';

$where = "1";

if ($user !== '') {
    $where .= " AND user_code = '" . mysqli_real_escape_string($conn, $user) . "'";
}

if ($from !== '' && $to !== '') {
    $where .= " AND created_at BETWEEN '$from' AND '$to'";
}

/* ===== FETCH LEDGER ===== */
$res = mysqli_query($conn, "
    SELECT
        user_code,
        from_user_code,
        level,
        amount,
        created_at
    FROM level_income
    WHERE $where
    ORDER BY created_at DESC
");
?>

<h4 class="mb-3">Income Ledger (Admin)</h4>

<!-- ===== FILTER FORM ===== -->
<div class="card p-3 mb-3">
<form method="get" class="row g-2">

<div class="col-md-3">
    <input type="text" name="user" value="<?= h($user) ?>"
           class="form-control" placeholder="User Code">
</div>

<div class="col-md-3">
    <input type="date" name="from" value="<?= h($from) ?>" class="form-control">
</div>

<div class="col-md-3">
    <input type="date" name="to" value="<?= h($to) ?>" class="form-control">
</div>

<div class="col-md-3">
    <button class="btn btn-primary w-100">Filter</button>
</div>

</form>
</div>

<!-- ===== LEDGER TABLE ===== -->
<div class="card p-3">
<div class="table-responsive">
<table class="table table-bordered table-sm align-middle">
<thead class="table-light">
<tr>
    <th>#</th>
    <th>User</th>
    <th>From User</th>
    <th>Type</th>
    <th>Level</th>
    <th>Amount</th>
    <th>Date</th>
</tr>
</thead>
<tbody>

<?php
$i = 1;
$total = 0;

if (mysqli_num_rows($res) === 0):
?>
<tr>
    <td colspan="7" class="text-center text-muted">
        No income records found
    </td>
</tr>
<?php endif; ?>

<?php while ($r = mysqli_fetch_assoc($res)):
$total += $r['amount'];
?>
<tr>
    <td><?= $i++ ?></td>
    <td><?= h($r['user_code']) ?></td>
    <td><?= h($r['from_user_code']) ?></td>
    <td>
        <span class="badge bg-info">Level Income</span>
    </td>
    <td>L<?= h($r['level']) ?></td>
    <td><?= number_format($r['amount'], 2) ?></td>
    <td><?= h($r['created_at']) ?></td>
</tr>
<?php endwhile; ?>

</tbody>

<?php if ($i > 1): ?>
<tfoot class="table-light">
<tr>
    <th colspan="5" class="text-end">Total Level Income</th>
    <th colspan="2"><?= number_format($total, 2) ?></th>
</tr>
</tfoot>
<?php endif; ?>

</table>
</div>
</div>

<?php require_once __DIR__ . '/admin_footer.php'; ?>
