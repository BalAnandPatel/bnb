<?php
$current_menu = 'profile';
include 'user_header.php';

/* ================= AUTH ================= */
if (!isset($_SESSION['user_code'])) {
    header("Location: login.php");
    exit;
}
$user_code = $_SESSION['user_code'];

/* ================= HELPERS ================= */
if (!function_exists('clean')) {
    function clean($v){
        return trim((string)$v);
    }
}
if (!function_exists('h')) {
    function h($s){
        return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    }
}

/* ================= CSRF ================= */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
function csrf_field(){
    return '<input type="hidden" name="csrf_token" value="'.$_SESSION['csrf_token'].'">';
}
function verify_csrf(){
    if (
        !isset($_POST['csrf_token']) ||
        $_POST['csrf_token'] !== $_SESSION['csrf_token']
    ) {
        die('Invalid CSRF token');
    }
}

$ok  = '';
$err = '';

/* ================= FETCH WALLET ================= */
$stmt = mysqli_prepare(
    $conn,
    "SELECT trust_wallet_address
     FROM users
     WHERE user_code = ?
     LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "s", $user_code);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

/* ================= UPDATE WALLET ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $wallet = clean($_POST['trust_wallet_address'] ?? '');

    if ($wallet === '') {
        $err = 'Wallet address is required.';
    } elseif (strlen($wallet) < 20) {
        $err = 'Invalid wallet address.';
    } else {

        $upd = mysqli_prepare(
            $conn,
            "UPDATE users
             SET trust_wallet_address = ?
             WHERE user_code = ?"
        );
        mysqli_stmt_bind_param($upd, "ss", $wallet, $user_code);

        if (mysqli_stmt_execute($upd)) {
            $ok = 'Wallet address updated successfully.';
            $user['trust_wallet_address'] = $wallet;
        } else {
            $err = 'Failed to update wallet address.';
        }
        mysqli_stmt_close($upd);
    }
}
?>

<h6 class="mb-3">USDT BEP-20 Wallet Address</h6>

<?php if ($ok): ?>
  <div class="alert alert-success"><?= h($ok) ?></div>
<?php endif; ?>

<?php if ($err): ?>
  <div class="alert alert-danger"><?= h($err) ?></div>
<?php endif; ?>

<div class="card p-3">
<form method="post" autocomplete="off">
    <?= csrf_field(); ?>

    <label class="form-label">USDT BEP-20 Address</label>
    <input
        type="text"
        name="trust_wallet_address"
        class="form-control"
        placeholder="Enter USDT BEP-20 wallet address"
        value="<?= h($user['trust_wallet_address'] ?? '') ?>"
        required
    >

    <div class="small text-warning mt-2">
        ⚠️ Make sure this is a <strong>BEP-20 (BSC)</strong> address.  
        Wrong address may cause permanent loss.
    </div>

    <button class="btn btn-primary mt-3">
        <i class="fa-solid fa-wallet"></i> Update Wallet
    </button>
</form>
</div>

<?php include 'user_footer.php'; ?>
