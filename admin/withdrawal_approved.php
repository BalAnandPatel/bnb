<?php
require_once __DIR__ . '/admin_header.php';

if (!isset($_GET['id'])) {
    header("Location: withdrawal_pending.php");
    exit;
}

$id = (int)$_GET['id'];

// Fetch withdrawal
$res = mysqli_query($conn, "SELECT * FROM withdrawals WHERE id=$id AND status='pending'");
$withdrawal = mysqli_fetch_assoc($res);

if (!$withdrawal) {
    echo "<div class='alert alert-danger'>Invalid withdrawal request.</div>";
    require_once __DIR__ . '/admin_footer.php';
    exit;
}

// Approve withdrawal
mysqli_query($conn, "
    UPDATE withdrawals 
    SET status='approved'
    WHERE id=$id
");

?>

<h4 class="mb-3">Withdrawal Approved</h4>

<div class="card p-3">
    <table class="table table-sm">
        <tr>
            <th>User</th>
            <td><?= h($withdrawal['user_code']) ?></td>
        </tr>
        <tr>
            <th>Amount</th>
            <td><?= h($withdrawal['amount']) ?></td>
        </tr>
        <tr>
            <th>Status</th>
            <td><span class="badge bg-success">Approved</span></td>
        </tr>
    </table>

    <a href="withdrawals_pending.php" class="btn btn-primary btn-sm mt-2">
        Back to Pending Withdrawals
    </a>
</div>

<?php require_once __DIR__ . '/admin_footer.php'; ?>
