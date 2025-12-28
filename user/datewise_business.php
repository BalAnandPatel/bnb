<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../include/db.php';

if (!isset($_SESSION['user_code'])) {
    header("Location: login.php");
    exit;
}
$user_code = $_SESSION['user_code'];

/* ========= FILTER INPUT ========= */
$from_date = $_GET['from_date'] ?? '';
$to_date   = $_GET['to_date'] ?? '';
$search_id = $_GET['search_id'] ?? '';
$level     = $_GET['level'] ?? '';
$export    = $_GET['export'] ?? '';

$where = "WHERE user_code='$user_code'";

if ($from_date && $to_date) {
    $where .= " AND DATE(created_at) BETWEEN '$from_date' AND '$to_date'";
}
if ($search_id) {
    $where .= " AND from_user='$search_id'";
}
if ($level) {
    $where .= " AND level='$level'";
}

/* ========= FETCH DATA ========= */
$rows = [];
$total = 0;

$sql = "
    SELECT from_user, level, amount, created_at
    FROM team_business
    $where
    ORDER BY created_at DESC
";
$res = mysqli_query($conn, $sql);
if ($res) {
    while ($r = mysqli_fetch_assoc($res)) {
        $rows[] = $r;
        $total += $r['amount'];
    }
}

/* ========= EXPORT EXCEL ========= */
if ($export === 'excel') {
    header("Content-Type: text/csv");
    header("Content-Disposition: attachment; filename=business_report.csv");
    echo "User ID,Level,Amount,Date\n";
    foreach ($rows as $r) {
        echo "{$r['from_user']},{$r['level']},{$r['amount']},{$r['created_at']}\n";
    }
    exit;
}

/* ========= EXPORT PDF (SIMPLE HTML PDF) ========= */
if ($export === 'pdf') {
    header("Content-Type: application/pdf");
    header("Content-Disposition: attachment; filename=business_report.pdf");
    echo "<h3>Business Report</h3>";
    echo "<table border='1' cellpadding='6' cellspacing='0'>";
    echo "<tr><th>User</th><th>Level</th><th>Amount</th><th>Date</th></tr>";
    foreach ($rows as $r) {
        echo "<tr>
                <td>{$r['from_user']}</td>
                <td>{$r['level']}</td>
                <td>{$r['amount']}</td>
                <td>{$r['created_at']}</td>
              </tr>";
    }
    echo "</table>";
    exit;
}

include 'user_header.php';
?>

<div class="container mt-4">
<div class="card p-4">

<h5>Datewise Business Report</h5>

<form method="get" class="row g-2 mb-3">
    <div class="col-md-2">
        <input type="date" name="from_date" value="<?=htmlspecialchars($from_date)?>" class="form-control">
    </div>
    <div class="col-md-2">
        <input type="date" name="to_date" value="<?=htmlspecialchars($to_date)?>" class="form-control">
    </div>
    <div class="col-md-2">
        <input type="text" name="search_id" value="<?=htmlspecialchars($search_id)?>" class="form-control" placeholder="User ID">
    </div>
    <div class="col-md-2">
        <select name="level" class="form-control">
            <option value="">All Levels</option>
            <?php for($i=1;$i<=10;$i++): ?>
                <option value="<?=$i?>" <?=($level==$i?'selected':'')?>>
                    Level <?=$i?>
                </option>
            <?php endfor; ?>
        </select>
    </div>
    <div class="col-md-4">
        <button class="btn btn-primary">Search</button>
        <a href="?<?=http_build_query($_GET + ['export'=>'excel'])?>" class="btn btn-success">Excel</a>
        <a href="?<?=http_build_query($_GET + ['export'=>'pdf'])?>" class="btn btn-danger">PDF</a>
    </div>
</form>

<div class="alert alert-info">
    <strong>Total Business:</strong> $<?=number_format($total,2)?>
</div>

<div class="table-responsive">
<table class="table table-sm table-bordered">
<tr>
    <th>User ID</th>
    <th>Level</th>
    <th>Amount</th>
    <th>Date</th>
</tr>

<?php if(empty($rows)): ?>
<tr><td colspan="4" class="text-center text-muted">No data found</td></tr>
<?php endif; ?>

<?php foreach($rows as $r): ?>
<tr>
    <td><?=htmlspecialchars($r['from_user'])?></td>
    <td><?=htmlspecialchars($r['level'])?></td>
    <td>$<?=number_format($r['amount'],2)?></td>
    <td><?=htmlspecialchars($r['created_at'])?></td>
</tr>
<?php endforeach; ?>
</table>
</div>

</div>
</div>

<?php include 'user_footer.php'; ?>
