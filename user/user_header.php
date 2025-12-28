<?php
// ================= SESSION =================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ================= DB =================
require_once __DIR__ . '/../include/db.php';

// ================= AUTH =================
if (!isset($_SESSION['user_code']) || $_SESSION['user_code'] === '') {
    header("Location: ../login.php");
    exit;
}
$user_code = $_SESSION['user_code'];
// ================= REFERRAL LINK =================
$referral_link = "https://yourdomain.com/register.php?ref=" . urlencode($user_code);

// ================= HELPERS =================
function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function human_money($n){ return '$'.number_format((float)$n,2); }

// ================= FETCH USER =================
$stmt = mysqli_prepare(
    $conn,
    "SELECT user_code, name, email, profile_image
     FROM users
     WHERE user_code=?
     LIMIT 1"
);
mysqli_stmt_bind_param($stmt,"s",$user_code);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$user) {
    session_destroy();
    header("Location: ../login.php");
    exit;
}

// ================= MENU =================
$menu = [
  'user_dashboard.php' => ['Dashboard','fa-chart-line'],


  'profile' => [
    'title' => ['Profile','fa-user'],
    'children' => [
      'user_profile_image.php'   => ['Profile Image','fa-image'],
      'user_profile.php'         => ['Edit Profile','fa-user-pen'],
      'user_wallet_address.php'  => ['USDT BEP20 Address','fa-wallet'],
      'user_change_password.php' => ['Change Password','fa-lock'],
      'user_tx_password.php'     => ['Transaction Password','fa-shield-halved'],
    ]
  ],
  'activation_account' => [
    'title' => ['Activation Account','fa-bolt'],
    'children' => [
        'my_activation_history.php' => ['My Activation History','fa-clock-rotate-left'],
        'activation_history.php'    => ['Activation History','fa-list'],
    ]
],


  // ===== DEPOSIT FUND MENU =====
  'deposit_fund' => [
    'title' => ['Deposit Fund','fa-wallet'],
    'children' => [
      'deposit_fund.php'           => ['Deposit Fund','fa-plus'],
      'fund_request_history.php'   => ['Fund Request History','fa-clock-rotate-left'],
      'id_to_id_transfer.php'      => ['ID To ID E-Wallet Transfer','fa-right-left'],
      'income_to_wallet.php'       => ['Income To E-Wallet Transfer','fa-arrow-down-up-across-line'],
      'wallet_transfer_history.php'=> ['Wallet Transfer History','fa-clock'],
      'all_wallet_transfer.php'    => ['All Wallet Transfer','fa-list'],
      'wallet_ledger.php'          => ['Wallet Ledger','fa-book'],
      'usdt_wallet_ledger.php'     => ['USDT Wallet Ledger','fa-coins'],
    ]
  ],

  'income_details' => [
    'title' => ['Income Details','fa-coins'],
    'children' => [
        'trading_profit.php'      => ['Trading Profit','fa-chart-line'],
        'sponsor_income.php'      => ['Sponsor Income','fa-users'],
        'level_income.php'        => ['Level Income','fa-sitemap'],
        'reward_award.php'        => ['Reward And Award','fa-trophy'],
        'monthly_bonus.php'       => ['Monthly Bonanza','fa-calendar'],
        'directs_trade_profit.php'=> ['Directs Trade Profit','fa-chart-pie'],
        'income_ledger.php'       => ['Income Ledger','fa-file-invoice-dollar'],
        'wallet_usage.php'        => ['Wallet Uses History','fa-wallet'],
    ]
],
  
//'user_transactions.php'=> ['Transactions','fa-list'],
'withdraw' => [
    'title' => ['Withdraw','fa-arrow-up-right-from-square'],
    'children' => [
        'working_withdrawal.php'        => ['Working Withdrawal','fa-hand-holding-dollar'],
        'withdrawal_history.php'        => ['Withdrawal History','fa-clock-rotate-left'],
        'trading_withdrawal.php'        => ['Trading Profit Withdrawal','fa-chart-line'],
        'trading_withdrawal_history.php'=> ['Trading Withdrawal History','fa-list'],
    ]
],



  'my_team' => [
    'title' => ['My Team','fa-users'],
    'children' => [
        // NEW ITEMS
        'my_directs.php'         => ['My Directs','fa-user-check'],
        'genealogy.php'          => ['Genealogy','fa-project-diagram'],
        'team_business_report.php'=> ['Team Business Report','fa-chart-column'],
        'datewise_business.php'  => ['Datewise Business Report','fa-calendar-days'],
    ]
],

'support' => [
    'title' => ['Support','fa-headset'],
    'children' => [
        'create_ticket.php' => ['Create Ticket','fa-plus-circle'],
        'inbox.php'         => ['Inbox','fa-inbox'],
        'outbox.php'        => ['Outbox','fa-paper-plane'],
    ]
],

  'logout_user.php' => ['Logout','fa-sign-out-alt'],
];

$current_file = basename($_SERVER['PHP_SELF']);
$avatar = !empty($user['profile_image'])
    ? 'uploads/profile/'.$user['profile_image']
    : 'assets/avatar.png';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>User Panel</title>
<meta name="viewport" content="width=device-width,initial-scale=1">

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
:root{
  --bg-main:#081827;
  --bg-sidebar:#061422;
  --primary:#00d4ff;
  --text:#e6f1ff;
  --muted:#9fb3c8;
}
body{
  margin:0;
  background:var(--bg-main);
  font-family:'Inter',sans-serif;
  color:var(--text);
}
.user-layout{display:flex;min-height:100vh}

