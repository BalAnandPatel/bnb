<?php
$current_menu = 'profile';
include 'user_header.php';

$user_code = $_SESSION['user_code'];
$ok=''; $err='';

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_FILES['profile_image'])) {

    if ($_FILES['profile_image']['error'] !== UPLOAD_ERR_OK) {
        $err = 'Upload failed';
    } else {

        $allowed = ['jpg','jpeg','png','webp'];
        $ext = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed)) {
            $err = 'Only JPG, PNG, WEBP allowed';
        } else {

            $dir = __DIR__.'/uploads/profile/';
            if (!is_dir($dir)) mkdir($dir,0777,true);

            $name = $user_code.'_'.time().'.'.$ext;
            move_uploaded_file($_FILES['profile_image']['tmp_name'], $dir.$name);

            $stmt = mysqli_prepare($conn,"
                UPDATE users SET profile_image=? WHERE user_code=?
            ");
            mysqli_stmt_bind_param($stmt,"ss",$name,$user_code);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $ok = 'Profile image updated successfully';
        }
    }
}
?>

<h6 class="mb-3">Profile Image</h6>

<?php if($ok): ?><div class="alert alert-success"><?=h($ok)?></div><?php endif; ?>
<?php if($err): ?><div class="alert alert-danger"><?=h($err)?></div><?php endif; ?>

<div class="card p-3">
  <form method="post" enctype="multipart/form-data">
    <label class="form-label">Upload Profile Image</label>
    <input type="file" name="profile_image" class="form-control" required>
    <button class="btn btn-primary mt-3">Upload</button>
  </form>
</div>

<?php include 'user_footer.php'; ?>
