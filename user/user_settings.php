<?php
// user_support.php - decorated & responsive support center
date_default_timezone_set("Asia/Kolkata");
session_start();
header('Content-Type: text/html; charset=utf-8');

// DB config
$db_host='localhost'; $db_user='root'; $db_pass=''; $db_name='bnbchain';
$conn = mysqli_connect($db_host,$db_user,$db_pass,$db_name) or die('DB err:'.mysqli_connect_error());
mysqli_set_charset($conn,'utf8mb4');

// Ensure tables exist
$create1 = "
CREATE TABLE IF NOT EXISTS support_tickets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_code INT NOT NULL,
  subject VARCHAR(255) NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'open',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT NULL,
  INDEX(user_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";
mysqli_query($conn, $create1);

$create2 = "
CREATE TABLE IF NOT EXISTS support_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ticket_id INT NOT NULL,
  sender ENUM('user','admin') NOT NULL,
  message TEXT NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX(ticket_id),
  CONSTRAINT fk_ticket FOREIGN KEY (ticket_id) REFERENCES support_tickets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";
@mysqli_query($conn, $create2);

// helpers
function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function clean($s){ return trim((string)$s); }

// auth
if (!isset($_SESSION['user_code']) || !is_numeric($_SESSION['user_code'])) {
    header('HTTP/1.1 403 Forbidden');
    echo "Access denied. Please login as a user.";
    exit;
}
$user_code = $_SESSION['user_code'];

// fetch user summary
$stmt = mysqli_prepare($conn, "SELECT id,user_code,name,email,trust_wallet_address FROM users WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_code);
mysqli_stmt_execute($stmt);
$resu = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($resu);
mysqli_stmt_close($stmt);

// CSRF
if (!isset($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = md5(uniqid(mt_rand(), true));
function csrf_field(){ return '<input type="hidden" name="csrf_token" value="'.h($_SESSION['csrf_token']).'">'; }
function verify_csrf(){
    if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Invalid CSRF token');
    }
}

// actions
$ok=''; $err='';

// create ticket
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_ticket') {
    verify_csrf();
    $subject = clean(@$_POST['subject']);
    $message = trim(@$_POST['message']);
    if ($subject === '' || $message === '') {
        $err = "Subject and message are required.";
    } else {
        $ins = mysqli_prepare($conn, "INSERT INTO support_tickets (user_code, subject, status, created_at) VALUES (?, ?, 'open', NOW())");
        mysqli_stmt_bind_param($ins, "is", $user_code, $subject);
        if (mysqli_stmt_execute($ins)) {
            $ticket_id = mysqli_insert_id($conn);
            mysqli_stmt_close($ins);
            $ins2 = mysqli_prepare($conn, "INSERT INTO support_messages (ticket_id, sender, message, created_at) VALUES (?, 'user', ?, NOW())");
            mysqli_stmt_bind_param($ins2, "is", $ticket_id, $message);
            mysqli_stmt_execute($ins2);
            mysqli_stmt_close($ins2);
            // redirect to view to avoid repost
            header('Location: user_support.php?ticket=' . (int)$ticket_id);
            exit;
        } else {
            $err = "Failed to create ticket: " . h(mysqli_error($conn));
            mysqli_stmt_close($ins);
        }
    }
}

// add follow-up
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_message' && isset($_POST['ticket_id'])) {
    verify_csrf();
    $ticket_id = (int)$_POST['ticket_id'];
    $message = trim(@$_POST['message']);
    if ($ticket_id <= 0 || $message === '') {
        $err = "Invalid ticket or empty message.";
    } else {
        // ensure ticket belongs to user
        $s = mysqli_prepare($conn, "SELECT id, status FROM support_tickets WHERE id = ? AND user_code = ? LIMIT 1");
        mysqli_stmt_bind_param($s,"ii",$ticket_id,$user_code);
        mysqli_stmt_execute($s);
        mysqli_stmt_bind_result($s,$tid,$tstatus);
        if (mysqli_stmt_fetch($s)) {
            mysqli_stmt_close($s);
            $i = mysqli_prepare($conn, "INSERT INTO support_messages (ticket_id, sender, message, created_at) VALUES (?, 'user', ?, NOW())");
            mysqli_stmt_bind_param($i,"is",$ticket_id,$message);
            mysqli_stmt_execute($i);
            mysqli_stmt_close($i);
            $u = mysqli_prepare($conn, "UPDATE support_tickets SET updated_at = NOW(), status = 'open' WHERE id = ?");
            mysqli_stmt_bind_param($u,"i",$ticket_id); mysqli_stmt_execute($u); mysqli_stmt_close($u);
            header('Location: user_support.php?ticket=' . $ticket_id);
            exit;
        } else {
            mysqli_stmt_close($s);
            $err = "Ticket not found or access denied.";
        }
    }
}

// fetch tickets list
$tickets = array();
$q = "SELECT t.id, t.subject, t.status, t.created_at, IFNULL( (SELECT created_at FROM support_messages WHERE ticket_id = t.id ORDER BY id DESC LIMIT 1), t.created_at) AS last_msg_at
      FROM support_tickets t
      WHERE t.user_code = ?
      ORDER BY last_msg_at DESC, t.created_at DESC
      LIMIT 200";
$stmt = mysqli_prepare($conn, $q);
mysqli_stmt_bind_param($stmt, "i", $user_code);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($r = mysqli_fetch_assoc($res)) $tickets[] = $r;
mysqli_stmt_close($stmt);

// view ticket messages
$view_ticket = null;
$messages = array();
if (isset($_GET['ticket']) && is_numeric($_GET['ticket'])) {
    $tid = (int)$_GET['ticket'];
    $s = mysqli_prepare($conn, "SELECT id, subject, status, created_at, updated_at FROM support_tickets WHERE id = ? AND user_code = ? LIMIT 1");
    mysqli_stmt_bind_param($s,"ii",$tid,$user_code);
    mysqli_stmt_execute($s);
    $res = mysqli_stmt_get_result($s);
    $view_ticket = mysqli_fetch_assoc($res);
    mysqli_stmt_close($s);
    if ($view_ticket) {
        $m = mysqli_prepare($conn, "SELECT id, sender, message, created_at FROM support_messages WHERE ticket_id = ? ORDER BY id ASC");
        mysqli_stmt_bind_param($m,"i",$tid);
        mysqli_stmt_execute($m);
        $mr = mysqli_stmt_get_result($m);
        while ($row = mysqli_fetch_assoc($mr)) $messages[] = $row;
        mysqli_stmt_close($m);
    } else {
        $err = "Ticket not found or access denied.";
    }
}

// menu (same as other user pages)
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
  <title>Support Center — <?php echo h(isset($user['name']) ? $user['name'] : 'User'); ?></title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <style>
    body { background:#f6f9fc; }
    .user-layout { display:flex; min-height:100vh; }
    .user-sidebar { width:240px; background:#fff; border-right:1px solid #e9ecef; padding:20px; }
    .user-sidebar .brand { font-weight:700; color:#0d6efd; margin-bottom:8px; }
    .user-sidebar a { display:block; padding:10px 12px; color:#333; text-decoration:none; border-radius:8px; margin-bottom:6px; }
    .user-sidebar a:hover { background:#f1f5f9; }
    .user-sidebar .active { background:#0d6efd; color:#fff !important; }
    .user-content { flex:1; padding:24px; }
    .topbar { background:white; border-bottom:1px solid #e6eef6; padding:12px 20px; margin-bottom:16px; border-radius:8px; display:flex; justify-content:space-between; align-items:center; }
    .small-muted { color:#6c757d; font-size:0.9rem; }
    .ticket-card { background:#fff; border-radius:10px; padding:14px; border-left:4px solid #0d6efd; box-shadow:0 8px 18px rgba(18,52,84,0.04); }
    .msg-user { background: linear-gradient(180deg,#e8f4ff,#dff0ff); border-radius:10px; padding:12px; display:inline-block; max-width:78%; }
    .msg-admin { background:#f8f9fa; border-radius:10px; padding:12px; display:inline-block; max-width:78%; }
    .msg-row { margin-bottom:14px; }
    .timestamp { color:#6c757d; font-size:0.85rem; }
    .empty-state { text-align:center; padding:32px 8px; color:#6c757d; }
    @media (max-width:991px) {
      .user-sidebar { display:none; }
      .user-layout { display:block; }
    }
  </style>
</head>
<body>
<div class="user-layout">
  <!-- Sidebar -->
  <aside class="user-sidebar">
    <div class="brand"><i class="fa-solid fa-headset"></i> Support Center</div>
    <div class="small-muted mb-3">Hello, <?php echo h(isset($user['name']) ? $user['name'] : 'User'); ?></div>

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
      <div class="mt-1"><strong>Wallet:</strong> <div style="word-break:break-all; font-family:monospace; margin-top:6px;"><?php echo h(isset($user['trust_wallet_address']) ? $user['trust_wallet_address'] : '-'); ?></div></div>
    </div>
  </aside>

  <!-- Content -->
  <main class="user-content">
    <div class="topbar">
      <div>
        <h5 class="mb-0">Support Center</h5>
        <div class="small-muted">Open tickets, chat with support, and track replies</div>
      </div>
      <div>
        <?php if (!empty($_SESSION['admin_switched'])): ?>
          <a class="btn btn-outline-secondary btn-sm me-2" href="<?php echo h(isset($_SESSION['admin_return']) ? $_SESSION['admin_return'] : 'admin_dashboard_simple.php'); ?>"><i class="fa-solid fa-arrow-left"></i> Admin</a>
          <a class="btn btn-warning btn-sm" href="end_impersonation.php"><i class="fa-solid fa-user-secret"></i> End Impersonation</a>
        <?php else: ?>
          <a class="btn btn-outline-secondary btn-sm" href="user_dashboard.php"><i class="fa-solid fa-chart-line"></i> Dashboard</a>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($ok): ?><div class="alert alert-success"><?php echo h($ok); ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-danger"><?php echo h($err); ?></div><?php endif; ?>

    <div class="row g-4">
      <!-- left column: create + tickets -->
      <div class="col-lg-4">
        <div class="card p-3 mb-3">
          <h6 class="mb-2">Create New Ticket</h6>
          <form method="post">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="create_ticket">
            <div class="mb-2">
              <label class="form-label small-muted">Subject</label>
              <input name="subject" class="form-control" placeholder="Brief subject" required>
            </div>
            <div class="mb-2">
              <label class="form-label small-muted">Message</label>
              <textarea name="message" rows="5" class="form-control" placeholder="Describe your issue..." required></textarea>
            </div>
            <div class="d-grid">
              <button class="btn btn-primary"><i class="fa-solid fa-plus"></i> Create Ticket</button>
            </div>
          </form>
        </div>

        <div class="card p-3">
          <h6 class="mb-3">Your Tickets</h6>
          <?php if (empty($tickets)): ?>
            <div class="empty-state">
              <i class="fa-regular fa-folder-open fa-2x"></i>
              <div class="mt-2">You have no support tickets yet.</div>
            </div>
          <?php else: foreach ($tickets as $t): ?>
            <a href="user_support.php?ticket=<?php echo (int)$t['id']; ?>" style="text-decoration:none;">
              <div style="margin-bottom:10px;">
                <div class="ticket-card">
                  <div class="d-flex justify-content-between align-items-start">
                    <div><strong><?php echo h($t['subject']); ?></strong></div>
                    <div><small class="small-muted"><?php echo h($t['last_msg_at']); ?></small></div>
                  </div>
                  <div class="d-flex justify-content-between align-items-center mt-2">
                    <div class="small-muted">Ticket #<?php echo (int)$t['id']; ?></div>
                    <div>
                      <?php if ($t['status'] === 'open') echo '<span class="badge bg-success">Open</span>';
                            elseif ($t['status'] === 'closed') echo '<span class="badge bg-secondary">Closed</span>';
                            else echo '<span class="badge bg-info">'.h($t['status']).'</span>'; ?>
                    </div>
                  </div>
                </div>
              </div>
            </a>
          <?php endforeach; endif; ?>
        </div>
      </div>

      <!-- right column: ticket view or info -->
      <div class="col-lg-8">
        <?php if ($view_ticket === null): ?>
          <div class="card p-4">
            <h5 class="mb-2">Ticket Details</h5>
            <div class="small-muted">Select a ticket from the left to view the conversation. You can create a new ticket above or check ticket status here.</div>
          </div>
        <?php else: ?>
          <div class="card p-3 mb-3">
            <div class="d-flex justify-content-between align-items-start">
              <div>
                <h5 class="mb-1"><?php echo h($view_ticket['subject']); ?></h5>
                <div class="small-muted">Ticket #<?php echo (int)$view_ticket['id']; ?> • Created: <?php echo h($view_ticket['created_at']); ?></div>
              </div>
              <div>
                <?php if ($view_ticket['status'] === 'open') echo '<span class="badge bg-success">Open</span>';
                      else echo '<span class="badge bg-secondary">'.h($view_ticket['status']).'</span>'; ?>
              </div>
            </div>
          </div>

          <div class="card p-3 mb-3" style="max-height:480px; overflow:auto;">
            <?php if (empty($messages)): ?>
              <div class="empty-state"><i class="fa-regular fa-comments fa-2x"></i><div class="mt-2">No messages yet.</div></div>
            <?php else: foreach ($messages as $m): ?>
              <div class="msg-row">
                <?php if ($m['sender'] === 'user'): ?>
                  <div class="text-end timestamp"><?php echo h($m['created_at']); ?></div>
                  <div class="d-flex justify-content-end">
                    <div class="msg-user"><?php echo nl2br(h($m['message'])); ?></div>
                  </div>
                <?php else: ?>
                  <div class="timestamp small-muted"><?php echo h($m['created_at']); ?> • Support</div>
                  <div class="d-flex justify-content-start mt-1">
                    <div class="msg-admin"><?php echo nl2br(h($m['message'])); ?></div>
                  </div>
                <?php endif; ?>
              </div>
            <?php endforeach; endif; ?>
          </div>

          <div class="card p-3">
            <h6 class="mb-2">Add Follow-up</h6>
            <form method="post">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="add_message">
              <input type="hidden" name="ticket_id" value="<?php echo (int)$view_ticket['id']; ?>">
              <div class="mb-2"><textarea name="message" rows="4" class="form-control" placeholder="Write your message..." required></textarea></div>
              <div class="d-flex gap-2">
                <button class="btn btn-primary"><i class="fa-solid fa-paper-plane"></i> Send Reply</button>
                <a class="btn btn-outline-secondary" href="user_support.php"><i class="fa-solid fa-arrow-left"></i> Back</a>
              </div>
            </form>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="text-center small-muted mt-4">User ID: <?php echo h($user_code); ?> &nbsp;|&nbsp; DB: <?php echo h($db_name); ?></div>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
mysqli_close($conn);
?>
