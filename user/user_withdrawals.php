<?php
$current_menu = 'user_withdrawals.php';
include 'user_header.php';

/* ---------- AUTH ---------- */
if (!isset($_SESSION['user_code'])) {
    header("Location: login.php");
    exit;
}
$user_code = $_SESSION['user_code'];

/* ---------- CSRF ---------- */
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = md5(uniqid(mt_rand(), true));
}
function csrf_field(){
    return '<input type="hidden" name="csrf_token" value="'.h($_SESSION['csrf_token']).'">';
}
function verify_csrf(){
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Invalid CSRF');
    }
}

/* ---------- CREATE WITHDRAWAL ---------- */
$ok = ''; 
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_withdrawal') {

    verify_csrf();

    $amt = (float)($_POST['amount'] ?? 0);
    $wallet = trim($_POST['wallet_address'] ?? '');
    $tx_password = $_POST['tx_password'] ?? '';

    if ($amt <= 0) {
        $err = 'Invalid amount.';
    } elseif ($wallet === '') {
        $err = 'Wallet address required.';
    } elseif ($tx_password === '') {
        $err = 'Transaction password required.';
    }

    /* ---------- VERIFY TRANSACTION PASSWORD ---------- */
    if (!$err) {
        $s = mysqli_prepare($conn,"
            SELECT tx_password_hash 
            FROM users 
            WHERE user_code=?
        ");
        mysqli_stmt_bind_param($s,"s",$user_code);
        mysqli_stmt_execute($s);
        mysqli_stmt_bind_result($s,$tx_hash);
        mysqli_stmt_fetch($s);
        mysqli_stmt_close($s);

        if (!$tx_hash || !password_verify($tx_password, $tx_hash)) {
            $err = 'Invalid transaction password.';
        }
    }

    /* ---------- CHECK BALANCE ---------- */
    if (!$err) {
        $s = mysqli_prepare($conn,"
            SELECT IFNULL(SUM(
                CASE WHEN type='credit' THEN amount ELSE -amount END
            ),0)
            FROM transactions_demo
            WHERE user_code=?
        ");
        mysqli_stmt_bind_param($s,"s",$user_code);
        mysqli_stmt_execute($s);
        mysqli_stmt_bind_result($s,$bal);
        mysqli_stmt_fetch($s);
        mysqli_stmt_close($s);

        if ($amt > $bal) {
            $err = 'Insufficient balance ('.human_money($bal).')';
        }
    }

    /* ---------- INSERT WITHDRAW REQUEST ---------- */
    if (!$err) {
        $i = mysqli_prepare($conn,"
            INSERT INTO withdrawals_demo
            (user_code, amount, wallet_address, status, requested_at)
            VALUES (?, ?, ?, 'pending', NOW())
        ");
        mysqli_stmt_bind_param($i,"sds",$user_code,$amt,$wallet);
        mysqli_stmt_execute($i);
        mysqli_stmt_close($i);

        $ok = 'Withdrawal request submitted successfully.';
    }
}

/* ---------- FETCH WITHDRAWALS ---------- */
$r = mysqli_prepare($conn,"
    SELECT id, amount, wallet_address, status, requested_at, processed_at
    FROM withdrawals_demo
    WHERE user_code=?
    ORDER BY id DESC
    LIMIT 200
");
mysqli_stmt_bind_param($r,"s",$user_code);
mysqli_stmt_execute($r);
$res = mysqli_stmt_get_result($r);
$withdrawals = [];
while ($row = mysqli_fetch_assoc($res)) $withdrawals[] = $row;
mysqli_stmt_close($r);
?>

<!-- ---------- PAGE CONTENT ---------- -->

<h6 class="mb-3">Withdrawals</h6>

<?php if ($ok): ?>
  <div class="alert alert-success"><?=h($ok)?></div>
<?php endif; ?>
<?php if ($err): ?>
  <div class="alert alert-danger"><?=h($err)?></div>
<?php endif; ?>

<div class="row g-3 mb-4">
  <div class="col-lg-5">
    <div class="card p-3">
      <h6>Request Withdrawal</h6>
      <p class="text-muted small">Withdrawals are processed by admin.</p>

      <form method="post" class="row g-2">
        <?=csrf_field()?>
        <input type="hidden" name="action" value="create_withdrawal">

        <div class="col-12">
          <label class="form-label small text-muted">Amount</label>
          <input name="amount" class="form-control" required>
        </div>

        <div class="col-12">
          <label class="form-label small text-muted">Wallet Address</label>
          <input name="wallet_address" class="form-control" required>
        </div>

        <div class="col-12">
          <label class="form-label small text-muted">Transaction Password</label>
          <input type="password" name="tx_password" class="form-control" required>
        </div>

        <div class="col-12 d-grid">
          <button class="btn btn-primary">
            <i class="fa-solid fa-paper-plane"></i> Submit Request
          </button>
        </div>
      </form>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="card p-3">
      <div class="d-flex justify-content-between mb-2">
        <h6 class="mb-0">Your Withdrawals</h6>
        <span class="text-muted small">Last 200</span>
      </div>

      <div style="max-height:560px;overflow:auto;">
        <table class="table table-sm align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>ID</th>
              <th class="text-end">Amount</th>
              <th>Wallet</th>
              <th>Status</th>
              <th>Requested</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$withdrawals): ?>
              <tr>
                <td colspan="5" class="text-center text-muted py-4">
                  No withdrawals
                </td>
              </tr>
            <?php else: foreach ($withdrawals as $w): ?>
              <tr>
                <td><?=h($w['id'])?></td>
                <td class="text-end"><?=human_money($w['amount'])?></td>
                <td class="text-truncate" style="max-width:220px;">
                  <?=h($w['wallet_address'])?>
                </td>
                <td>
                  <span class="badge
                    <?= $w['status']==='pending' ? 'bg-warning text-dark' :
                        ($w['status']==='completed' ? 'bg-success' : 'bg-secondary') ?>">
                    <?=h($w['status'])?>
                  </span>
                </td>
                <td class="text-muted small">
                  <?=h($w['requested_at'])?>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include 'user_footer.php'; ?>
