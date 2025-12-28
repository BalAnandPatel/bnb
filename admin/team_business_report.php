<?php
require_once __DIR__ . '/admin_header.php';
?>

<h4 class="mb-3">Team Business Report</h4>

<div class="card p-3">
<?php
$res = mysqli_query($conn, "
    SELECT user_code, SUM(amount) AS total
    FROM team_business
    GROUP BY user_code
");
?>
<table class="table table-sm table-bordered">
    <tr>
        <th>User</th>
        <th>Total Business</th>
    </tr>
    <?php while ($r = mysqli_fetch_assoc($res)): ?>
    <tr>
        <td><?= h($r['user_code']) ?></td>
        <td><?= h(number_format($r['total'], 2)) ?></td>
    </tr>
    <?php endwhile; ?>
</table>
</div>

<?php require_once __DIR__ . '/admin_footer.php'; ?>
