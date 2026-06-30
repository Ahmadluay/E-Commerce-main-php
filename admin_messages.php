<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_admin();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require_valid($_POST);
    $action = (string) ($_POST['action'] ?? '');
    $messageId = validate_id_field($_POST, 'message_id', 'Message', $errors);

    if (!validation_has_errors($errors)) {
        if ($action === 'mark_read') {
            $updated = messages_mark_read((int) $messageId);
            flash($updated ? 'success' : 'error', $updated ? 'Message marked as read.' : 'Message was not found.');
            redirect('admin_messages.php');
        }

        if ($action === 'delete') {
            $deleted = messages_delete((int) $messageId);
            flash($deleted ? 'success' : 'error', $deleted ? 'Message deleted.' : 'Message was not found.');
            redirect('admin_messages.php');
        }

        flash('error', 'Unknown message action.');
        redirect('admin_messages.php');
    }
}

$messages = messages_list();

render_header('Admin Messages');
?>
<section class="page-heading">
    <p class="eyebrow">Admin</p>
    <h1>Messages</h1>
    <p>Read customer contact submissions, mark handled messages, and clear old records.</p>
</section>

<?php render_errors($errors); ?>

<section class="message-list">
    <?php if ($messages === []): ?>
        <div class="empty-state">No contact messages are available yet.</div>
    <?php else: ?>
        <?php foreach ($messages as $message): ?>
            <article class="message-card <?= (int) $message['is_read'] === 0 ? 'message-unread' : '' ?>">
                <div class="message-meta">
                    <div>
                        <h2><?= e($message['subject'] ?: 'No subject') ?></h2>
                        <p><?= e($message['name']) ?> &lt;<?= e($message['email']) ?>&gt;</p>
                    </div>
                    <span class="status-badge <?= (int) $message['is_read'] === 0 ? 'status-pending' : 'status-muted' ?>">
                        <?= (int) $message['is_read'] === 0 ? 'Unread' : 'Read' ?>
                    </span>
                </div>
                <p class="message-body"><?= nl2br(e($message['message'])) ?></p>
                <div class="message-actions">
                    <span class="table-subtext"><?= e($message['submitted_at']) ?></span>
                    <?php if ((int) $message['is_read'] === 0): ?>
                        <form method="post" action="<?= attr(url('admin_messages.php')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="mark_read">
                            <input type="hidden" name="message_id" value="<?= attr($message['message_id']) ?>">
                            <button class="button button-small" type="submit">Mark Read</button>
                        </form>
                    <?php endif; ?>
                    <form method="post" action="<?= attr(url('admin_messages.php')) ?>" onsubmit="return confirm('Delete this message?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="message_id" value="<?= attr($message['message_id']) ?>">
                        <button class="button button-danger button-small" type="submit">Delete</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
<?php render_footer(); ?>
