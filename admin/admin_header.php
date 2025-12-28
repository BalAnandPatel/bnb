<?php
// admin/include/header.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../include/db.php';

/* ========= HELPERS ========= */
if (!function_exists('h')) {
    function h($s) {
        return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    }
}

/* ========= MENU ========= */
$menu = [

    'dashboard.php' => [
        'label' => 'Dashboard',
        'icon'  => 'fa-home'
    ],


    'activation_manager' => [
        'label' => 'Activation Manager',
        'icon'  => 'fa-bolt',
        'children' => [
            'activation_requests.php' => 'Pending Activations',
            'activation_history.php'  => 'Activation History',
            'manual_activation.php'   => 'Manual Activation',
        ]
    ],

    'wallet_manager' => [
        'label' => 'Wallet & Fund',
        'icon'  => 'fa-wallet',
        'children' => [
            'fund_requests.php'       => 'Fund Requests',
            'wallet_transfers.php'    => 'Wallet Transfers',
            'wallet_ledger_admin.php' => 'Wallet Ledger',
            'usdt_ledger_admin.php'   => 'USDT Ledger',
        ]
    ],

    'income_manager' => [
        'label' => 'Income Manager',
        'icon'  => 'fa-coins',
        'children' => [
            'trading_income.php' => 'Trading Income',
            'level_income.php'   => 'Level Income',
            'reward_income.php'  => 'Rewards & Bonus',
            'income_ledger.php'  => 'Income Ledger',
        ]
    ],

    'withdrawal_manager' => [
    'label' => 'Withdrawals',
    'icon'  => 'fa-arrow-up-right-from-square',
    'children' => [
        'working_withdrawal.php'  => 'Working Withdrawal',
        'trading_withdrawal.php'  => 'Trading Withdrawal',
        'withdrawal_transactions.php' => 'Withdrawal History',
    ]
],


    'team_manager' => [
        'label' => 'Team & Business',
        'icon'  => 'fa-sitemap',
        'children' => [
            'genealogy_admin.php'      => 'Full Genealogy',
            'team_business_report.php' => 'Team Business',
            'datewise_business.php'    => 'Datewise Business',
        ]
    ],

    // ===== TICKET MANAGER (UNCHANGED) =====
    'ticket_manager' => [
        'label' => 'Ticket Manager',
        'icon'  => 'fa-headset',
        'children' => [
            'support_tickets.php' => 'All Tickets',
            'tickets_open.php'    => 'Open Tickets',
            'tickets_replied.php' => 'Replied Tickets',
            'tickets_closed.php'  => 'Closed Tickets',
        ]
    ],

    'reports.php' => [
        'label' => 'Reports',
        'icon'  => 'fa-chart-line'
    ],

    'settings.php' => [
        'label' => 'Settings',
        'icon'  => 'fa-gear'
    ],

    'logout.php' => [
        'label' => 'Logout',
        'icon'  => 'fa-sign-out-alt'
    ]
];

$current_file = basename($_SERVER['PHP_SELF']);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Admin Panel</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<style>
body{background:#f4f6fb}
.admin-layout{display:flex;gap:20px}
.admin-sidebar{width:240px;background:#fff;border-right:1px solid #e9ecef;padding:18px}
.admin-sidebar a,.sidebar-parent{
    display:block;padding:10px 12px;color:#333;text-decoration:none;
    border-radius:6px;margin-bottom:6px
}
.admin-sidebar a:hover,.sidebar-parent:hover{background:#f1f5fb}
.admin-sidebar .active{background:#0d6efd;color:#fff!important}
.sidebar-parent{cursor:pointer}
.sidebar-children{display:none;margin-left:15px}
.sidebar-children.show{display:block}
.sidebar-parent .arrow{float:right;transition:.2s}
.sidebar-parent.active .arrow{transform:rotate(90deg)}
.admin-content{flex:1;padding:18px}
.topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:16px}
@media(max-width:991px){
  .admin-layout{display:block}
  .admin-sidebar{display:none}
  .admin-sidebar.show{display:block}
}
</style>
</head>
<body>

<div class="container-fluid p-4">
<div class="admin-layout">

<aside class="admin-sidebar" id="adminSidebar">
<div class="fw-bold text-primary mb-3">
<i class="fa-solid fa-shield-halved"></i> Admin Panel
</div>

<?php foreach ($menu as $key => $item): ?>

<?php if (isset($item['children'])):
$open = in_array($current_file, array_keys($item['children']));
$id = 'm_'.md5($key);
?>
<div class="sidebar-parent <?= $open?'active':'' ?>"
     onclick="toggleMenu('<?= $id ?>')">
<i class="fa <?= h($item['icon']) ?>"></i> <?= h($item['label']) ?>
<i class="fa fa-chevron-right arrow"></i>
</div>

<div class="sidebar-children <?= $open?'show':'' ?>" id="<?= $id ?>">
<?php foreach ($item['children'] as $f => $l): ?>
<a class="<?= $f===$current_file?'active':'' ?>" href="<?= h($f) ?>">
▸ <?= h($l) ?>
</a>
<?php endforeach; ?>
</div>

<?php else: ?>
<a class="<?= $key===$current_file?'active':'' ?>" href="<?= h($key) ?>">
<i class="fa <?= h($item['icon']) ?>"></i> <?= h($item['label']) ?>
</a>
<?php endif; ?>

<?php endforeach; ?>
</aside>

<main class="admin-content">

<div class="topbar">
<div>
<button class="btn btn-outline-secondary btn-sm d-lg-none" id="sidebarToggle">☰</button>
<strong class="ms-2"><?= h(ucfirst(str_replace('.php','',$current_file))) ?></strong>
</div>
<div class="text-muted small">
Logged in as <?= h($_SESSION['admin_username'] ?? 'Admin') ?>
</div>
</div>

<script>
function toggleMenu(id){
    var el=document.getElementById(id);
    if(!el)return;
    el.classList.toggle('show');
    el.previousElementSibling.classList.toggle('active');
}
</script>
