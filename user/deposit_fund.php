<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../include/db.php';

if (!isset($_SESSION['user_code'])) {
    header("Location: login.php");
    exit;
}

$user_code = $_SESSION['user_code'];

/* FLASH MESSAGE */
$message = $_SESSION['deposit_msg'] ?? '';
unset($_SESSION['deposit_msg']);

/* ================= HANDLE DEPOSIT ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $amount = floatval($_POST['amount']);

    /* ================= VALIDATION ================= */
    if ($amount < 50) {
        $_SESSION['deposit_msg'] = "<div class='alert alert-danger'>
            Minimum deposit amount is $50
        </div>";
    }
    elseif ($amount % 50 != 0) {
        $_SESSION['deposit_msg'] = "<div class='alert alert-danger'>
            Deposit amount must be in multiples of $50 (50, 100, 150...)
        </div>";
    }
    else {

        /* CHECK FIRST INVESTMENT */
        $stmt = $conn->prepare(
            "SELECT COUNT(*) FROM investment WHERE user_code=?"
        );
        $stmt->bind_param("s", $user_code);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();

        $is_first = ($count == 0);
        $type = $is_first ? 'join' : 'retopup';

        /* START TIME RULE */
        $start_after = $is_first
            ? date('Y-m-d H:i:s', strtotime('+48 hours'))
            : date('Y-m-d H:i:s', strtotime('+24 hours'));

        /* ROI CALCULATION */
        $daily_roi_percent = 0.50;
        $daily_roi_amount  = round($amount * 0.005, 4);

        $trading_cap = $amount * 2;
        $working_cap = $amount * 3;

        /* INSERT INTO INVESTMENT */
        $stmt = $conn->prepare(
            "INSERT INTO investment
            (user_code, amount, type,
             daily_roi_percent, daily_roi_amount,
             total_days, trading_cap, working_cap,
             start_after, status)
            VALUES (?, ?, ?, ?, ?, 200, ?, ?, ?, 'pending')"
        );

        $stmt->bind_param(
            "sdsdddds",
            $user_code,
            $amount,
            $type,
            $daily_roi_percent,
            $daily_roi_amount,
            $trading_cap,
            $working_cap,
            $start_after
        );

        if ($stmt->execute()) {

            $investment_id = $stmt->insert_id;
            $stmt->close();

            /* INSERT INTO INVESTMENT HISTORY */
            $h = $conn->prepare(
                "INSERT INTO investment_history
                (investment_id, user_code, amount, type,
                 daily_roi_percent, daily_roi_amount,
                 total_days, trading_cap, working_cap,
                 event, remarks)
                VALUES (?, ?, ?, ?, ?, ?, 200, ?, ?, 'created', 'Fund deposited')"
            );

            $h->bind_param(
                "isssdddd",
                $investment_id,
                $user_code,
                $amount,
                $type,
                $daily_roi_percent,
                $daily_roi_amount,
                $trading_cap,
                $working_cap
            );
            $h->execute();
            $h->close();

            /* ACTIVATE USER (ONLY FIRST TIME) */
            if ($is_first) {
                $conn->query(
                    "UPDATE users SET is_activated=1 WHERE user_code='$user_code'"
                );
            }

            $_SESSION['deposit_msg'] = "<div class='alert alert-success'>
                Deposit successful. Trading income will start after activation time.
            </div>";

        } else {
            $_SESSION['deposit_msg'] = "<div class='alert alert-danger'>
                Something went wrong. Try again.
            </div>";
        }
    }

    /* 🔥 POST → REDIRECT → GET */
    header("Location: deposit_fund.php");
    exit;
}

include 'user_header.php';
?>

<div class="container mt-4">
<div class="card p-4">
<h5>Deposit Fund</h5>

<?= $message ?>

<form method="post">
  <div class="mb-3">
    <label class="form-label">Amount</label>
    <input type="number"
           name="amount"
           class="form-control"
           min="50"
           step="50"
           placeholder="50, 100, 150..."
           required>
  </div>
  <button class="btn btn-primary">Submit Request</button>
</form>

</div>
</div>

<?php include 'user_footer.php'; ?>
