<?php
$page_title = 'Contact Messages';
require_once __DIR__ . '/header.php';
ensure_contact_schema();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $messageId = (int) ($_POST['message_id'] ?? 0);
    $action    = $_POST['action'] ?? '';

    if ($action === 'set_status') {
        $status = in_array($_POST['status'] ?? '', ['new', 'read', 'replied'], true) ? $_POST['status'] : 'new';
        db()->prepare('UPDATE contact_messages SET status = ? WHERE message_id = ?')->execute([$status, $messageId]);
        flash('success', 'Message status updated.');
    } elseif ($action === 'delete') {
        db()->prepare('DELETE FROM contact_messages WHERE message_id = ?')->execute([$messageId]);
        flash('success', 'Message deleted.');
    }
    redirect('messages.php');
}

$messages = db()->query('SELECT * FROM contact_messages ORDER BY created_at DESC')->fetchAll();
$newCount = count(array_filter($messages, fn($m) => $m['status'] === 'new'));
?>

<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:24px;">
    <div class="metric-card blue">
        <div class="metric-icon blue"><i class="bi bi-envelope-fill"></i></div>
        <div class="metric-value"><?= count($messages) ?></div>
        <div class="metric-label">Total Messages</div>
    </div>
    <div class="metric-card orange">
        <div class="metric-icon orange"><i class="bi bi-envelope-exclamation-fill"></i></div>
        <div class="metric-value"><?= $newCount ?></div>
        <div class="metric-label">Unread</div>
    </div>
    <div class="metric-card green">
        <div class="metric-icon green"><i class="bi bi-envelope-check-fill"></i></div>
        <div class="metric-value"><?= count($messages) - $newCount ?></div>
        <div class="metric-label">Handled</div>
    </div>
</div>

<div class="panel" style="padding:0;overflow:hidden;">
    <table class="admin-table">
        <thead>
            <tr>
                <th>From</th>
                <th>Subject</th>
                <th>Message</th>
                <th>Received</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (!$messages): ?>
            <tr><td colspan="6" style="text-align:center;padding:32px;color:var(--text3);">No messages yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($messages as $msg): ?>
            <tr>
                <td>
                    <div style="font-weight:600;color:var(--text);font-size:.875rem;"><?= e($msg['name']) ?></div>
                    <div style="font-size:.75rem;color:var(--text3);"><?= e($msg['email']) ?></div>
                    <?php if ($msg['phone']): ?>
                        <div style="font-size:.75rem;color:var(--text3);"><?= e($msg['phone']) ?></div>
                    <?php endif; ?>
                </td>
                <td style="font-size:.85rem;color:var(--text2);font-weight:600;max-width:160px;"><?= e($msg['subject']) ?></td>
                <td style="font-size:.8rem;color:var(--text3);max-width:280px;">
                    <?= e(mb_strimwidth($msg['message'], 0, 120, '…')) ?>
                </td>
                <td style="font-size:.78rem;color:var(--text3);white-space:nowrap;"><?= date('d M Y, h:i A', strtotime($msg['created_at'])) ?></td>
                <td><?= status_badge($msg['status']) ?></td>
                <td>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="message_id" value="<?= (int) $msg['message_id'] ?>">
                            <input type="hidden" name="action" value="set_status">
                            <select name="status" class="form-select" style="font-size:.75rem;padding:5px 24px 5px 8px;width:auto;" onchange="this.form.submit()">
                                <option value="new" <?= $msg['status'] === 'new' ? 'selected' : '' ?>>New</option>
                                <option value="read" <?= $msg['status'] === 'read' ? 'selected' : '' ?>>Read</option>
                                <option value="replied" <?= $msg['status'] === 'replied' ? 'selected' : '' ?>>Replied</option>
                            </select>
                        </form>
                        <a href="mailto:<?= e($msg['email']) ?>" class="btn-secondary btn-sm"><i class="bi bi-reply-fill"></i></a>
                        <form method="post" onsubmit="return confirm('Delete this message?');">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="message_id" value="<?= (int) $msg['message_id'] ?>">
                            <input type="hidden" name="action" value="delete">
                            <button class="btn-outline-danger btn-sm"><i class="bi bi-trash3"></i></button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<style>
@media (max-width: 900px) {
    div[style*="grid-template-columns:repeat(3,1fr)"] { grid-template-columns: 1fr 1fr !important; }
}
</style>

<?php require_once __DIR__ . '/footer.php'; ?>
