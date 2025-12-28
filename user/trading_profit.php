<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../include/db.php';

if (!isset($_SESSION['user_code'])) {
    header("Location: login.php");
    exit;
}

$user_code = $_SESSION['user_code'];

// fetch trading profit
$rows = [];
$res = mysqli_query($conn,"
    SELECT amount, created_at
    FROM trading_profit
    WHERE user_code = '$user_code'
    ORDER BY created_at ASC
");

$total_profit = 0;
if ($res) {
    while ($r = mysqli_fetch_assoc($res)) {
        $total_profit += $r['amount'];
        $r['total_till_date'] = $total_profit;
        $rows[] = $r;
    }
}

include 'user_header.php';
?>

<div class="container mt-4">
<div class="card p-4">

<h5 class="mb-3">Trading Profit Report</h5>

<div class="table-responsive">
<table class="table table-sm table-bordered align-middle">
<thead class="table-light">
<tr>
    <th>Sr No</th>
    <th>User Code</th>
    <th>Trading Profit</th>
    <th>Date</th>
    <th>Total Profit Till Date</th>
</tr>
</thead>
<tbody>

<?php if (count($rows) > 0): ?>
<?php $i = 1; foreach ($rows as $r): ?>
<tr>
    <td><?= $i++ ?></td>
    <td><?= htmlspecialchars($user_code) ?></td>
    <td>$<?= number_format($r['amount'], 2) ?></td>
    <td><?= htmlspecialchars($r['created_at']) ?></td>
    <td>
        <strong>$<?= number_format($r['total_till_date'], 2) ?></strong>
    </td>
</tr>
<?php endforeach; ?>
<?php else: ?>
<tr>
    <td colspan="5" class="text-center text-muted">
        No trading profit found
    </td>
</tr>
<?php endif; ?>

</tbody>
</table>
</div>

</div>
</div>

<?php include 'user_footer.php'; ?>
