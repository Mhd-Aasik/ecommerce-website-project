<?php
$page_title = 'User Management';
require_once __DIR__ . '/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $userId = (int) ($_POST['user_id'] ?? 0);
    $role   = in_array($_POST['role'] ?? '', ['admin', 'customer'], true) ? $_POST['role'] : 'customer';

    if ($userId === (int) current_user()['user_id']) {
        flash('error', 'You cannot change your own role while logged in.');
    } else {
        $stmt = db()->prepare('UPDATE users SET role = ? WHERE user_id = ?');
        $stmt->execute([$role, $userId]);
        flash('success', 'User role updated.');
    }
    redirect('users.php');
}

$users = db()->query(
    'SELECT u.*, 
            COUNT(DISTINCT o.order_id) AS order_count,
            COALESCE(SUM(o.total_price),0) AS total_spent
     FROM users u
     LEFT JOIN orders o ON o.user_id = u.user_id
     GROUP BY u.user_id
     ORDER BY u.created_at DESC'
)->fetchAll();

$totalAdmins    = count(array_filter($users, fn($u) => $u['role'] === 'admin'));
$totalCustomers = count($users) - $totalAdmins;
?>

<!-- STATS -->
<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:24px;">
    <div class="metric-card blue">
        <div class="metric-icon blue"><i class="bi bi-people-fill"></i></div>
        <div class="metric-value"><?= count($users) ?></div>
        <div class="metric-label">Total Users</div>
    </div>
    <div class="metric-card cyan">
        <div class="metric-icon cyan"><i class="bi bi-person-fill"></i></div>
        <div class="metric-value"><?= $totalCustomers ?></div>
        <div class="metric-label">Customers</div>
    </div>
    <div class="metric-card orange">
        <div class="metric-icon orange"><i class="bi bi-shield-fill"></i></div>
        <div class="metric-value"><?= $totalAdmins ?></div>
        <div class="metric-label">Admins</div>
    </div>
</div>

<div class="panel" style="padding:0;overflow:hidden;">
    <table class="admin-table">
        <thead>
            <tr>
                <th>User</th>
                <th>Phone</th>
                <th>Role</th>
                <th>Orders</th>
                <th>Spent</th>
                <th>Joined</th>
                <th>Change Role</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($users as $user): ?>
            <tr>
                <td>
                    <div style="display:flex;align-items:center;gap:10px;">
                        <div style="width:32px;height:32px;background:var(--gradient-blue);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.8rem;font-weight:800;color:white;flex-shrink:0;">
                            <?= strtoupper(substr($user['name'], 0, 1)) ?>
                        </div>
                        <div>
                            <div style="font-weight:600;color:var(--text-primary);font-size:.875rem;"><?= e($user['name']) ?></div>
                            <div style="font-size:.75rem;color:var(--text-muted);"><?= e($user['email']) ?></div>
                        </div>
                    </div>
                </td>
                <td style="font-size:.82rem;color:var(--text-secondary);"><?= e($user['phone'] ?? '—') ?></td>
                <td><?= status_badge($user['role']) ?></td>
                <td>
                    <span style="background:var(--navy-2);border:1px solid var(--navy-border);border-radius:20px;padding:3px 10px;font-size:.78rem;">
                        <?= (int) $user['order_count'] ?>
                    </span>
                </td>
                <td style="font-family:'Syne',sans-serif;font-weight:700;font-size:.82rem;color:var(--blue-light);">
                    <?= $user['total_spent'] > 0 ? money((float) $user['total_spent']) : '—' ?>
                </td>
                <td style="font-size:.78rem;color:var(--text-muted);"><?= date('d M Y', strtotime($user['created_at'])) ?></td>
                <td>
                    <?php if ((int) $user['user_id'] !== (int) current_user()['user_id']): ?>
                    <form method="post" style="display:flex;gap:8px;align-items:center;">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="user_id" value="<?= (int) $user['user_id'] ?>">
                        <select class="form-select" name="role" style="font-size:.8rem;padding:5px 28px 5px 10px;width:auto;">
                            <option value="customer" <?= $user['role'] === 'customer' ? 'selected' : '' ?>>Customer</option>
                            <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                        </select>
                        <button class="btn-primary btn-sm"><i class="bi bi-check-lg"></i></button>
                    </form>
                    <?php else: ?>
                        <span style="font-size:.78rem;color:var(--text-muted);font-style:italic;">You</span>
                    <?php endif; ?>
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
