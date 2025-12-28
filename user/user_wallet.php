<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$current_menu = 'user_wallet.php';
include __DIR__ . '/user_header.php';

/* ================= CSRF TOKEN ================= */
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

/* ================= USER ================= */
if (!isset($_SESSION['user_code'])) {
    header("Location: login.php");
    exit;
}
$user_code = $_SESSION['user_code'];

/* ================= FLASH ================= */
$flash = $_SESSION['flash'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['flash'], $_SESSION['error']);

/* ================= ADD BALANCE (TOP-UP) ================= */
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'add_balance'
) {

    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $_SESSION['error'] = 'Invalid request.';
        header("Location: user_wallet.php");
        exit;
    }

    $amount = round((float)($_POST['amount'] ?? 0), 2);

    if ($amount < 50) {
        $_SESSION['error'] = 'Minimum top-up amount is $50.';
    } elseif ($amount % 50 !== 0) {
        $_SESSION['error'] = 'Amount must be in multiples of $50.';
    } else {

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO transactions_demo
            (user_code, type, category, amount, created_at)
            VALUES (?, 'credit', 'retopup', ?, NOW())"
        );
        mysqli_stmt_bind_param($stmt, "sd", $user_code, $amount);

        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['flash'] = 'Balance added successfully.';
        } else {
            $_SESSION['error'] = 'Failed to add balance.';
        }
        mysqli_stmt_close($stmt);
    }

    header("Location: user_wallet.php");
    exit;
}

/* ================= FETCH USER ================= */
$stmt = mysqli_prepare(
    $conn,
    "SELECT user_code, name, email, trust_wallet_address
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
    echo 'User not found.';
    exit;
}

/* ================= BALANCE ================= */
$stmt = mysqli_prepare(
    $conn,
    "SELECT IFNULL(SUM(
        CASE
            WHEN type='credit' THEN amount
            WHEN type='debit' THEN -amount
        END
    ),0)
    FROM transactions_demo
    WHERE user_code = ?"
);
mysqli_stmt_bind_param($stmt, "s", $user_code);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $balance);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

/* ================= CATEGORY BREAKDOWN ================= */
$categories = [];
$stmt = mysqli_prepare(
    $conn,
    "SELECT category,
            IFNULL(SUM(
                CASE
                    WHEN type='credit' THEN amount
                    WHEN type='debit' THEN -amount
                END
            ),0) total
     FROM transactions_demo
     WHERE user_code = ?
     GROUP BY category
     ORDER BY total DESC"
);
mysqli_stmt_bind_param($stmt, "s", $user_code);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($row = mysqli_fetch_assoc($res)) {
    $categories[] = $row;
}
mysqli_stmt_close($stmt);

/* ================= TRANSACTIONS ================= */
$transactions = [];
$stmt = mysqli_prepare(
    $conn,
    "SELECT id, type, category, amount, created_at
     FROM transactions_demo
     WHERE user_code = ?
     ORDER BY id DESC
     LIMIT 20"
);
mysqli_stmt_bind_param($stmt, "s", $user_code);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($r = mysqli_fetch_assoc($res)) {
    $transactions[] = $r;
}
mysqli_stmt_close($stmt);
?>

<!-- ================= PAGE CONTENT ================= -->

<?php if ($flash): ?>
  <div class="alert alert-success"><?php echo h($flash); ?></div>
<?php endif; ?>

<?php if ($error): ?>
  <div class="alert alert-danger"><?php echo h($error); ?></div>
<?php endif; ?>

<div class="row g-4">

  <div class="col-lg-4">

    <div class="card p-3 mb-3">
      <h6>Wallet Balance</h6>
      <h2><?php echo h(human_money($balance)); ?></h2>
      <div class="small-muted mt-2">Wallet Address</div>
      <div class="bg-light p-2 rounded">
        <?php echo h($user['trust_wallet_address'] ?: 'Not set'); ?>
      </div>
    </div>

    <div class="card p-3 mb-3">
      <h6>Add Balance / Top-Up</h6>
      <small class="text-muted">Minimum $50, multiples of $50</small>

      <form method="post" class="mt-2">
        <input type="hidden" name="action" value="add_balance">
        <input type="hidden" name="csrf" value="<?php echo h($_SESSION['csrf']); ?>">

        <div class="mb-2">
          <input type="number"
                 name="amount"
                 min="50"
                 step="50"
                 class="form-control"
                 placeholder="50, 100, 150..."
                 required>
        </div>

        <button class="btn btn-success w-100">
          <i class="fa-solid fa-plus"></i> Add Balance
        </button>
      </form>
    </div>

    <div class="card p-3">
      <h6>Category Breakdown</h6>
      <?php foreach ($categories as $c): ?>
        <div class="d-flex justify-content-between border-bottom py-1">
          <span><?php echo h($c['category']); ?></span>
          <span><?php echo h(human_money($c['total'])); ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card p-3">
      <h6>Recent Transactions</h6>

      <table class="table table-sm mt-2">
        <thead>
          <tr>
            <th>ID</th>
            <th>Type</th>
            <th>Category</th>
            <th class="text-end">Amount</th>
            <th>Date</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$transactions): ?>
            <tr>
              <td colspan="5" class="text-muted text-center">No records</td>
            </tr>
          <?php else: foreach ($transactions as $t): ?>
            <tr>
              <td><?php echo h($t['id']); ?></td>
              <td><?php echo h($t['type']); ?></td>
              <td><?php echo h($t['category']); ?></td>
              <td class="text-end"><?php echo h(human_money($t['amount'])); ?></td>
              <td><?php echo h($t['created_at']); ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<?php include __DIR__ . '/user_footer.php'; ?>
