<?php
$current_menu = 'user_transactions.php';
include 'user_header.php';

// AUTH
if (!isset($_SESSION['user_code'])) {
    header("Location: login.php");
    exit;
}
$user_code = $_SESSION['user_code'];

// FETCH TRANSACTIONS
$stmt = mysqli_prepare(
    $conn,
    "SELECT id,type,category,amount,tx_hash,created_at
     FROM transactions_demo
     WHERE user_code=?
     ORDER BY id DESC
     LIMIT 500"
);
mysqli_stmt_bind_param($stmt,"s",$user_code);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$txs = [];
while ($r = mysqli_fetch_assoc($res)) {
    $txs[] = $r;
}
mysqli_stmt_close($stmt);
?>

<div class="card p-3 mb-3">
  <div class="d-flex justify-content-between align-items-center mb-2">
    <h6 class="mb-0">Transactions</h6>
    <span class="text-muted small">Last 500 records</span>
  </div>

  <div style="max-height:560px; overflow:auto;">
    <table class="table table-sm align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>ID</th>
          <th>Type</th>
          <th>Category</th>
          <th class="text-end">Amount</th>
          <th>Tx Hash</th>
          <th>Date</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$txs): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">No transactions found</td></tr>
        <?php else: foreach ($txs as $t): ?>
          <tr>
            <td><?=h($t['id'])?></td>
            <td>
              <span class="badge <?= $t['type']==='credit' ? 'bg-success' : 'bg-danger' ?>">
                <?=h($t['type'])?>
              </span>
            </td>
            <td><?=h($t['category'])?></td>
            <td class="text-end"><?=h(human_money($t['amount']))?></td>
            <td class="text-truncate" style="max-width:220px;">
              <?=h($t['tx_hash'] ?: '-')?>
            </td>
            <td class="text-muted small"><?=h($t['created_at'])?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include 'user_footer.php'; ?>
