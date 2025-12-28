<?php
$limit = 10; // users per page
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$page = max($page, 1);
$offset = ($page - 1) * $limit;
// users.php - manage users (list, add, view, delete) with sidebar menu
// Edit DB creds here
include __DIR__ . '/../include/db.php';


session_start();
if (!isset($_SESSION['csrf_token'])) $_SESSION['csrf_token']=md5(uniqid(mt_rand(),true));
function h($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function clean($s){return trim($s);}

function human_money($amount) {
    return '$' . number_format((float)$amount, 2);
}

function csrf_field(){ return '<input type="hidden" name="csrf_token" value="'.h($_SESSION['csrf_token']).'">';}
function verify_csrf(){ if(!isset($_POST['csrf_token'])||$_POST['csrf_token']!==$_SESSION['csrf_token']) die('Invalid CSRF'); }

// Add user
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action']) && $_POST['action']==='add_user') {
    verify_csrf();
    $name=clean($_POST['name']); $email=clean($_POST['email']); $wallet=clean($_POST['wallet_address']);
    $sponsor = isset($_POST['sponsor_id']) && $_POST['sponsor_id']!=='' ? (int)$_POST['sponsor_id'] : null;
    if ($name===''||$email==='') { $_SESSION['flash_err']='Name and Email required.'; header('Location: users.php'); exit; }
    // generate user_code
    $user_code = 'U'.substr(time(),-6).rand(10,99);
    $pw = md5('password');
    $stmt = mysqli_prepare($conn,"INSERT INTO users (user_code,name,email,trust_wallet_address,sponsor_id,password_hash,is_active,created_at) VALUES (?,?,?,?,?,?,1,NOW())");
    mysqli_stmt_bind_param($stmt,"ssssss",$user_code,$name,$email,$wallet,$sponsor,$pw);
    if (mysqli_stmt_execute($stmt)) { $_SESSION['flash']='User created (pw: password)'; }
    else { $_SESSION['flash_err']='Insert failed: '.h(mysqli_error($conn)); }
    mysqli_stmt_close($stmt);
    header('Location: users.php'); exit;
}

// Delete user
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id=(int)$_GET['delete'];
    $stmt = mysqli_prepare($conn,"DELETE FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt,"i",$id);
    mysqli_stmt_execute($stmt); mysqli_stmt_close($stmt);
    $_SESSION['flash']='User deleted.'; header('Location: users.php'); exit;
}

/// active and deactive user from admin panner


// Activate / Deactivate user
if (isset($_GET['status'], $_GET['id']) && is_numeric($_GET['id'])) {
    $uid = (int)$_GET['id'];
    $status = ($_GET['status'] === 'activate') ? 1 : 0;

    $stmt = mysqli_prepare($conn, "UPDATE users SET is_active = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $status, $uid);

    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['flash'] = $status ? 'User activated successfully.' : 'User deactivated successfully.';
    } else {
        $_SESSION['flash_err'] = 'Status update failed.';
    }

    mysqli_stmt_close($stmt);
    header("Location: users.php");
    exit;
}

