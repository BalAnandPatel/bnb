<?php
require_once __DIR__ . '/admin_header.php';

/* -------- CSRF -------- */
function csrf_field(){
    return '<input type="hidden" name="csrf_token" value="' . h($_SESSION['csrf_token'] ?? '') . '">';
}

function verify_csrf(){
    if (
        empty($_POST['csrf_token']) ||
        empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $_SESSION['flash_err'] = 'Invalid or expired session. Please refresh the page.';
        header('Location: transactions.php');
        exit;
    }
}

/* -------- ADD TRANSACTION -------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_transaction') {

    verify_csrf();

    $user_code = (int) ($_POST['user_code'] ?? 0);
    $type      = ($_POST['type'] ?? 'credit') === 'debit' ? 'debit' : 'credit';
    $category  = trim($_POST['category'] ?? '');
    $amount    = round((float) ($_POST['amount'] ?? 0), 2);

    if ($user_code > 0 && $amount > 0) {

        $stmt = mysqli_prepare($conn, "
            INSERT INTO transactions_demo
            (user_code, type, category, amount, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");

        mysqli_stmt_bind_param($stmt, "issd", $user_code, $type, $category, $amount);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $_SESSION['flash'] = 'Transaction added successfully.';

    } else {
        $_SESSION['flash_err'] = 'Invalid transaction data.';
    }

    header('Location: transactions.php');
    exit;
}

/* -------- FETCH TRANSACTIONS -------- */
$res = mysqli_query($conn, "
    SELECT *
    FROM transactions_demo
    ORDER BY id DESC
    LIMIT 500
");
?>

<h3 class="mb-3">Transactions</h3>

<?php if (!empty($_SESSION['flash'])): ?>
<div class="alert alert-success"><?= h($_SESSION['flash']); ?></div>
<?php unset($_SESSION['flash']); endif; ?>

<?php if (!empty($_SESSION['flash_err'])): ?>
<div class="alert alert-danger"><?= h($_SESSION['flash_err']); ?></div>
<?php unset($_SESSION['flash_err']); endif; ?>

<div class="card p-3 mb-3">
<form method="post" class="row g-2">
    <?= csrf_field(); ?>
    <input type="hidden" name="action" value="add_transaction">

    <div class="col-md-2">
        <input name="user_code" class="form-control" placeholder="User ID" required>
    </div>

    <div class="col-md-2">
        <select name="type" class="form-control">
            <option value="credit">Credit</option>
            <option value="debit">Debit</option>
        </select>
    </div>

    <div class="col-md-4">
        <input name="category" class="form-control" placeholder="Category">
    </div>

    <div class="col-md-3">
        <input name="amount" class="form-control" placeholder="Amount" required>
    </div>

    <div class="col-md-1">
        <button class="btn btn-primary w-100">Add</button>
    </div>
</form>
</div>

<div class="card p-3">
<table class="table table-sm">
<thead>
<tr>
    <th>ID</th>
    <th>User</th>
    <th>Type</th>
    <th>Category</th>
    <th class="text-end">Amount</th>
    <th>At</th>
</tr>
</thead>
<tbody>
<?php while ($t = mysqli_fetch_assoc($res)): ?>
<tr>
    <td><?= h($t['id']); ?></td>
    <td><?= h($t['user_code']); ?></td>
    <td><?= h($t['type']); ?></td>
    <td><?= h($t['category']); ?></td>
    <td class="text-end"><?= number_format($t['amount'], 2); ?></td>
    <td><?= h($t['created_at']); ?></td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
</div>

<?php require_once __DIR__ . '/admin_footer.php'; ?>
