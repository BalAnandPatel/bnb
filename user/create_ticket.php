<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../include/db.php';

if (!isset($_SESSION['user_code'])) {
    header("Location: login.php");
    exit;
}
$user_code = $_SESSION['user_code'];

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);

    if ($subject && $message) {
        $stmt = mysqli_prepare($conn,"
            INSERT INTO support_tickets (user_code, subject, message)
            VALUES (?, ?, ?)
        ");
        mysqli_stmt_bind_param($stmt,'sss',$user_code,$subject,$message);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $msg = "Ticket submitted successfully.";
    }
}

include 'user_header.php';
?>

<div class="container mt-4">
<div class="card p-4">
<h5>Create Support Ticket</h5>

<?php if($msg): ?>
<div class="alert alert-success"><?=$msg?></div>
<?php endif; ?>

<form method="post">
    <div class="mb-3">
        <label class="form-label">Subject</label>
        <input name="subject" class="form-control" required>
    </div>

    <div class="mb-3">
        <label class="form-label">Message</label>
        <textarea name="message" class="form-control" rows="5" required></textarea>
    </div>

    <button class="btn btn-primary">Submit Ticket</button>
</form>
</div>
</div>

<?php include 'user_footer.php'; ?>