// Fetch users
// $res = mysqli_query($conn,"SELECT * FROM users ORDER BY id DESC LIMIT 500");
$res = mysqli_query($conn, "
SELECT 
    u.id,
    u.user_code,
    u.name,
    u.email,
    u.trust_wallet_address,
    u.is_active,
    u.created_at,

    /* Total Investment */
    IFNULL((
        SELECT SUM(t.amount)
        FROM transactions_demo t
        WHERE t.user_code = u.id
          AND t.category = 'investment'
          AND t.type = 'credit'
    ), 0) AS total_investment,

    /* Total Withdrawal */
    IFNULL((
        SELECT SUM(w.amount)
        FROM withdrawals_demo w
        WHERE w.user_code = u.id
          AND w.status = 'approved'
    ), 0) AS total_withdrawal

FROM users u
ORDER BY u.id DESC
LIMIT 500
");



$totalRows = 0;
$resCount = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM users");
if ($resCount) {
    $row = mysqli_fetch_assoc($resCount);
    $totalRows = (int)$row['cnt'];
    mysqli_free_result($resCount);
}

$totalPages = ceil($totalRows / $limit);


// -------- Menu items (sidebar) --------
$menu = array(
  'dashboard.php'      => 'Dashboard',
  'users.php'          => 'Users',
  'transactions.php'   => 'Transactions',
  'withdrawals.php'    => 'Withdrawals',
  'reports.php'        => 'Reports',
  'settings.php'       => 'Settings',
  'logout.php'         => 'Logout'
);
$current_file = basename($_SERVER['PHP_SELF']);
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Users — Admin</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <style>
    body { background:#f4f6fb; }
    .admin-layout { display:flex; gap:20px; min-height:100vh; }
    .admin-sidebar { width:220px; background:#fff; border-right:1px solid #e9ecef; padding:18px; box-shadow:0 6px 18px rgba(13,110,253,0.03); }
    .sidebar-brand { font-weight:700; color:#0d6efd; margin-bottom:12px; }
    .admin-sidebar a { display:block; padding:10px 12px; color:#333; text-decoration:none; border-radius:6px; margin-bottom:6px; }
    .admin-sidebar a:hover { background:#f1f5fb; color:#0d6efd; }
    .admin-sidebar .active { background:#0d6efd; color:#fff !important; }
    .admin-content { flex:1; padding:18px; }
    .topbar { display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; gap:12px; }
    .small-card { font-size:0.95rem; }
    .sidebar-footer { margin-top:14px; font-size:0.85rem; color:#6c757d; word-break:break-word; }
    @media (max-width:991px) { .admin-layout { display:block; } .admin-sidebar { width:100%; display:none; } .admin-sidebar.show { display:block; } }
  </style>
</head>
<body>

<div class="container-fluid p-4">
  <?php 
  //include __DIR__ . '/../include/db.php';
  include __DIR__ .'/admin_header.php';
  ?>
      <?php if(isset($_SESSION['flash'])){ echo '<div class="alert alert-success">'.h($_SESSION['flash']).'</div>'; unset($_SESSION['flash']); } ?>
      <?php if(isset($_SESSION['flash_err'])){ echo '<div class="alert alert-danger">'.h($_SESSION['flash_err']).'</div>'; unset($_SESSION['flash_err']); } ?>

      <div class="card p-3 mb-3">
        <form method="post" class="row g-2">
          <?php echo csrf_field(); ?><input type="hidden" name="action" value="add_user">
          <div class="col-md-4"><input name="name" placeholder="Name" class="form-control" required></div>
          <div class="col-md-4"><input name="email" placeholder="Email" class="form-control" required></div>
          <div class="col-md-3"><input name="wallet_address" placeholder="Wallet" class="form-control"></div>
          <div class="col-md-1"><button class="btn btn-primary w-100">Add</button></div>
        </form>
      </div>

      <div class="card p-3">
        <div class="table-responsive">
          <table class="table table-striped mb-0">
           <thead>
<tr>
  <th>ID</th>
  <th>Code</th>
  <th>Name</th>
  <th>Email</th>
  <th>Total Investment</th>
  <th>Total Withdrawal</th>
  <th>Status</th>
  <th>Joined</th>
  <th colspan="2">Action</th>
</tr>
</thead>

            <tbody>
<?php while($u = mysqli_fetch_assoc($res)){ ?>
  <tr>
    <td><?php echo h($u['id']); ?></td>

    <td><?php echo h($u['user_code']); ?></td>

    <td><?php echo h($u['name']); ?></td>

    <td><?php echo h($u['email']); ?></td>

    <!-- Total Investment -->
    <td>
      <?php echo h(human_money($u['total_investment'])); ?>
    </td>

    <!-- Total Withdrawal -->
    <td>
      <?php echo h(human_money($u['total_withdrawal'])); ?>
    </td>

    <!-- Status -->
    <td>
      <?php if ((int)$u['is_active'] === 1) { ?>
        <span class="badge bg-success">Active</span>
      <?php } else { ?>
        <span class="badge bg-danger">Inactive</span>
      <?php } ?>
    </td>

    <!-- Joined -->
    <td><?php echo h($u['created_at']); ?></td>



<td>
  <?php if ((int)$u['is_active'] === 1) { ?>
    <a class="btn btn-sm btn-warning"
       href="users.php?status=deactivate&id=<?php echo (int)$u['id']; ?>"
       onclick="return confirm('Deactivate this user?')">
       Deactivate
    </a>
  <?php } else { ?>
    <a class="btn btn-sm btn-success"
       href="users.php?status=activate&id=<?php echo (int)$u['id']; ?>"
       onclick="return confirm('Activate this user?')">
       Activate
    </a>
  <?php } ?>
</td>


    <!-- Delete -->
    <td>
      <a class="btn btn-sm btn-outline-danger"
         href="users.php?delete=<?php echo urlencode($u['id']); ?>"
         onclick="return confirm('Delete user?')">
         Delete
      </a>
    </td>

    <!-- Login as User -->
    <td>
      <a href="admin_user_login.php?uid=<?php echo (int)$u['id']; ?>"
         class="btn btn-sm btn-primary">
         Login as User
      </a>
    </td>
  </tr>
<?php } ?>

<?php if (mysqli_num_rows($res) === 0) { ?>
  <tr>
    <td colspan="10" class="text-muted text-center">
      No users found.
    </td>
  </tr>
<?php } ?>
</tbody>

          </table>

<?php if ($totalPages > 1) { ?>
<nav class="mt-3">
  <ul class="pagination justify-content-center">

    <!-- Previous -->
    <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
      <a class="page-link" href="?page=<?php echo $page - 1; ?>">Previous</a>
    </li>

    <!-- Page numbers -->
    <?php for ($i = 1; $i <= $totalPages; $i++) { ?>
      <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
        <a class="page-link" href="?page=<?php echo $i; ?>">
          <?php echo $i; ?>
        </a>
      </li>
    <?php } ?>

    <!-- Next -->
    <li class="page-item <?php echo ($page >= $totalPages) ? 'disabled' : ''; ?>">
      <a class="page-link" href="?page=<?php echo $page + 1; ?>">Next</a>
    </li>

  </ul>
</nav>
<?php } ?>


        </div>
      </div>

      <div class="text-center small-muted mt-3">DB: <?php echo h($db_name); ?></div>
    </main>
  </div>
</div>

<script>
  (function(){
    var btn = document.getElementById('sidebarToggle');
    var sidebar = document.getElementById('adminSidebar');
    if (!btn || !sidebar) return;
    btn.addEventListener('click', function(e){
      e.preventDefault();
      if (sidebar.classList.contains('show')) sidebar.classList.remove('show'); else sidebar.classList.add('show');
    });
  })();
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php mysqli_close($conn); ?>
