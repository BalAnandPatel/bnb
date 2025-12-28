<?php
// admin/dashboard.php
require_once __DIR__ . '/admin_header.php';

/* ========= HELPERS ========= */
if (!function_exists('h')) {
    function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('human_money')) {
    function human_money($n){ return '$'.number_format((float)$n,2); }
}

/* ========= TOTAL METRICS ========= */
$totUsers = $totTx = $pendingWithdrawals = 0;
$roiSum = 0.00;

/* Total Users */
$res = mysqli_query($conn,"SELECT COUNT(*) c FROM users");
$totUsers = ($r=mysqli_fetch_assoc($res)) ? (int)$r['c'] : 0;

/* Total Transactions */
$res = mysqli_query($conn,"SELECT COUNT(*) c FROM transactions_demo");
$totTx = ($r=mysqli_fetch_assoc($res)) ? (int)$r['c'] : 0;

/* Pending Withdrawals */
$res = mysqli_query($conn,"
    SELECT COUNT(*) c FROM withdrawals_demo WHERE status='pending'
");
$pendingWithdrawals = ($r=mysqli_fetch_assoc($res)) ? (int)$r['c'] : 0;

/* Total ROI */
$res = mysqli_query($conn,"
    SELECT IFNULL(SUM(amount),0) s
    FROM transactions_demo
    WHERE category='roi'
");
$roiSum = ($r=mysqli_fetch_assoc($res)) ? (float)$r['s'] : 0;

/* ========= TODAY METRICS ========= */
$todayUsers = $todayTx = 0;
$todayRoi   = 0.00;

/* Today Users */
$res = mysqli_query($conn,"
    SELECT COUNT(*) c FROM users
    WHERE DATE(created_at)=CURDATE()
");
$todayUsers = ($r=mysqli_fetch_assoc($res)) ? (int)$r['c'] : 0;

/* Today Transactions */
$res = mysqli_query($conn,"
    SELECT COUNT(*) c FROM transactions_demo
    WHERE DATE(created_at)=CURDATE()
");
$todayTx = ($r=mysqli_fetch_assoc($res)) ? (int)$r['c'] : 0;

/* Today ROI */
$res = mysqli_query($conn,"
    SELECT IFNULL(SUM(amount),0) s
    FROM transactions_demo
    WHERE category='roi'
    AND DATE(created_at)=CURDATE()
");
$todayRoi = ($r=mysqli_fetch_assoc($res)) ? (float)$r['s'] : 0;

/* ========= ACTIVE INVESTMENT (FIXED) ========= */
$creditInvestment = 0.00;
$debitInvestment  = 0.00;

/* Investment Credit */
$res = mysqli_query($conn,"
    SELECT IFNULL(SUM(amount),0) s
    FROM transactions_demo
    WHERE category='investment'
    AND type='credit'
");
$creditInvestment = ($r=mysqli_fetch_assoc($res)) ? (float)$r['s'] : 0;

/* Investment Debit */
$res = mysqli_query($conn,"
    SELECT IFNULL(SUM(amount),0) s
    FROM transactions_demo
    WHERE category='investment'
    AND type='debit'
");
$debitInvestment = ($r=mysqli_fetch_assoc($res)) ? (float)$r['s'] : 0;

/* Final Active Investment */
$totalActiveInvestment = $creditInvestment - $debitInvestment;

/* ========= EXTRA METRICS ========= */
function sum_tx($sql){
    global $conn;
    $res = mysqli_query($conn,"SELECT IFNULL(SUM(amount),0) s FROM $sql");
    return ($r=mysqli_fetch_assoc($res)) ? (float)$r['s'] : 0;
}

$totalInvestmentPayout = sum_tx("transactions_demo WHERE category='roi'");
$totalLevelIncome      = sum_tx("transactions_demo WHERE category='level_income'");
$totalPendingPayout    = sum_tx("withdrawals_demo WHERE status='pending'");

/* ========= RECENT TRANSACTIONS ========= */
$recentTx = [];
$res = mysqli_query($conn,"
    SELECT user_code, category, amount
    FROM transactions_demo
    ORDER BY id DESC LIMIT 10
");
while($row=mysqli_fetch_assoc($res)) $recentTx[]=$row;
?>

<h3 class="mb-4">Dashboard</h3>

<!-- ===== TOP METRICS ===== -->
<div class="row g-3 mb-4">

<div class="col-md-3">
  <div class="card p-3">
    <h6>Total Users</h6>
    <h2><?=h($totUsers)?></h2>
    <div class="text-muted small">Today: <strong><?=h($todayUsers)?></strong></div>
  </div>
</div>

<div class="col-md-3">
  <div class="card p-3">
    <h6>Total Transactions</h6>
    <h2><?=h($totTx)?></h2>
    <div class="text-muted small">Today: <strong><?=h($todayTx)?></strong></div>
  </div>
</div>

<div class="col-md-3">
  <div class="card p-3">
    <h6>Pending Withdrawals</h6>
    <h2><?=h($pendingWithdrawals)?></h2>
  </div>
</div>

<div class="col-md-3">
  <div class="card p-3">
    <h6>Total ROI</h6>
    <h2><?=h(human_money($roiSum))?></h2>
    <div class="text-muted small">
      Today: <strong><?=h(human_money($todayRoi))?></strong>
    </div>
  </div>
</div>

</div>

<!-- ===== SECOND ROW ===== -->
<div class="row g-3 mb-4">

<div class="col-md-3">
  <div class="card p-3">
    <h6>Active Investment</h6>
    <h2><?=h(human_money($totalActiveInvestment))?></h2>
  </div>
</div>

<div class="col-md-3">
  <div class="card p-3">
    <h6>Investment Payout</h6>
    <h2><?=h(human_money($totalInvestmentPayout))?></h2>
  </div>
</div>

<div class="col-md-3">
  <div class="card p-3">
    <h6>Level Income</h6>
    <h2><?=h(human_money($totalLevelIncome))?></h2>
  </div>
</div>

<div class="col-md-3">
  <div class="card p-3 border-warning">
    <h6>Pending Payout</h6>
    <h2 class="text-warning"><?=h(human_money($totalPendingPayout))?></h2>
  </div>
</div>

</div>

<!-- ===== RECENT TRANSACTIONS ===== -->
<div class="card p-3">
<h6>Recent Transactions</h6>
<table class="table table-sm">
<?php foreach($recentTx as $t): ?>
<tr>
  <td><?=h($t['user_code'])?></td>
  <td><?=h($t['category'])?></td>
  <td><?=h(human_money($t['amount']))?></td>
</tr>
<?php endforeach; ?>
</table>
</div>

<?php require_once __DIR__ . '/admin_footer.php'; ?>
