<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__.'/../include/db.php';

if (!isset($_SESSION['user_code'])) { header("Location: login.php"); exit; }
$user_code = $_SESSION['user_code'];

$rows = [];
$res = mysqli_query($conn,"
    SELECT user_code, sponsor_code, level, created_at
    FROM genealogy
    WHERE root_code='$user_code'
    ORDER BY level ASC, id ASC
");
if($res) while($r=mysqli_fetch_assoc($res)) $rows[]=$r;

include 'user_header.php';
?>
<div class="container mt-4">
<div class="card p-4">
<h5>Genealogy</h5>

<table class="table table-sm">
<tr><th>User</th><th>Sponsor</th><th>Level</th><th>Date</th></tr>
<?php foreach($rows as $r): ?>
<tr>
<td><?=htmlspecialchars($r['user_code'])?></td>
<td><?=htmlspecialchars($r['sponsor_code'])?></td>
<td><?=htmlspecialchars($r['level'])?></td>
<td><?=htmlspecialchars($r['created_at'])?></td>
</tr>
<?php endforeach; ?>
</table>

</div>
</div>
<?php include 'user_footer.php'; ?>
