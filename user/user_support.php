<?php
// user_support.php - Support / Tickets page (decorated)
// - Create tickets, view thread, add follow-up messages
// - Uses support_tickets and support_messages tables (created automatically if missing)

date_default_timezone_set("Asia/Kolkata");
session_start();
header('Content-Type: text/html; charset=utf-8');

// ---------------- DB CONFIG ----------------
$db_host='localhost'; $db_user='root'; $db_pass=''; $db_name='bnbchain';
$conn = mysqli_connect($db_host,$db_user,$db_pass,$db_name) or die('DB err:'.mysqli_connect_error());
mysqli_set_charset($conn,'utf8mb4');

// ---------------- Ensure tables exist (safe CREATE IF NOT EXISTS) ----------------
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
@mysqli_query($conn, $create2); // ignore FK errors on some old MySQL versions

// ---------------- Helpers ----------------
function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function clean($s){ return trim((string)$s); }

// ---------------- Auth ----------------
if (!isset($_SESSION['user_code']) || !is_numeric($_SESSION['user_code'])) {
    header('HTTP/1.1 403 Forbidden');
    echo "Access denied. Please login as a user.";
    exit;
}
$user_code = $_SESSION['user_code'];

// fetch user for header
$stmt = mysqli_prepare($conn, "SELECT id, user_code, name, email FROM users WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_code);
mysqli_stmt_execute($stmt);
$resu = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($resu);
mysqli_stmt_close($stmt);

// ---------------- CSRF ----------------
if (!isset($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = md5(uniqid(mt_rand(), true));
function csrf_field(){ return '<input type="hidden" name="csrf_token" value="'.h($_SESSION['csrf_token']).'">'; }
function verify_csrf(){
    if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Invalid CSRF token');
    }
}

// ---------------- Actions: create ticket, add message ----------------
$ok=''; $err='';

// Create new ticket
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
            $ok = "Support ticket created. Ticket ID: " . $ticket_id;
            // redirect to ticket view to avoid repost
            header('Location: user_support.php?ticket=' . (int)$ticket_id);
            exit;
        } else {
            $err = "Failed to create ticket: " . h(mysqli_error($conn));
            mysqli_stmt_close($ins);
        }
    }
}

// Add follow-up message to ticket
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
        mysqli_stmt_bind_result($s,$tid, $tstatus);
        if (mysqli_stmt_fetch($s)) {
            mysqli_stmt_close($s);
            // insert message
            $i = mysqli_prepare($conn, "INSERT INTO support_messages (ticket_id, sender, message, created_at) VALUES (?, 'user', ?, NOW())");
            mysqli_stmt_bind_param($i,"is",$ticket_id,$message);
            mysqli_stmt_execute($i);
            mysqli_stmt_close($i);
            // update ticket updated_at
            $u = mysqli_prepare($conn, "UPDATE support_tickets SET updated_at = NOW(), status = 'open' WHERE id = ?");
            mysqli_stmt_bind_param($u,"i",$ticket_id); mysqli_stmt_execute($u); mysqli_stmt_close($u);
            $ok = "Message added.";
            // redirect to avoid repost
            header('Location: user_support.php?ticket=' . $ticket_id);
            exit;
        } else {
            mysqli_stmt_close($s);
            $err = "Ticket not found or access denied.";
        }
    }
}

// ---------------- Fetch tickets list ----------------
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