/* SIDEBAR */
.user-sidebar{
  width:260px;
  background:radial-gradient(circle at top,#06243d,#020d1a);
  padding:22px 16px;
}
.brand{
  font-size:20px;
  font-weight:700;
  color:var(--primary);
  margin-bottom:24px;
}
.menu-item,.submenu-item{
  display:flex;
  align-items:center;
  gap:12px;
  padding:12px 15px;
  border-radius:10px;
  color:var(--text);
  text-decoration:none;
  margin-bottom:8px;
}
.menu-item:hover,.submenu-item:hover{
  background:rgba(0,212,255,.12);
}
.menu-item.active,.submenu-item.active{
  background:linear-gradient(90deg,#00d4ff,#1e90ff);
  color:#000;
}
/* Sidebar menu text size */
.menu-item,
.submenu-item {
    font-size: 13px;      /* change this value if needed */
    line-height: 1.4;
    white-space: nowrap;  /* prevents text breaking into two lines */
}

/* Optional: make submenu slightly smaller */
.submenu-item {
    font-size: 12.5px;
}


/* DROPDOWN */
.menu-dropdown .dropdown-menu-custom{max-height:0;overflow:hidden;margin-left:30px;transition:.3s}
.menu-dropdown.open .dropdown-menu-custom{max-height:500px}

/* CONTENT */
.user-content{flex:1;padding:20px}
.topbar{
  background:#071a2c;
  border-radius:14px;
  padding:15px 20px;
  display:flex;
  justify-content:space-between;
  align-items:center;
  margin-bottom:20px;
}
.small-muted{color:var(--muted);font-size:.85rem}
</style>
</head>
<!-- ================= REFERRAL MODAL ================= -->
<div class="modal fade" id="referralModal">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content bg-dark text-light">

      <div class="modal-header border-0">
        <h6 class="modal-title">
          <i class="fa-solid fa-share-nodes"></i> Invite & Earn
        </h6>
        <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <label class="small-muted mb-2">Your Referral Link</label>

        <div class="input-group">
          <input type="text"
                 id="refLink"
                 class="form-control bg-black text-info"
                 value="<?=h($referral_link)?>"
                 readonly>
          <button class="btn btn-info" onclick="copyRefLink()">
            <i class="fa-solid fa-copy"></i>
          </button>
        </div>

        <div class="d-flex gap-2 mt-3">
          <a class="btn btn-success w-100"
             target="_blank"
             href="https://wa.me/?text=Join%20using%20my%20link%20<?=urlencode($referral_link)?>">
            <i class="fa-brands fa-whatsapp"></i> WhatsApp
          </a>

          <a class="btn btn-primary w-100"
             target="_blank"
             href="https://t.me/share/url?url=<?=urlencode($referral_link)?>">
            <i class="fa-brands fa-telegram"></i> Telegram
          </a>
        </div>
      </div>

    </div>
  </div>
</div>

<body>
<div class="user-layout">

<!-- SIDEBAR -->
<aside class="user-sidebar">
  <div class="brand"><i class="fa-solid fa-coins"></i> BNB CHAIN</div>

  <?php foreach($menu as $key=>$item): ?>
    <?php if(isset($item['children'])): ?>
      <?php $open = in_array($current_file,array_keys($item['children'])); ?>
      <div class="menu-dropdown <?= $open?'open':'' ?>">
        <div class="menu-item dropdown-toggle">
          <i class="fa-solid <?= $item['title'][1] ?>"></i>
          <?=h($item['title'][0])?>
          <i class="fa-solid fa-chevron-down ms-auto"></i>
        </div>
        <div class="dropdown-menu-custom">
          <?php foreach($item['children'] as $f=>$c): ?>
            <a class="submenu-item <?= $f===$current_file?'active':'' ?>" href="<?=$f?>">
              <i class="fa-solid <?=$c[1]?>"></i> <?=h($c[0])?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php else: ?>
      <a class="menu-item <?= $key===$current_file?'active':'' ?>" href="<?=$key?>">
        <i class="fa-solid <?=$item[1]?>"></i> <?=h($item[0])?>
      </a>
    <?php endif; ?>
  <?php endforeach; ?>
</aside>

<!-- CONTENT -->
<main class="user-content">

<div class="topbar">
  <div>
    <div class="fw-semibold"><?=h($user['name'])?></div>
    <div class="small-muted">User Panel</div>
  </div>

  <div class="d-flex align-items-center gap-3">

  <!-- INVITE BUTTON -->
  <button class="btn btn-outline-info btn-sm"
          data-bs-toggle="modal"
          data-bs-target="#referralModal">
    <i class="fa-solid fa-user-plus"></i> Invite
  </button>

  <div class="text-end">
    <div class="fw-semibold"><?=h($user['email'])?></div>
    <div class="small-muted"><?=h($user_code)?></div>
  </div>

  <img src="<?=h($avatar)?>"
       class="rounded-circle"
       style="width:44px;height:44px;object-fit:cover;border:2px solid #00d4ff;cursor:pointer"
       data-bs-toggle="modal"
       data-bs-target="#profilePhotoModal">
</div>


    <img src="<?=h($avatar)?>"
         class="rounded-circle"
         style="width:44px;height:44px;object-fit:cover;border:2px solid #00d4ff;cursor:pointer"
         data-bs-toggle="modal"
         data-bs-target="#profilePhotoModal">
  </div>
</div>

<!-- PROFILE PHOTO MODAL -->
<div class="modal fade" id="profilePhotoModal">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content bg-dark text-light">
      <div class="modal-header border-0">
        <h6 class="modal-title">Profile Photo</h6>
        <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body text-center">
        <img src="<?=h($avatar)?>" class="img-fluid rounded">
      </div>
    </div>
  </div>
</div>

<script>
document.querySelectorAll('.dropdown-toggle').forEach(el=>{
  el.onclick=()=>el.parentElement.classList.toggle('open');
});
</script>
