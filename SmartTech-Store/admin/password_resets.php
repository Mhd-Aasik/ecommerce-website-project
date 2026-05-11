<?php
$page_title = 'Password Reset Requests';
require_once __DIR__ . '/header.php';

$resetRequests = db()->query(
    'SELECT pr.reset_id, pr.created_at, pr.expires_at,
            u.user_id, u.name, u.email
     FROM password_resets pr
     JOIN users u ON u.user_id = pr.user_id
     ORDER BY pr.created_at DESC'
)->fetchAll();

$activeCount = 0;
$expiredCount = 0;
foreach ($resetRequests as $request) {
    if (strtotime($request['expires_at']) >= time()) {
        $activeCount++;
    } else {
        $expiredCount++;
    }
}
?>

<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:24px;">
    <div class="metric-card blue">
        <div class="metric-icon blue"><i class="bi bi-key-fill"></i></div>
        <div class="metric-value"><?= count($resetRequests) ?></div>
        <div class="metric-label">Total Requests</div>
    </div>
    <div class="metric-card green">
        <div class="metric-icon green"><i class="bi bi-check-circle-fill"></i></div>
        <div class="metric-value"><?= $activeCount ?></div>
        <div class="metric-label">Active Tokens</div>
    </div>
    <div class="metric-card orange">
        <div class="metric-icon orange"><i class="bi bi-clock-history"></i></div>
        <div class="metric-value"><?= $expiredCount ?></div>
        <div class="metric-label">Expired Tokens</div>
    </div>
</div>

<div class="alert alert-info" style="margin-bottom:20px;">
    <i class="bi bi-shield-lock-fill"></i>
    Reset tokens are stored as hashes, so the actual token is not shown in admin.
</div>

<div class="panel" style="padding:0;overflow:hidden;">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Request</th>
                <th>User</th>
                <th>Status</th>
                <th>Requested</th>
                <th>Expires</th>
            </tr>
        </thead>
        <tbody>
        <?php if (!$resetRequests): ?>
            <tr>
                <td colspan="5" style="text-align:center;padding:28px;color:var(--text-muted);">
                    No password reset requests yet.
                </td>
            </tr>
        <?php endif; ?>

        <?php foreach ($resetRequests as $request): ?>
            <?php
            $isActive = strtotime($request['expires_at']) >= time();
            $status = $isActive ? 'active' : 'expired';
            ?>
            <tr>
                <td>
                    <strong style="color:var(--blue-light);font-family:'Syne',sans-serif;">
                        #<?= (int) $request['reset_id'] ?>
                    </strong>
                </td>
                <td>
                    <div style="display:flex;align-items:center;gap:10px;">
                        <div style="width:32px;height:32px;background:var(--gradient-blue);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.8rem;font-weight:800;color:white;flex-shrink:0;">
                            <?= strtoupper(substr($request['name'], 0, 1)) ?>
                        </div>
                        <div>
                            <div style="font-weight:600;color:var(--text-primary);font-size:.875rem;"><?= e($request['name']) ?></div>
                            <div style="font-size:.75rem;color:var(--text-muted);"><?= e($request['email']) ?></div>
                        </div>
                    </div>
                </td>
                <td>
                    <span class="badge <?= $isActive ? 'badge-completed' : 'badge-cancelled' ?>">
                        <?= e($status) ?>
                    </span>
                </td>
                <td style="font-size:.78rem;color:var(--text-muted);">
                    <?= date('d M Y, H:i', strtotime($request['created_at'])) ?>
                </td>
                <td style="font-size:.78rem;color:var(--text-muted);">
                    <?= date('d M Y, H:i', strtotime($request['expires_at'])) ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<style>
@media (max-width: 900px) {
    div[style*="grid-template-columns:repeat(3,1fr)"] { grid-template-columns: 1fr !important; }
}
</style>

<?php require_once __DIR__ . '/footer.php'; ?>
