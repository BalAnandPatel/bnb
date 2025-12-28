<?php
require_once __DIR__ . '/admin_header.php';

$id = (int)($_GET['id'] ?? 0);

/* ================= FETCH TICKET ================= */
$stmt = mysqli_prepare($conn, "SELECT * FROM support_tickets WHERE id=?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$ticket = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$ticket) {
    echo "<div class='alert alert-danger'>Ticket not found</div>";
    require_once __DIR__ . '/include/footer.php';
    exit;
}

/* ================= HANDLE REPLY ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply'])) {
    $reply = trim($_POST['reply']);

    if ($reply !== '') {
        $stmt = mysqli_prepare($conn,"
            INSERT INTO support_replies (ticket_id, reply)
            VALUES (?, ?)
        ");
        mysqli_stmt_bind_param($stmt, 'is', $id, $reply);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        mysqli_query($conn,"
            UPDATE support_tickets
            SET status='replied', last_reply_at=NOW()
            WHERE id=$id
        ");

        header("Location: view_ticket.php?id=$id");
        exit;
    }
}

/* ================= CLOSE TICKET ================= */
if (isset($_GET['close']) && $_GET['close'] == 1) {
    mysqli_query($conn,"
        UPDATE support_tickets
        SET status='closed'
        WHERE id=$id
    ");
    header("Location: tickets_closed.php");
    exit;
}

/* ================= FETCH REPLIES ================= */
$replies = [];
$res = mysqli_query($conn,"
    SELECT reply, created_at
    FROM support_replies
    WHERE ticket_id=$id
    ORDER BY id ASC
");
while ($r = mysqli_fetch_assoc($res)) {
    $replies[] = $r;
}
?>

<h4 class="mb-3">Ticket #<?= h($ticket['id']) ?></h4>

<!-- TICKET INFO -->
<div class="card p-3 mb-3">
    <div><strong>User:</strong> <?= h($ticket['user_code']) ?></div>
    <div><strong>Subject:</strong> <?= h($ticket['subject']) ?></div>
    <div>
        <strong>Status:</strong>
        <span class="badge bg-<?=
            $ticket['status'] === 'open' ? 'warning' :
            ($ticket['status'] === 'replied' ? 'info' : 'success')
        ?>">
            <?= h($ticket['status']) ?>
        </span>
    </div>
    <hr>
    <?= nl2br(h($ticket['message'])) ?>
</div>

<!-- CONVERSATION -->
<div class="card p-3 mb-3">
<h6>Conversation</h6>

<?php if (empty($replies)): ?>
    <div class="text-muted">No replies yet.</div>
<?php endif; ?>

<?php foreach ($replies as $r): ?>
<div class="border p-2 mb-2">
    <strong>Admin:</strong><br>
    <?= nl2br(h($r['reply'])) ?><br>
    <small class="text-muted"><?= h($r['created_at']) ?></small>
</div>
<?php endforeach; ?>
</div>

<!-- REPLY FORM -->
<?php if ($ticket['status'] !== 'closed'): ?>
<div class="card p-3">
<h6>Reply to Ticket</h6>

<form method="post">
    <textarea name="reply" class="form-control mb-2" rows="4" required></textarea>
    <button class="btn btn-primary">Send Reply</button>

    <a href="view_ticket.php?id=<?= $ticket['id'] ?>&close=1"
       class="btn btn-success ms-2"
       onclick="return confirm('Close this ticket?')">
       Close Ticket
    </a>
</form>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/admin_footer.php'; ?>
