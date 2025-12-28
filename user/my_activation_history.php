<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../include/db.php';

if (!isset($_SESSION['user_code'])) {
    header("Location: login.php");
    exit;
}

$user_code = $_SESSION['user_code'];
$rows = [];

/* ✅ FETCH INVESTMENT HISTORY */
$stmt = $conn->prepare(
    "SELECT 
        investment_id,
        amount,
        type,
        daily_roi_percent,
        daily_roi_amount,
        trading_cap,
        working_cap,
        event,
        remarks,
        created_at
     FROM investment_history
     WHERE user_code = ?
     ORDER BY id DESC"
);

$stmt->bind_param("s", $user_code);
$stmt->execute();
$stmt->bind_result(
    $investment_id,
    $amount,
    $type,
    $roi_percent,
    $roi_amount,
    $trading_cap,
    $working_cap,
    $event,
    $remarks,
    $created_at
);

while ($stmt->fetch()) {
    $rows[] = [
        'investment_id' => $investment_id,
        'amount'        => $amount,
        'type'          => $type,
        'roi_percent'   => $roi_percent,
        'roi_amount'    => $roi_amount,
        'trading_cap'   => $trading_cap,
        'working_cap'   => $working_cap,
        'event'         => $event,
        'remarks'       => $remarks,
        'created_at'    => $created_at
    ];
}
$stmt->close();

include 'user_header.php';
?>

<div class="container mt-4">
<div class="card p-4">
<h5>Investment History</h5>

<div class="table-responsive mt-3">
<table class="table table-bordered table-sm align-middle">
<thead class="table-light">
<tr>
    <th>#</th>
    <th>Investment ID</th>
    <th>Amount</th>
    <th>Type</th>
    <th>Daily ROI</th>
    <th>Trading Cap</th>
    <th>Working Cap</th>
    <th>Event</th>
    <th>Date</th>
</tr>
</thead>
<tbody>

<?php if (empty($rows)): ?>
<tr>
    <td colspan="9" class="text-center text-muted">
        No investment history found
    </td>
</tr>
<?php else: $i=1; foreach ($rows as $r): ?>
<tr>
    <td><?= $i++ ?></td>
    <td><?= htmlspecialchars($r['investment_id']) ?></td>
    <td>$<?= number_format($r['amount'], 2) ?></td>
    <td>
        <span class="badge bg-<?= $r['type']=='join' ? 'primary' : 'info' ?>">
            <?= ucfirst($r['type']) ?>
        </span>
    </td>
    <td>
        <?= $r['roi_percent'] ?>%  
        ($<?= number_format($r['roi_amount'], 4) ?>/day)
    </td>
    <td>$<?= number_format($r['trading_cap'], 2) ?></td>
    <td>$<?= number_format($r['working_cap'], 2) ?></td>
    <td><?= htmlspecialchars($r['event']) ?></td>
    <td><?= htmlspecialchars($r['created_at']) ?></td>
</tr>
<?php endforeach; endif; ?>

</tbody>
</table>
</div>

</div>
</div>

<?php include 'user_footer.php'; ?>
