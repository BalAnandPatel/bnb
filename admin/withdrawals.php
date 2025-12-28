<?php
// ================= ADMIN WITHDRAWALS (FINAL) =================
require_once __DIR__ . '/admin_header.php'; // session + auth + db
//session_start();

/* ================= ADMIN AUTH ================= */
// if (empty($_SESSION['admin_username'])) {
//     header("Location: admin_login.php");
//     exit;
// }11

/* ================= CSRF ================= */
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}

function h($s){ return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8'); }
function csrf(){ return '<input type="hidden" name="csrf_token" value="'.h($_SESSION['csrf_token']).'">'; }
function verify_csrf(){
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Invalid CSRF');
    }
}
function flash($k,$v=null){
    if ($v===null){
        if(isset($_SESSION[$k])){ $m=$_SESSION[$k]; unset($_SESSION[$k]); return $m; }
        return null;
    }
    $_SESSION[$k]=$v;
}

/* ================= APPROVE / REJECT ================= */
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action'] ?? '')==='process') {

    verify_csrf();

    $wid    = (int)($_POST['withdrawal_id'] ?? 0);
    $do     = ($_POST['do']==='reject') ? 'reject' : 'approve';
    $note   = trim($_POST['note'] ?? '');
    $admin  = $_SESSION['admin_username'];

    if ($wid <= 0) {
        flash('err','Invalid request');
        header('Location: withdrawals.php'); exit;
    }

    // FETCH WITHDRAWAL
    $q = mysqli_prepare($conn,"
        SELECT id,user_code,amount,status
        FROM withdrawals_demo
        WHERE id=? LIMIT 1
    ");
    mysqli_stmt_bind_param($q,"i",$wid);
    mysqli_stmt_execute($q);
    mysqli_stmt_bind_result($q,$id,$user,$amt,$status);
    mysqli_stmt_fetch($q);
    mysqli_stmt_close($q);

    if (!$id || $status!=='pending') {
        flash('err','Already processed');
        header('Location: withdrawals.php'); exit;
    }

    mysqli_begin_transaction($conn);

    try {

        if ($do==='approve') {

            /* ===== LOCK WALLET OR CREATE ===== */
            $w = mysqli_prepare($conn,"
                SELECT balance FROM wallet_balance
                WHERE user_code=? FOR UPDATE
            ");
            mysqli_stmt_bind_param($w,"s",$user);
            mysqli_stmt_execute($w);
            mysqli_stmt_bind_result($w,$bal);

            if (!mysqli_stmt_fetch($w)) {
                mysqli_stmt_close($w);

                // AUTO CREATE WALLET
                $c = mysqli_prepare($conn,"
                    INSERT INTO wallet_balance (user_code, balance)
                    VALUES (?, 0.00)
                ");
                mysqli_stmt_bind_param($c,"s",$user);
                mysqli_stmt_execute($c);
                mysqli_stmt_close($c);

                $bal = 0.00;
            } else {
                mysqli_stmt_close($w);
            }

            if ($bal < $amt) {
                throw new Exception('Insufficient balance');
            }

            /* ===== DEBIT WALLET ===== */
            $u = mysqli_prepare($conn,"
                UPDATE wallet_balance
                SET balance = balance - ?
                WHERE user_code=?
            ");
            mysqli_stmt_bind_param($u,"ds",$amt,$user);
            mysqli_stmt_execute($u);
            mysqli_stmt_close($u);

            /* ===== TRANSACTION ENTRY ===== */
            $t = mysqli_prepare($conn,"
                INSERT INTO transactions_demo
                (user_code,type,category,amount,created_at)
                VALUES (?, 'debit','withdrawal',?, NOW())
            ");
            mysqli_stmt_bind_param($t,"sd",$user,$amt);
            mysqli_stmt_execute($t);
            mysqli_stmt_close($t);

            /* ===== COMPLETE WITHDRAWAL ===== */
            $c = mysqli_prepare($conn,"
                UPDATE withdrawals_demo
                SET status='completed',
                    processed_at=NOW(),
                    processed_by=?,
                    admin_note=?
                WHERE id=?
            ");
            mysqli_stmt_bind_param($c,"ssi",$admin,$note,$wid);
            mysqli_stmt_execute($c);
            mysqli_stmt_close($c);

        } else {

            /* ===== REJECT ONLY ===== */
            $r = mysqli_prepare($conn,"
                UPDATE withdrawals_demo
                SET status='rejected',
                    processed_at=NOW(),
                    processed_by=?,
                    admin_note=?
                WHERE id=?
            ");
            mysqli_stmt_bind_param($r,"ssi",$admin,$note,$wid);
            mysqli_stmt_execute($r);
            mysqli_stmt_close($r);
        }

        mysqli_commit($conn);
        flash('ok','Withdrawal processed successfully');

    } catch (Exception $e) {

        mysqli_rollback($conn);
        flash('err',$e->getMessage());
    }

    header('Location: withdrawals.php'); exit;
}

/* ================= FETCH LIST ================= */
$res = mysqli_query($conn,"
    SELECT id,user_code,amount,wallet_address,status,requested_at
    FROM withdrawals_demo
    ORDER BY id DESC
    LIMIT 500
");
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Withdrawals – Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-3">

<h3>Withdrawals</h3>

<?php if($m=flash('ok')): ?>
<div class="alert alert-success"><?=h($m)?></div>
<?php endif; ?>
<?php if($m=flash('err')): ?>
<div class="alert alert-danger"><?=h($m)?></div>
<?php endif; ?>

<table class="table table-bordered table-sm">
<thead>
<tr>
<th>ID</th><th>User</th><th>Amount</th><th>Wallet</th>
<th>Status</th><th>Requested</th><th>Action</th>
</tr>
</thead>
<tbody>
<?php while($w=mysqli_fetch_assoc($res)): ?>
<tr>
<td><?=h($w['id'])?></td>
<td><?=h($w['user_code'])?></td>
<td><?=number_format($w['amount'],2)?></td>
<td><?=h($w['wallet_address'])?></td>
<td><?=h($w['status'])?></td>
<td><?=h($w['requested_at'])?></td>
<td>
<?php if($w['status']==='pending'): ?>
<form method="post" class="d-flex gap-1">
<?=csrf()?>
<input type="hidden" name="action" value="process">
<input type="hidden" name="withdrawal_id" value="<?=h($w['id'])?>">
<input type="text" name="note" class="form-control form-control-sm" placeholder="Note">
<button name="do" value="approve" class="btn btn-success btn-sm">Approve</button>
<button name="do" value="reject" class="btn btn-danger btn-sm">Reject</button>
</form>
<?php else: ?>
<?=ucfirst(h($w['status']))?>
<?php endif; ?>
</td>
</tr>
<?php endwhile; ?>
</tbody>
</table>

</body>
</html>

<?php mysqli_close($conn); ?>
