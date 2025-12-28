<?php
require_once __DIR__ . '/admin_header.php';

// Default dates
$from_date = $_GET['from_date'] ?? '';
$to_date   = $_GET['to_date'] ?? '';
?>

<h4 class="mb-3">Date-wise Business Report</h4>

<div class="card p-3 mb-3">
    <form method="get" class="row g-2">
        <div class="col-12 col-md-4">
            <label class="form-label">From Date</label>
            <input type="date" name="from_date" class="form-control"
                   value="<?= h($from_date) ?>" required>
        </div>

        <div class="col-12 col-md-4">
            <label class="form-label">To Date</label>
            <input type="date" name="to_date" class="form-control"
                   value="<?= h($to_date) ?>" required>
        </div>

        <div class="col-12 col-md-4 d-flex align-items-end">
            <button class="btn btn-primary w-100">Get Report</button>
        </div>
    </form>
</div>

<?php
$total_business = 0;
if ($from_date && $to_date):
    $res = mysqli_query($conn, "
        SELECT user_code, SUM(amount) AS total
        FROM team_business
        WHERE DATE(created_at) BETWEEN '$from_date' AND '$to_date'
        GROUP BY user_code
        ORDER BY total DESC
    ");
?>

<div class="card p-3">
    <div class="table-responsive">
        <table class="table table-sm table-bordered">
            <tr class="table-light">
                <th>User Code</th>
                <th>Total Business</th>
            </tr>

            <?php while ($r = mysqli_fetch_assoc($res)):
                $total_business += $r['total'];
            ?>
            <tr>
                <td><?= h($r['user_code']) ?></td>
                <td><?= number_format($r['total'], 2) ?></td>
            </tr>
            <?php endwhile; ?>

            <tr class="table-success fw-bold">
                <td>Total</td>
                <td><?= number_format($total_business, 2) ?></td>
            </tr>
        </table>
    </div>
</div>

<?php endif; ?>

<?php require_once __DIR__ . '/admin_footer.php'; ?>
