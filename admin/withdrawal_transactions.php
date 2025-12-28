<?php
require_once __DIR__ . '/admin_header.php';

// fetch all withdrawal history
$res = mysqli_query($conn,"
    SELECT *
    FROM withdrawals
    ORDER BY id DESC
");
?>

<h4 class="mb-4">Withdrawal Transactions (History)</h4>

<div class="card p-3">
    <div class="table-responsive">
        <table class="table table-sm table-bordered align-middle">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>User</th>
                    <th>Type</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
            <?php if (mysqli_num_rows($res) > 0): ?>
                <?php while ($r = mysqli_fetch_assoc($res)): ?>
                <tr>
                    <td><?= (int)$r['id'] ?></td>
                    <td><?= h($r['user_code']) ?></td>
                    <td>
                        <?php if ($r['type'] === 'working'): ?>
                            <span class="badge bg-info">Working</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">Trading</span>
                        <?php endif; ?>
                    </td>
                    <td><?= human_money($r['amount']) ?></td>
                    <td>
                        <?php if ($r['status'] === 'approved'): ?>
                            <span class="badge bg-success">Approved</span>
                        <?php elseif ($r['status'] === 'rejected'): ?>
                            <span class="badge bg-danger">Rejected</span>
                        <?php else: ?>
                            <span class="badge bg-warning text-dark">Pending</span>
                        <?php endif; ?>
                    </td>
                    <td><?= h($r['created_at']) ?></td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" class="text-center text-muted">
                        No withdrawal records found
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/admin_footer.php'; ?>
