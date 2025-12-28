<?php
$current_menu = 'kyc';
include 'user_header.php';

/* ---------- AUTH ---------- */
if (!isset($_SESSION['user_code'])) {
    header("Location: login.php");
    exit;
}
$user_code = $_SESSION['user_code'];

/* ---------- HELPERS ---------- */
function clean($s){ return trim((string)$s); }

/* ---------- CSRF ---------- */
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = md5(uniqid(mt_rand(), true));
}
function csrf_field(){
    return '<input type="hidden" name="csrf_token" value="'.h($_SESSION['csrf_token']).'">';
}
function verify_csrf(){
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Invalid CSRF');
    }
}

/* ---------- FETCH USER ---------- */
$stmt = mysqli_prepare($conn,"
    SELECT name,email,
           kyc_status,kyc_id_type,kyc_id_number,
           kyc_front,kyc_back,kyc_selfie
    FROM users
    WHERE user_code=?
    LIMIT 1
");
mysqli_stmt_bind_param($stmt,"s",$user_code);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$user) {
    exit('User not found');
}

/* ---------- SUBMIT KYC ---------- */
$ok = ''; 
$err = '';

if ($_SERVER['REQUEST_METHOD']==='POST'
    && ($_POST['action'] ?? '') === 'submit_kyc') {

    verify_csrf();

    if ($user['kyc_status'] === 'approved') {
        $err = 'Your KYC is already approved.';
    } else {

        $id_type   = clean($_POST['id_type'] ?? '');
        $id_number = clean($_POST['id_number'] ?? '');

        if ($id_type === '' || $id_number === '') {
            $err = 'ID type and number are required.';
        } else {

            $upload_dir = __DIR__ . '/../uploads/kyc/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            function upload_file($key, $dir){
                if (!isset($_FILES[$key]) || $_FILES[$key]['error'] !== UPLOAD_ERR_OK) {
                    return null;
                }
                $ext  = strtolower(pathinfo($_FILES[$key]['name'], PATHINFO_EXTENSION));
                $name = uniqid($key.'_').'.'.$ext;
                move_uploaded_file($_FILES[$key]['tmp_name'], $dir.$name);
                return 'uploads/kyc/'.$name;
            }

            $front  = upload_file('front',  $upload_dir);
            $back   = upload_file('back',   $upload_dir);
            $selfie = upload_file('selfie', $upload_dir);

            $stmt = mysqli_prepare($conn,"
                UPDATE users SET
                    kyc_id_type=?,
                    kyc_id_number=?,
                    kyc_front=COALESCE(?,kyc_front),
                    kyc_back=COALESCE(?,kyc_back),
                    kyc_selfie=COALESCE(?,kyc_selfie),
                    kyc_status='pending',
                    kyc_submitted_at=NOW()
                WHERE user_code=?
            ");
            mysqli_stmt_bind_param(
                $stmt,"ssssss",
                $id_type,$id_number,$front,$back,$selfie,$user_code
            );

            if (mysqli_stmt_execute($stmt)) {
                $ok = 'KYC submitted successfully. Status: Pending approval.';
                $user['kyc_status'] = 'pending';
            } else {
                $err = 'Failed to submit KYC.';
            }
            mysqli_stmt_close($stmt);
        }
    }
}
?>

<!-- ✅ DASHBOARD CONTENT ONLY -->

<h5 class="mb-3">KYC Verification</h5>
<p class="text-muted">Verify your identity to enable withdrawals</p>

<?php if($ok): ?>
  <div class="alert alert-success"><?=h($ok)?></div>
<?php endif; ?>
<?php if($err): ?>
  <div class="alert alert-danger"><?=h($err)?></div>
<?php endif; ?>

<div class="card p-3 mb-3">
  <strong>Status:</strong>
  <?php if ($user['kyc_status']==='approved'): ?>
    <span class="badge bg-success">Approved</span>
  <?php elseif ($user['kyc_status']==='rejected'): ?>
    <span class="badge bg-danger">Rejected</span>
  <?php else: ?>
    <span class="badge bg-warning text-dark">Pending</span>
  <?php endif; ?>
</div>

<div class="card p-3">
  <form method="post" enctype="multipart/form-data">
    <?=csrf_field()?>
    <input type="hidden" name="action" value="submit_kyc">

    <div class="row g-3">
      <div class="col-md-4">
        <label class="form-label">ID Type</label>
        <select name="id_type" class="form-control" required>
          <option value="">Select</option>
          <option value="Aadhar">Aadhar</option>
          <option value="PAN">PAN</option>
          <option value="Passport">Passport</option>
        </select>
      </div>

      <div class="col-md-8">
        <label class="form-label">ID Number</label>
        <input name="id_number" class="form-control" required>
      </div>

      <div class="col-md-4">
        <label class="form-label">ID Front</label>
        <input type="file" name="front" class="form-control">
      </div>

      <div class="col-md-4">
        <label class="form-label">ID Back</label>
        <input type="file" name="back" class="form-control">
      </div>

      <div class="col-md-4">
        <label class="form-label">Selfie</label>
        <input type="file" name="selfie" class="form-control">
      </div>
    </div>

    <button class="btn btn-primary mt-3">
      <i class="fa-solid fa-id-card"></i> Submit KYC
    </button>
  </form>
</div>

<?php include 'user_footer.php'; ?>
