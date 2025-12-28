<?php
// ================= INCLUDE HEADER =================
include 'user_header.php';

// ================= USER =================
$user_code = $_SESSION['user_code'];

// ================= FLASH =================
$flash = $_SESSION['flash'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['flash'], $_SESSION['error']);

// ================= FETCH BALANCE =================
$stmt = mysqli_prepare(
    $conn,
    "SELECT IFNULL(SUM(
        CASE
            WHEN type='credit' THEN amount
            WHEN type='debit' THEN -amount
        END
    ), 0)
    FROM transactions_demo
    WHERE user_code = ?"
);
mysqli_stmt_bind_param($stmt, "s", $user_code);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $balance);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

// ================= INCOME SUMMARY =================
$income = [
    'trading'  => 0,
    'referral' => 0,
    'level'    => 0,
    'retopup'  => 0,
    'royalty'  => 0,
    'reward'   => 0
];

$stmt = mysqli_prepare(
    $conn,
    "SELECT category, SUM(amount) total
     FROM transactions_demo
     WHERE user_code = ? AND type = 'credit'
     GROUP BY category"
);
mysqli_stmt_bind_param($stmt, "s", $user_code);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

while ($row = mysqli_fetch_assoc($res)) {
    if (isset($income[$row['category']])) {
        $income[$row['category']] = $row['total'];
    }
}
mysqli_stmt_close($stmt);

// ================= TRADING PROFIT FROM trading_profit TABLE =================
$stmt = mysqli_prepare(
    $conn,
    "SELECT IFNULL(SUM(amount),0)
     FROM trading_profit
     WHERE user_code = ?"
);
mysqli_stmt_bind_param($stmt, "s", $user_code);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $trading_profit_total);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

// ================= 2X PROGRESS CALCULATION =================
$investment_amount = 50;                 // invested amount
$target_amount = $investment_amount * 2; // 2x target

$progress_percent = ($target_amount > 0)
    ? min(100, ($trading_profit_total / $target_amount) * 100)
    : 0;

$remaining_percent = max(0, 100 - $progress_percent);




// ================= WORKING INCOME 3X PROGRESS (PLACEHOLDER) =================
$working_income_total = 0; // <-- abhi dummy, baad me calculation fit karna

$working_target = $investment_amount * 3; // 3x target

$working_progress_percent = ($working_target > 0)
    ? min(100, ($working_income_total / $working_target) * 100)
    : 0;

$working_remaining_percent = max(0, 100 - $working_progress_percent);


// ================= RECENT TRANSACTIONS =================
$recentTx = [];
$stmt = mysqli_prepare(
    $conn,
    "SELECT id, type, category, amount, created_at
     FROM transactions_demo
     WHERE user_code = ?
     ORDER BY id DESC
     LIMIT 10"
);
mysqli_stmt_bind_param($stmt, "s", $user_code);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

while ($r = mysqli_fetch_assoc($res)) {
    $recentTx[] = $r;
}
mysqli_stmt_close($stmt);
?>

<?php if ($flash): ?>
<div class="alert alert-success"><?= h($flash) ?></div>
<?php endif; ?>

<?php if ($error): ?>
<div class="alert alert-danger"><?= h($error) ?></div>
<?php endif; ?>

<!-- WALLET + PROCESS BAR -->
<!-- WALLET + PROCESS BAR (FULL WIDTH FIX) -->
<div class="row g-3 mb-4">
  <div class="col-12">
    <div class="card p-4">
      <h6>Wallet Balance</h6>
      <h3><?= h(human_money($balance)) ?></h3>

      <!-- ===== 2X TRADING PROGRESS ===== -->
      <small class="text-muted d-block mt-3">
        Trading Income Progress (2× Target)
      </small>

      <div class="progress mt-1" style="height:20px;">
        <div class="progress-bar <?= ($progress_percent >= 100) ? 'bg-success' : 'bg-warning' ?>"
             style="width: <?= round($progress_percent,2) ?>%;">
          <?= round($progress_percent,1) ?>%
        </div>
      </div>

      <small class="text-muted d-block mt-1">
        <?php if ($progress_percent >= 100): ?>
          🎉 2× Target Completed
        <?php else: ?>
          <?= round($remaining_percent,1) ?>% remaining to reach 2×
        <?php endif; ?>
      </small>

      <!-- ===== 3X WORKING PROGRESS (PLACEHOLDER) ===== -->
      <small class="text-muted d-block mt-4">
        Working Income Progress (3× Target)
      </small>

      <div class="progress mt-1" style="height:20px;">
        <div class="progress-bar bg-info"
             style="width: <?= round($working_progress_percent,2) ?>%;">
          <?= round($working_progress_percent,1) ?>%
        </div>
      </div>

      <small class="text-muted d-block mt-1">
        <?php if ($working_progress_percent >= 100): ?>
          🎉 3× Working Target Completed
        <?php else: ?>
          <?= round($working_remaining_percent,1) ?>% remaining to reach 3×
        <?php endif; ?>
      </small>

    </div>
  </div>
</div>





<!-- INCOME CARDS -->
<div class="row g-3 mb-3">
  <?php foreach ($income as $k => $v): ?>
  <div class="col-md-4">
    <div class="card p-3 text-center">
      <h6><?= ucfirst($k) ?> Income</h6>
      <h4><?= h(human_money($v)) ?></h4>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- RECENT TRANSACTIONS -->
<div class="card p-3">
  <h6>Recent Transactions</h6>
  <table class="table table-sm">
    <thead>
      <tr>
        <th>ID</th>
        <th>Type</th>
        <th>Category</th>
        <th>Amount</th>
        <th>Date</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!$recentTx): ?>
        <tr><td colspan="5" class="text-muted">No records</td></tr>
      <?php else: foreach ($recentTx as $t): ?>
        <tr>
          <td><?= h($t['id']) ?></td>
          <td><?= h($t['type']) ?></td>
          <td><?= h($t['category']) ?></td>
          <td><?= h(human_money($t['amount'])) ?></td>
          <td><?= h($t['created_at']) ?></td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<?php include 'user_footer.php'; ?>
