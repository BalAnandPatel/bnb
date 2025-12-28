<?php
// ================= SESSION =================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ================= DB =================
require_once __DIR__ . '/../include/db.php';

// ================= AUTH =================
if (!isset($_SESSION['user_code'])) {
    header("Location: login.php");
    exit;
}

// ================= FETCH ALL ACTIVATION HISTORY =================
$history = [];
$res = mysqli_query($conn, "
    SELECT user_code, amount, status, created_at
    FROM activation_history
    ORDER BY id DESC
");

while ($row = mysqli_fetch_assoc($res)) {
    $history[] = $row;
}

// ================= INCLUDE HEADER =================
include 'user_header.php';
?>

<div class="container mt-4">
    <div class="card p-4">
        <h5 class="mb-4">Activation History</h5>

        <div class="table-responsive">
            <table class="table table-bordered table-sm">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>User Code</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($history)): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted">No activation history found</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($history as $i => $h): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= htmlspecialchars($h['user_code']) ?></td>
                        <td>$<?= number_format($h['amount'], 2) ?></td>
                        <td>
                            <span class="badge bg-<?= $h['status']=='active'?'success':'secondary' ?>">
                                <?= htmlspecialchars(ucfirst($h['status'])) ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($h['created_at']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'user_footer.php'; ?>
