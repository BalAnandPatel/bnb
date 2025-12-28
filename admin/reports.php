<?php
require_once __DIR__ . '/admin_header.php';

/* CSV EXPORT */
if (isset($_GET['export']) && $_GET['export'] === 'tx') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="transactions.csv"');

    $out = fopen('php://output','w');
    fputcsv($out, ['ID','User','Type','Category','Amount','Date']);

    $r = mysqli_query($conn,"
        SELECT id,user_code,type,category,amount,created_at 
        FROM transactions_demo
    ");

    while ($row = mysqli_fetch_assoc($r)) {
        fputcsv($out, $row);
    }

    fclose($out);
    exit;
}

/* SUMMARY */
$u = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM users"));
$t = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c, IFNULL(SUM(amount),0) t FROM transactions_demo"));
$w = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c, IFNULL(SUM(amount),0) t FROM withdrawals_demo"));
?>

<h4 class="mb-4">Reports</h4>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card p-3">
            <small>Users</small>
            <h4><?= (int)$u['c'] ?></h4>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card p-3">
            <small>Transactions</small>
            <h4><?= (int)$t['c'] ?> (<?= human_money($t['t']) ?>)</h4>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card p-3">
            <small>Withdrawals</small>
            <h4><?= (int)$w['c'] ?> (<?= human_money($w['t']) ?>)</h4>
        </div>
    </div>
</div>

<div class="card p-3 mb-3">
    <a href="?export=tx" class="btn btn-primary btn-sm">
        Export Transactions CSV
    </a>
</div>

<div class="card p-3">
    <h6>Quick Links</h6>
    <a class="btn btn-outline-primary btn-sm" href="team_business_report.php">Team Business</a>
    <a class="btn btn-outline-primary btn-sm" href="datewise_business.php">Date-wise Business</a>
</div>

<?php require_once __DIR__ . '/admin_footer.php'; ?>
