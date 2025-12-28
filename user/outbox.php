<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../include/db.php';

if (!isset($_SESSION['user_code'])) {
    header("Location: login.php");
    exit;
}
$user_code = $_SESSION['user_code'];

$rows = [];
$res = mysqli_query($conn,"
    SELECT subject, status, created_at
    FROM support_tickets
    WHERE user_code='$user_code'
    ORDER BY id DESC
");
if($res) while($r=mysqli_fetch_assoc($res)) $rows[]=$r;

include 'user_header.php';
?>

<div class="container mt-4">
<div class="card p-4">
<h5>Outbox (My Tickets)</h5>

<table class="table table-sm">
<tr>
    <th>Subject</th>
    <th>Status</th>
    <th>Date</th>
</tr>

<?php foreach($rows as $r): ?>
<tr>
    <td><?=htmlspecialchars($r['subject'])?></td>
    <td>
        <span class="badge bg-<?=($r['status']=='open'?'warning':'success')?>"><?=htmlspecialchars($r['status'])?></span>
    </td>
    <td><?=htmlspecialchars($r['created_at'])?></td>
</tr>
<?php endforeach; ?>
</table>

</div>
</div>

<?php include 'user_footer.php'; ?>
