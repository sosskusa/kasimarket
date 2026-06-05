<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$current = current_user();
$to_id   = (int)($_GET['to'] ?? 0);
$product_id = (int)($_GET['product'] ?? 0);

// Send a new message
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (verify_csrf($_POST['csrf_token'] ?? '')) {
        $receiver_id  = (int)$_POST['receiver_id'];
        $message_text = trim($_POST['message_text'] ?? '');
        $product_id   = (int)($_POST['product_id'] ?? 0) ?: null;

        if ($message_text !== '' && $receiver_id) {
            $stmt = $pdo->prepare(
                'INSERT INTO messages (sender_id, receiver_id, product_id, message_text)
                 VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$current['user_id'], $receiver_id, $product_id, $message_text]);
        }
        header('Location: ' . BASE_URL . '/messages.php?to=' . $receiver_id . ($product_id ? '&product=' . $product_id : ''));
        exit;
    }
}

// If a "to" user is specified, show the conversation
$conversation = null;
$other_user = null;
if ($to_id) {
    $stmt = $pdo->prepare('SELECT user_id, full_name, role FROM users WHERE user_id = ?');
    $stmt->execute([$to_id]);
    $other_user = $stmt->fetch();

    if ($other_user) {
        // Mark messages from this user as read
        $pdo->prepare('UPDATE messages SET is_read = TRUE WHERE sender_id = ? AND receiver_id = ?')
            ->execute([$to_id, $current['user_id']]);

        $stmt = $pdo->prepare(
            'SELECT * FROM messages
             WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)
             ORDER BY sent_at ASC'
        );
        $stmt->execute([$current['user_id'], $to_id, $to_id, $current['user_id']]);
        $conversation = $stmt->fetchAll();
    }
}

// List of conversations (latest message per other user)
$inbox = $pdo->prepare(
    'SELECT
        IF(sender_id = ?, receiver_id, sender_id) AS other_id,
        MAX(sent_at) AS last_at,
        (SELECT message_text FROM messages m2
            WHERE (m2.sender_id = ? AND m2.receiver_id = IF(messages.sender_id = ?, messages.receiver_id, messages.sender_id))
               OR (m2.receiver_id = ? AND m2.sender_id = IF(messages.sender_id = ?, messages.receiver_id, messages.sender_id))
            ORDER BY m2.sent_at DESC LIMIT 1) AS last_text,
        SUM(CASE WHEN receiver_id = ? AND is_read = FALSE THEN 1 ELSE 0 END) AS unread_count
     FROM messages
     WHERE sender_id = ? OR receiver_id = ?
     GROUP BY other_id
     ORDER BY last_at DESC'
);
$inbox->execute([
    $current['user_id'], $current['user_id'], $current['user_id'],
    $current['user_id'], $current['user_id'], $current['user_id'],
    $current['user_id'], $current['user_id']
]);
$conversations = $inbox->fetchAll();

// Enrich with names
foreach ($conversations as &$c) {
    $s = $pdo->prepare('SELECT full_name FROM users WHERE user_id = ?');
    $s->execute([$c['other_id']]);
    $c['name'] = $s->fetchColumn();
}
unset($c);

$page_title = 'Messages';
include __DIR__ . '/includes/header.php';
?>

<div class="container section">
    <div class="section-title"><h2>Messages</h2></div>

    <div style="display:grid; grid-template-columns: 1fr; gap: 16px;" id="msg-layout">
        <div>
            <h3 style="font-size: 0.95rem; margin-bottom: 8px;">Conversations</h3>
            <div class="conv-list">
                <?php if (empty($conversations)): ?>
                    <p class="text-muted">No messages yet. Start by messaging a seller from a listing.</p>
                <?php endif; ?>
                <?php foreach ($conversations as $c): ?>
                    <div class="conv-item <?= $c['unread_count'] > 0 ? 'unread' : '' ?>">
                        <a href="<?= BASE_URL ?>/messages.php?to=<?= (int)$c['other_id'] ?>">
                            <strong><?= e($c['name']) ?></strong>
                            <div class="text-muted" style="font-size: 0.85rem;">
                                <?= e(mb_substr($c['last_text'], 0, 50)) ?><?= mb_strlen($c['last_text']) > 50 ? '...' : '' ?>
                            </div>
                        </a>
                        <?php if ($c['unread_count'] > 0): ?>
                            <span class="badge badge-pending"><?= (int)$c['unread_count'] ?></span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div>
            <?php if ($other_user): ?>
                <h3 style="font-size: 0.95rem; margin-bottom: 8px;">
                    Conversation with <?= e($other_user['full_name']) ?>
                </h3>

                <div class="msg-thread" id="msg-thread">
                    <?php foreach ($conversation as $m): ?>
                        <div class="msg <?= $m['sender_id'] == $current['user_id'] ? 'msg-out' : 'msg-in' ?>">
                            <?= nl2br(e($m['message_text'])) ?>
                            <div class="msg-time"><?= pretty_date($m['sent_at']) ?></div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (empty($conversation)): ?>
                        <p class="text-muted text-center">No messages yet. Say hello!</p>
                    <?php endif; ?>
                </div>

                <form method="post" action="<?= BASE_URL ?>/messages.php">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="receiver_id" value="<?= (int)$other_user['user_id'] ?>">
                    <input type="hidden" name="product_id" value="<?= (int)$product_id ?>">
                    <div style="display: flex; gap: 8px;">
                        <input class="form-control" type="text" name="message_text"
                               placeholder="Type a message..." required autofocus>
                        <button class="btn" type="submit">Send</button>
                    </div>
                </form>
            <?php else: ?>
                <div class="alert alert-info">Select a conversation on the left, or message a seller from any listing.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
@media (min-width: 768px) {
    #msg-layout { grid-template-columns: 280px 1fr !important; }
}
</style>

<script>
// Auto-scroll thread to the bottom
var thread = document.getElementById('msg-thread');
if (thread) thread.scrollTop = thread.scrollHeight;
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
