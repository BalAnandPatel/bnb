<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__.'/../include/db.php';
if (!isset($_SESSION['user_code'])) { header("Location: login.php"); exit; }
$user_code=$_SESSION['user_code'];

$rows=[];
$res=mysqli_query($conn,"
  SELECT from_user, amount, created_at
  FROM directs_trade_profit
  WHERE user_code='$user_code'
  ORDER BY id DESC
");
if($res) while($r=mysqli_fetch_assoc($res)) $rows[]=$r;

include 'user_header.php';
?>
<div class="container mt-4">
<div class="card p-4">
<h5>Directs Trade Profit</h5>
<table class="table table-sm">
<?php foreach($rows as $r): ?>
<tr>
<td><?=htmlspecialchars($r['from_user'])?></td>
<td>$<?=number_format($r['amount'],2)?></td>
<td><?=htmlspecialchars($r['created_at'])?></td>
</tr>
<?php endforeach; ?>
</table>
</div>
</div>
<?php include 'user_footer.php'; ?>
