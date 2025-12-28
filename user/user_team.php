<?php
// user_team.php — Decorated Version with user menu (Compatible with old PHP)
date_default_timezone_set("Asia/Kolkata");
session_start();
header("Content-Type: text/html; charset=utf-8");

$db_host = "localhost";
$db_user = "root";
$db_pass = "root";
$db_name = "bnbchain";

$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);
if (!$conn) die("DB Error: " . mysqli_connect_error());
mysqli_set_charset($conn, "utf8mb4");

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, "UTF-8"); }

// AUTH
if (!isset($_SESSION['user_code'])) { echo "Access denied"; exit; }
$user_code = $_SESSION['user_code'];

// Fetch user
$stmt = mysqli_prepare($conn, "SELECT id, user_code, name, email, trust_wallet_address FROM users WHERE id=? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_code);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$user) { echo "User not found"; exit; }

// -------------------------
// GET DIRECT REFERRALS
// -------------------------
$direct = array();
$stmt = mysqli_prepare($conn, "SELECT id, user_code, name, email, created_at FROM users WHERE sponsor_id=? ORDER BY id DESC");
mysqli_stmt_bind_param($stmt, "i", $user_code);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($r = mysqli_fetch_assoc($res)) $direct[] = $r;
mysqli_stmt_close($stmt);

// -------------------------
// GET 12-LEVEL TEAM
// -------------------------
function get_level_users($conn, $sponsor_ids){
    if (empty($sponsor_ids)) return array();
    $ids = array_map('intval', $sponsor_ids);
    $in = implode(",", $ids);
    $q = "SELECT id, user_code, name, email, sponsor_id, created_at FROM users WHERE sponsor_id IN ($in) ORDER BY id ASC";
    $res = mysqli_query($conn, $q);
    $rows = array();
    while ($r = mysqli_fetch_assoc($res)) $rows[] = $r;
    return $rows;
}

$levels = array();
$current = array($user_code);

for ($lvl = 1; $lvl <= 12; $lvl++) {
    $next_level = get_level_users($conn, $current);
    $levels[$lvl] = $next_level;
    $current = array();
    foreach ($next_level as $row) $current[] = (int)$row['id'];
}

$total_team = 0;
for ($i = 1; $i <= 12; $i++) { $total_team += count($levels[$i]); }

// ---------------- MENU ----------------
$menu = array(
  'user_dashboard.php' => 'Dashboard',
  'user_profile.php'   => 'Profile',
  'user_wallet.php'    => 'Wallet',
  'user_transactions.php' => 'Transactions',
  'user_withdrawals.php'  => 'Withdrawals',
  'user_earnings.php'  => 'Earnings',
  'user_team.php'      => 'Referrals',
  'user_support.php'   => 'Support',
  'user_settings.php'  => 'Settings',
  'logout_user.php'    => 'Logout'
);
$current_file = basename($_SERVER['PHP_SELF']);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>My Team — <?php echo h($user['name']); ?></title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<style>
body { background:#f3f6fb; }
.user-layout { display:flex; min-height:100vh; }
.user-sidebar { width:220px; background:#fff; border-right:1px solid #e9ecef; padding:18px; }
.user-sidebar a { display:block; padding:10px 12px; color:#333; text-decoration:none; border-radius:6px; margin-bottom:6px; }
.user-sidebar a:hover { background:#f1f5f9; }
.user-sidebar .active { background:#0d6efd; color:#fff !important; }
.user-content { flex:1; padding:20px; }
.header-bar {
    background: linear-gradient(90deg, #0d6efd, #6610f2);
    padding: 14px 18px;
    border-radius: 8px;
    color: white;
    margin-bottom: 18px;
}
.team-card { border-radius:12px; box-shadow:0 6px 20px rgba(0,0,0,0.06); border:0; }
.team-summary-number { font-size:2.2rem; font-weight:700; color:#0d6efd; }
.level-box { cursor:pointer; background:white; padding:12px; border-radius:10px; border:1px solid #dee2e6; transition:0.15s; }
.level-box:hover { background:#eef3ff; }
.level-users { display:none; padding:10px; animation: fadeIn 0.25s ease-in-out; }
@keyframes fadeIn { from {opacity:0;} to {opacity:1;} }
.table-sm td { vertical-align:middle; }
.small-muted { color:#6c757d; font-size:0.9rem; }
@media (max-width:991px) { .user-sidebar { display:none; } .user-layout { display:block; } }
</style>

<script>
function toggleLevel(id){
    var box = document.getElementById(id);
    if (!box) return;
    box.style.display = (box.style.display === "none" || box.style.display === "") ? "block" : "none";
}
</script>
</head>
<body>
<div class="user-layout">
  <!-- Sidebar -->
  <aside class="user-sidebar">
    <div style="font-weight:700; color:#0d6efd; margin-bottom:8px;"><i class="fa-solid fa-coins"></i> My Account</div>
    <div class="small-muted mb-3">Hello, <?php echo h($user['name']); ?></div>
    <?php foreach ($menu as $file => $label): 
        $active = ($file === $current_file) ? 'active' : '';
    ?>
      <a class="<?php echo $active; ?>" href="<?php echo h($file); ?>"><?php echo h($label); ?></a>
    <?php endforeach; ?>

    <?php if (!empty($_SESSION['admin_switched'])): ?>
      <hr>
      <a class="btn btn-warning w-100" href="end_impersonation.php"><i class="fa-solid fa-user-secret"></i> End Impersonation</a>
    <?php endif; ?>

    <div class="mt-4 small-muted">
      <div><strong>User Code:</strong> <?php echo h(isset($user['user_code']) ? $user['user_code'] : '-'); ?></div>
      <div class="mt-2"><strong>Wallet:</strong><div style="word-break:break-all; font-family:monospace; margin-top:6px;"><?php echo h(isset($user['trust_wallet_address']) ? $user['trust_wallet_address'] : '-'); ?></div></div>
    </div>
  </aside>

  <!-- Content -->
  <main class="user-content">
    <div class="header-bar d-flex justify-content-between align-items-center">
        <div>
            <h4 class="mb-0"><i class="fa-solid fa-sitemap"></i> My Team</h4>
            <div class="small-muted">Your referrals & 12-level structure</div>
        </div>
        <div>
            <a class="btn btn-outline-light btn-sm" href="user_dashboard.php"><i class="fa-solid fa-chart-line"></i> Dashboard</a>
        </div>
    </div>

    <!-- SUMMARY CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card team-card p-3">
                <h6 class="text-muted">Direct Referrals</h6>
                <div class="team-summary-number"><?php echo count($direct); ?></div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card team-card p-3">
                <h6 class="text-muted">Total Team (12 Levels)</h6>
                <div class="team-summary-number"><?php echo $total_team; ?></div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card team-card p-3">
                <h6 class="text-muted">User Code</h6>
                <div class="team-summary-number"><?php echo h($user['user_code']); ?></div>
            </div>
        </div>
    </div>

    <!-- DIRECT REFERRALS -->
    <div class="card team-card p-3 mb-4">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="mb-0"><i class="fa-solid fa-user-plus"></i> Direct Referrals</h5>
            <div class="small-muted"><?php echo count($direct); ?> total</div>
        </div>
        <hr>
        <?php if (empty($direct)): ?>
            <div class="text-center text-muted py-3">No direct referrals yet.</div>
        <?php else: ?>
            <div class="table-responsive">
            <table class="table table-sm table-striped mt-2">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>User Code</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Joined</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($direct as $i => $d): ?>
                    <tr>
                        <td><?php echo $i+1; ?></td>
                        <td><span class="badge bg-primary"><?php echo h($d['user_code']); ?></span></td>
                        <td><?php echo h($d['name']); ?></td>
                        <td><?php echo h($d['email']); ?></td>
                        <td><?php echo h($d['created_at']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- 12 LEVEL TEAM -->
    <div class="card team-card p-3">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="mb-0"><i class="fa-solid fa-layer-group"></i> 12-Level Team Structure</h5>
            <div class="small-muted">Expand a level to view members</div>
        </div>
        <hr>

        <?php for ($lvl = 1; $lvl <= 12; $lvl++): ?>
        <div class="mb-3">
            <div class="level-box d-flex justify-content-between align-items-center" onclick="toggleLevel('level<?php echo $lvl; ?>')">
                <div><strong>Level <?php echo $lvl; ?></strong> <span class="small-muted ms-2">(depth <?php echo $lvl; ?>)</span></div>
                <div><span class="badge bg-primary"><?php echo count($levels[$lvl]); ?> Members</span></div>
            </div>

            <div id="level<?php echo $lvl; ?>" class="level-users">
                <?php if (empty($levels[$lvl])): ?>
                    <div class="text-muted ps-2 mt-2">No members in this level.</div>
                <?php else: ?>
                    <div class="table-responsive mt-2">
                        <table class="table table-sm table-bordered">
                            <thead class="table-light">
                                <tr>
                                    <th>User Code</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Sponsor</th>
                                    <th>Joined</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($levels[$lvl] as $m): ?>
                                <tr>
                                    <td><span class="badge bg-secondary"><?php echo h($m['user_code']); ?></span></td>
                                    <td><?php echo h($m['name']); ?></td>
                                    <td><?php echo h($m['email']); ?></td>
                                    <td><?php echo h($m['sponsor_id']); ?></td>
                                    <td><?php echo h($m['created_at']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endfor; ?>
    </div>

    <div class="text-center small-muted mt-4">User ID: <?php echo h($user_code); ?> &nbsp;|&nbsp; DB: <?php echo h($db_name); ?></div>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php mysqli_close($conn); ?>
