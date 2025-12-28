<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__.'/../include/db.php';

if (!isset($_SESSION['user_code'])) { header("Location: login.php"); exit; }
$user_code = $_SESSION['user_code'];

$rows = [];
$res = mysqli_query($conn,"
    SELECT level, SUM(amount) total_business
    FROM team_business
    WHERE user_code='$user_code'
    GROUP BY level
    ORDER BY level ASC
");
if($res) while($r=mysqli_fetch_assoc($res)) $rows[]=$r;

include 'user_header.php';
?>
<div class="container mt-4">
<div class="card p-4">
<h5>Team Business Report</h5>

<table class="table table-sm">
<tr><th>Level</th><th>Total Business</th></tr>
<?php foreach($rows as $r): ?>
<tr>
<td>Level <?=htmlspecialchars($r['level'])?></td>
<td>$<?=number_format($r['total_business'],2)?></td>
</tr>
<?php endforeach; ?>
</table>

</div>
</div>
<?php include 'user_footer.php'; ?>