// ---------------- If viewing a ticket, fetch its messages ----------------
$view_ticket = null;
$messages = array();
if (isset($_GET['ticket']) && is_numeric($_GET['ticket'])) {
    $tid = (int)$_GET['ticket'];
    // ensure ticket belongs to user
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

// ---------------- UI / Page ----------------
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Support — <?php echo h(isset($user['name']) ? $user['name'] : 'User'); ?></title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <style>
    body { background:#f6f9fc; }
    .user-layout { display:flex; min-height:100vh; }
    .user-sidebar { width:230px; background:#fff; border-right:1px solid #e9ecef; padding:18px; }
    .user-sidebar a { display:block; padding:10px 12px; color:#333; text-decoration:none; border-radius:6px; margin-bottom:6px; }
    .user-sidebar a:hover { background:#f1f5f9; }
    .user-sidebar .active { background:#0d6efd; color:#fff !important; }
    .user-content { flex:1; padding:24px; }
    .topbar { background:white; border-bottom:1px solid #e6eef6; padding:12px 20px; margin-bottom:16px; border-radius:6px; }
    .small-muted { color:#6c757d; font-size:0.9rem; }
    .ticket { border-left:4px solid #0d6efd; padding:12px; background:#fff; border-radius:8px; }
    .msg-user { background:#e9f5ff; border-radius:8px; padding:10px; display:inline-block; }
    .msg-admin { background:#f8f9fa; border-radius:8px; padding:10px; display:inline-block; }
  </style>
</head>
<body>
<div class="user-layout">
  <!-- Sidebar -->
  <aside class="user-sidebar">
    <div class="mb-4">
      <div style="font-weight:700; color:#0d6efd;"><i class="fa-solid fa-headset"></i> Support</div>
      <div class="small-muted mt-1">Hi, <?php echo h(isset($user['name']) ? $user['name'] : 'User'); ?></div>
    </div>

    <?php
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
    foreach ($menu as $file => $label) {
        $active = ($file === $current_file) ? 'active' : '';
        echo '<a class="'. $active .'" href="'. h($file) .'">'. h($label) .'</a>';
    }
    if (!empty($_SESSION['admin_switched'])) {
        echo '<hr><a class="btn btn-warning w-100" href="end_impersonation.php"><i class="fa-solid fa-user-secret"></i> End Impersonation</a>';
    }
    ?>
  </aside>

  <!-- Content -->
  <main class="user-content">
    <div class="topbar d-flex justify-content-between align-items-center">
      <div>
        <h5 class="mb-0">Support Center</h5>
        <div class="small-muted">Create tickets and chat with support</div>
      </div>
      <div class="d-flex align-items-center gap-2">
        <?php if (!empty($_SESSION['admin_switched'])): ?>
          <a class="btn btn-outline-secondary btn-sm" href="<?php echo h(isset($_SESSION['admin_return']) ? $_SESSION['admin_return'] : 'admin_dashboard_simple.php'); ?>"><i class="fa-solid fa-arrow-left"></i> Back to Admin</a>
          <a class="btn btn-warning btn-sm" href="end_impersonation.php"><i class="fa-solid fa-user-secret"></i> End Impersonation</a>
        <?php else: ?>
          <a class="btn btn-outline-secondary btn-sm" href="user_dashboard.php"><i class="fa-solid fa-chart-line"></i> Dashboard</a>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($ok): ?>
      <div class="alert alert-success"><?php echo h($ok); ?></div>
    <?php endif; ?>
    <?php if ($err): ?>
      <div class="alert alert-danger"><?php echo h($err); ?></div>
    <?php endif; ?>

    <div class="row g-3">
      <!-- Left: create ticket + tickets list -->
      <div class="col-lg-4">
        <div class="card p-3 mb-3">
          <h6>Create New Ticket</h6>
          <form method="post">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="create_ticket">
            <div class="mb-2"><label class="form-label small-muted">Subject</label><input name="subject" class="form-control" required></div>
            <div class="mb-2"><label class="form-label small-muted">Message</label><textarea name="message" rows="4" class="form-control" required></textarea></div>
            <div class="d-grid"><button class="btn btn-primary"><i class="fa-solid fa-plus"></i> Create Ticket</button></div>
          </form>
        </div>

        <div class="card p-3">
          <h6 class="mb-2">Your Tickets</h6>
          <?php if (empty($tickets)): ?>
            <div class="empty-state text-center text-muted py-4">You have no tickets.</div>
          <?php else: foreach ($tickets as $t): ?>
            <a href="user_support.php?ticket=<?php echo (int)$t['id']; ?>" style="text-decoration:none;">
              <div class="ticket mb-2">
                <div class="d-flex justify-content-between">
                  <div><strong><?php echo h($t['subject']); ?></strong></div>
                  <div><small class="small-muted"><?php echo h($t['last_msg_at']); ?></small></div>
                </div>
                <div class="d-flex justify-content-between mt-1">
                  <div class="small-muted">Ticket #<?php echo (int)$t['id']; ?></div>
                  <div>
                    <?php if ($t['status'] === 'open') echo '<span class="badge bg-success">Open</span>';
                          elseif ($t['status'] === 'closed') echo '<span class="badge bg-secondary">Closed</span>';
                          else echo '<span class="badge bg-info">'.h($t['status']).'</span>'; ?>
                  </div>
                </div>
              </div>
            </a>
          <?php endforeach; endif; ?>
        </div>
      </div>

      <!-- Right: ticket view / thread -->
      <div class="col-lg-8">
        <?php if ($view_ticket === null): ?>
          <div class="card p-3">
            <h6 class="mb-2">Ticket Details</h6>
            <div class="small-muted">Select a ticket from the left to view messages and reply.</div>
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

          <div class="card p-3 mb-3" style="max-height:420px; overflow:auto;">
            <?php if (empty($messages)): ?>
              <div class="text-center text-muted py-4">No messages yet.</div>
            <?php else: foreach ($messages as $m): ?>
              <div class="mb-3">
                <?php if ($m['sender'] === 'user'): ?>
                  <div class="text-end"><small class="small-muted"><?php echo h($m['created_at']); ?></small></div>
                  <div class="msg-user"><?php echo nl2br(h($m['message'])); ?></div>
                <?php else: ?>
                  <div class="small-muted"><small><?php echo h($m['created_at']); ?> • Support</small></div>
                  <div class="msg-admin"><?php echo nl2br(h($m['message'])); ?></div>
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
                <button class="btn btn-primary"><i class="fa-solid fa-paper-plane"></i> Send</button>
                <a class="btn btn-outline-secondary" href="user_support.php">Back to Tickets</a>
              </div>
            </form>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="text-muted small mt-4">User ID: <?php echo h($user_code); ?> &nbsp;|&nbsp; DB: <?php echo h($db_name); ?></div>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
mysqli_close($conn);
?>
