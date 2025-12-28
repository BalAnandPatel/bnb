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

$user_code = $_SESSION['user_code'];

// ================= FETCH USER =================
$stmt = mysqli_prepare(
    $conn,
    "SELECT name, email, is_active FROM users WHERE user_code = ?"
);

mysqli_stmt_bind_param($stmt, "s", $user_code);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

// ================= INCLUDE HEADER =================
include 'user_header.php';
?>

<!-- PAGE CONTENT -->
<div class="container mt-4">

    <div class="card p-4">
        <h5 class="mb-4">Profile Information</h5>

        <div class="mb-3">
            <label class="form-label">Full Name</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($user['name']) ?>" readonly>
        </div>

        <div class="mb-3">
            <label class="form-label">Email Address</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" readonly>
        </div>

        <div class="mb-3">
    <label class="form-label">Account Status</label>
    <input 
        type="text"
        class="form-control"
        value="<?= ($user['is_active'] == 1 ? 'Active' : 'Inactive') ?>"
        readonly
    >
</div>



        <div class="alert alert-info mt-4">
            For any profile update, please contact the administrator.
        </div>
    </div>

</div>

<?php include 'user_footer.php'; ?>
