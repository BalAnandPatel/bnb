<?php
$tickets = [];

$sql = "
    SELECT id, user_code, subject, status, priority, created_at
    FROM support_tickets
    $where
    ORDER BY id DESC
";

$res = mysqli_query($conn, $sql);
while ($r = mysqli_fetch_assoc($res)) {
    $tickets[] = $r;
}
?>

<h4 class="mb-3"><?= h($title) ?></h4>

<div class="card p-3">
<table class="table table-sm table-bordered">
<thead class="table-light">
<tr>
    <th>ID</th>
    <th>User</th>
    <th>Subject</th>
    <th>Status</th>
    <th>Priority</th>
    <th>Date</th>
    <th>Action</th>
</tr>
</thead>
<tbody>

<?php if (empty($tickets)): ?>
<tr>
    <td colspan="7" class="text-center text-muted">No tickets found</td>
</tr>
<?php endif; ?>

<?php foreach ($tickets as $t): ?>
<tr>
    <td><?= $t['id'] ?></td>
    <td><?= h($t['user_code']) ?></td>
    <td><?= h($t['subject']) ?></td>
    <td>
        <span class="badge bg-<?=
            $t['status'] === 'open' ? 'warning' :
            ($t['status'] === 'replied' ? 'info' : 'success')
        ?>">
            <?= h($t['status']) ?>
        </span>
    </td>
    <td><?= h($t['priority'] ?? 'normal') ?></td>
    <td><?= h($t['created_at']) ?></td>
    <td>
        <a href="view_ticket.php?id=<?= $t['id'] ?>" class="btn btn-sm btn-primary">
            View
        </a>
    </td>
</tr>
<?php endforeach; ?>

</tbody>
</table>
</div>
