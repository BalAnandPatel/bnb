<?php
require_once __DIR__ . '/admin_header.php';

$res = mysqli_query($conn, "
    SELECT user_code,
           COUNT(*) AS total_entries,
           SUM(amount) AS total_income
    FROM level_income
    GROUP BY user_code
    ORDER BY total_income DESC
");
?>

<h4 class="mb-3">Level Income Manager</h4>

<div class="card p-3">
<div class="table-responsive">
<table class="table table-bordered table-sm align-middle">
<thead class="table-light">
<tr>
    <th>User Code</th>
    <th>Total Entries</th>
    <th>Total Level Income</th>
    <th>Action</th>
</tr>
</thead>
<tbody>

<?php if(mysqli_num_rows($res) === 0): ?>
<tr>
    <td colspan="4" class="text-center text-muted">No data found</td>
</tr>
<?php endif; ?>

<?php while($r = mysqli_fetch_assoc($res)): ?>
<tr>
    <td><?= h($r['user_code']) ?></td>
    <td><?= h($r['total_entries']) ?></td>
    <td><?= number_format($r['total_income'],2) ?></td>
    <td>
        <a href="level_income_view.php?user=<?= h($r['user_code']) ?>"
           class="btn btn-sm btn-primary">
           View Details
        </a>
    </td>
</tr>
<?php endwhile; ?>

</tbody>
</table>
</div>
</div>

<?php require_once __DIR__ . '/admin_footer.php'; ?>
