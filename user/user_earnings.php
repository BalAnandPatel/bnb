<?php
$current_menu = 'user_earnings.php';
include __DIR__ . '/user_header.php'; // session, auth, db, helpers

// ================= USER =================
$user_code = $_SESSION['user_code']; // STRING

// ================= CATEGORIES =================
$earning_categories = [
    'roi',
    'level_income',
    'matching_bonus',
    'auto_pool',
    'level',
    'matching',
    'joining'
];

// ================= USER BASIC =================
$stmt = mysqli_prepare(
    $conn,
    "SELECT user_code, name, email
     FROM users
     WHERE user_code = ?
     LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "s", $user_code);
mysqli_stmt_execute($stmt);
$res  = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$user) {
    echo "User not found";
    exit;
}

// ================= EARNINGS SUMMARY =================
$earnings = [];
$total_earnings = 0;

$stmt = mysqli_prepare(
    $conn,
    "SELECT category, IFNULL(SUM(amount),0) total
     FROM transactions_demo
     WHERE user_code = ?
       AND type = 'credit'
       AND category IN ('roi','level_income','matching_bonus','auto_pool','level','matching','joining')
     GROUP BY category"
);
mysqli_stmt_bind_param($stmt, "s", $user_code);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

while ($row = mysqli_fetch_assoc($res)) {
    $earnings[$row['category']] = (float)$row['total'];
    $total_earnings += (float)$row['total'];
}
mysqli_stmt_close($stmt);

// Fill missing categories with 0
foreach ($earning_categories as $cat) {
    if (!isset($earnings[$cat])) {
        $earnings[$cat] = 0;
    }
}

// ================= INVESTMENT (JOINING) =================
$invest_sum = $earnings['joining'];
$daily_roi = round($invest_sum * 0.01, 2); // 1%

// ================= RECENT EARNINGS =================
$recent = [];
$stmt = mysqli_prepare(
    $conn,
    "SELECT id, category, amount, created_at
     FROM transactions_demo
     WHERE user_code = ?
       AND type = 'credit'
       AND category IN ('roi','level_income','matching_bonus','auto_pool','level','matching')
     ORDER BY id DESC
     LIMIT 100"
);
mysqli_stmt_bind_param($stmt, "s", $user_code);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($r = mysqli_fetch_assoc($res)) {
    $recent[] = $r;
}
mysqli_stmt_close($stmt);

// ================= 30 DAY CHART =================
$labels = [];
$data   = [];

$stmt = mysqli_prepare(
    $conn,
    "SELECT DATE(created_at) d, IFNULL(SUM(amount),0) s
     FROM transactions_demo
     WHERE user_code = ?
       AND type = 'credit'
       AND category IN ('roi','level_income','matching_bonus','auto_pool','level','matching')
       AND created_at >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)
     GROUP BY DATE(created_at)
     ORDER BY d ASC"
);
mysqli_stmt_bind_param($stmt, "s", $user_code);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$tmp = [];
while ($r = mysqli_fetch_assoc($res)) {
    $tmp[$r['d']] = (float)$r['s'];
}
mysqli_stmt_close($stmt);

for ($i = 29; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $labels[] = $d;
    $data[]   = $tmp[$d] ?? 0;
}
?>

<!-- ================= PAGE ================= -->

<div class="container my-4">

  <div class="mb-3">
    <h4>Your Earnings</h4>
    <div class="text-muted">ROI, level income, matching bonuses & pools</div>
  </div>

  <!-- SUMMARY -->
  <div class="row g-3 mb-3">
    <div class="col-md-3">
      <div class="card p-3">
        <small class="text-muted">Total Earnings</small>
        <h4><?php echo h(human_money($total_earnings)); ?></h4>
      </div>
    </div>

    <div class="col-md-3">
      <div class="card p-3">
        <small class="text-muted">Investment</small>
        <h4><?php echo h(human_money($invest_sum)); ?></h4>
      </div>
    </div>

    <div class="col-md-3">
      <div class="card p-3">
        <small class="text-muted">Daily ROI (1%)</small>
        <h4><?php echo h(human_money($daily_roi)); ?></h4>
      </div>
    </div>

    <div class="col-md-3">
      <div class="card p-3">
        <small class="text-muted">Matching Bonus</small>
        <h4><?php echo h(human_money($earnings['matching_bonus'])); ?></h4>
      </div>
    </div>
  </div>

  <!-- BREAKDOWN + CHART -->
  <div class="row g-3">

    <div class="col-lg-4">
      <div class="card p-3">
        <h6>Earnings Breakdown</h6>
        <?php foreach ($earnings as $cat => $val): ?>
          <div class="d-flex justify-content-between border-bottom py-1">
            <span><?php echo h(ucwords(str_replace('_',' ',$cat))); ?></span>
            <span><?php echo h(human_money($val)); ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="col-lg-8">
      <div class="card p-3 mb-3">
        <h6>Earnings (Last 30 Days)</h6>
        <canvas id="earnChart" height="120"></canvas>
      </div>

      <div class="card p-3">
        <h6>Recent Earnings</h6>
        <table class="table table-sm">
          <thead>
            <tr>
              <th>ID</th>
              <th>Category</th>
              <th class="text-end">Amount</th>
              <th>Date</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$recent): ?>
              <tr><td colspan="4" class="text-muted text-center">No records</td></tr>
            <?php else: foreach ($recent as $r): ?>
              <tr>
                <td><?php echo h($r['id']); ?></td>
                <td><?php echo h($r['category']); ?></td>
                <td class="text-end"><?php echo h(human_money($r['amount'])); ?></td>
                <td><?php echo h($r['created_at']); ?></td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
new Chart(document.getElementById('earnChart'), {
  type: 'line',
  data: {
    labels: <?php echo json_encode($labels); ?>,
    datasets: [{
      data: <?php echo json_encode($data); ?>,
      borderColor: '#0d6efd',
      backgroundColor: 'rgba(13,110,253,0.15)',
      fill: true,
      tension: 0.3
    }]
  },
  options: {
    plugins: { legend: { display: false } },
    scales: { y: { beginAtZero: true } }
  }
});
</script>

<?php include __DIR__ . '/user_footer.php'; ?>
