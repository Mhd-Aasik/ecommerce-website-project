<?php
$page_title = 'My Profile';
require_once __DIR__ . '/includes/functions.php';
require_login();
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'profile';

    if ($action === 'profile') {
        $name  = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        if ($name === '') {
            flash('error', 'Name is required.');
        } else {
            $stmt = db()->prepare('UPDATE users SET name = ?, phone = ? WHERE user_id = ?');
            $stmt->execute([$name, $phone, $user['user_id']]);
            flash('success', 'Profile updated successfully!');
            redirect('profile.php');
        }
    }

    if ($action === 'password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        $stmt = db()->prepare('SELECT password FROM users WHERE user_id = ?');
        $stmt->execute([$user['user_id']]);
        $passwordHash = (string) $stmt->fetchColumn();

        if (!password_verify($currentPassword, $passwordHash)) {
            flash('error', 'Current password is incorrect.');
        } elseif (strlen($newPassword) < 8) {
            flash('error', 'New password must be at least 8 characters.');
        } elseif ($newPassword !== $confirmPassword) {
            flash('error', 'New password and confirmation do not match.');
        } else {
            db()->prepare('UPDATE users SET password = ? WHERE user_id = ?')
                ->execute([password_hash($newPassword, PASSWORD_DEFAULT), $user['user_id']]);
            unset($_SESSION['user_id']);
            flash('success', 'Password changed. Please login again with your new password.');
            redirect('login.php');
        }
        redirect('profile.php');
    }
}

$orderCount  = (int) db()->prepare('SELECT COUNT(*) FROM orders WHERE user_id = ?')
    ->execute([$user['user_id']]) ? db()->query("SELECT COUNT(*) FROM orders WHERE user_id = {$user['user_id']}")->fetchColumn() : 0;
$totalSpent  = (float) db()->query("SELECT COALESCE(SUM(total_price),0) FROM orders WHERE user_id = {$user['user_id']} AND order_status IN ('processing','completed')")->fetchColumn();
$wishCount   = (int) db()->query("SELECT COUNT(*) FROM wishlist_items WHERE user_id = {$user['user_id']}")->fetchColumn();
require_once __DIR__ . '/includes/header.php';
?>

<div class="container section-pad">
    <div class="section-head fade-up">
        <span class="section-label">Account</span>
        <h1 style="font-size:1.8rem;font-weight:800;">My Profile</h1>
    </div>

    <div style="display:grid;grid-template-columns:1fr 2fr;gap:24px;align-items:start;">
        <!-- SIDEBAR -->
        <div>
            <div class="panel text-center fade-up" style="margin-bottom:14px;">
                <div style="width:80px;height:80px;background:linear-gradient(135deg,#3b82f6,#1d4ed8);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:2rem;color:white;margin:0 auto 14px;font-family:'Outfit',sans-serif;font-weight:800;">
                    <?= strtoupper(substr($user['name'], 0, 1)) ?>
                </div>
                <div style="font-family:'Outfit',sans-serif;font-weight:800;font-size:1.05rem;"><?= e($user['name']) ?></div>
                <div style="color:var(--text3);font-size:.82rem;margin:4px 0 10px;"><?= e($user['email']) ?></div>
                <span class="badge <?= $user['role'] === 'admin' ? 'badge-processing' : 'badge-default' ?>">
                    <i class="bi bi-<?= $user['role'] === 'admin' ? 'shield-fill-check' : 'person' ?>"></i>
                    <?= ucfirst(e($user['role'])) ?>
                </span>
                <div style="font-size:.75rem;color:var(--text3);margin-top:10px;">
                    Member since <?= date('M Y', strtotime($user['created_at'])) ?>
                </div>
            </div>

            <!-- STATS -->
            <div style="display:grid;gap:10px;" class="fade-up stagger-1">
                <div class="panel" style="padding:16px;display:flex;align-items:center;gap:14px;">
                    <div class="metric-icon blue"><i class="bi bi-receipt"></i></div>
                    <div><div style="font-family:'Outfit',sans-serif;font-weight:800;font-size:1.2rem;"><?= $orderCount ?></div>
                    <div class="metric-label">Total Orders</div></div>
                </div>
                <div class="panel" style="padding:16px;display:flex;align-items:center;gap:14px;">
                    <div class="metric-icon green"><i class="bi bi-cash-stack"></i></div>
                    <div><div style="font-family:'Outfit',sans-serif;font-weight:800;font-size:1.1rem;"><?= money($totalSpent) ?></div>
                    <div class="metric-label">Total Spent</div></div>
                </div>
                <div class="panel" style="padding:16px;display:flex;align-items:center;gap:14px;">
                    <div class="metric-icon orange"><i class="bi bi-heart-fill"></i></div>
                    <div><div style="font-family:'Outfit',sans-serif;font-weight:800;font-size:1.2rem;"><?= $wishCount ?></div>
                    <div class="metric-label">Wishlist Items</div></div>
                </div>
            </div>

            <div style="display:grid;gap:8px;margin-top:14px;" class="fade-up stagger-2">
                <a href="orders.php" class="btn-secondary" style="justify-content:center;"><i class="bi bi-receipt"></i> My Orders</a>
                <a href="wishlist.php" class="btn-secondary" style="justify-content:center;"><i class="bi bi-heart"></i> My Wishlist</a>
                <?php if (is_admin()): ?>
                    <a href="admin/index.php" class="btn-primary" style="justify-content:center;"><i class="bi bi-speedometer2"></i> Admin Panel</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- FORM -->
        <div class="panel fade-up stagger-1">
            <div class="panel-title"><i class="bi bi-person-gear" style="color:var(--blue2);"></i> Edit Profile</div>
            <form method="post" style="display:grid;gap:16px;">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="profile">
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Full Name *</label>
                    <input class="form-control" name="name" value="<?= e($user['name']) ?>" required>
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Email Address <span style="color:var(--text3);font-weight:400;">(cannot change)</span></label>
                    <input class="form-control" value="<?= e($user['email']) ?>" disabled style="opacity:.6;">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Phone Number</label>
                    <input class="form-control" name="phone" value="<?= e($user['phone'] ?? '') ?>" placeholder="+94 77 XXX XXXX">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Member Since</label>
                    <input class="form-control" value="<?= date('d F Y', strtotime($user['created_at'])) ?>" disabled style="opacity:.6;">
                </div>
                <button class="btn-primary" style="width:fit-content;"><i class="bi bi-check-circle"></i> Save Changes</button>
            </form>

            <div style="height:1px;background:var(--border);margin:24px 0;"></div>

            <div class="panel-title"><i class="bi bi-shield-lock-fill" style="color:var(--green);"></i> Change Password</div>
            <form method="post" style="display:grid;gap:16px;">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="password">
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Current Password *</label>
                    <input class="form-control" type="password" name="current_password" required>
                </div>
                <div class="profile-field-pair" style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                    <div class="form-group" style="margin:0;">
                        <label class="form-label">New Password *</label>
                        <input class="form-control" type="password" name="new_password" minlength="8" required>
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label class="form-label">Confirm Password *</label>
                        <input class="form-control" type="password" name="confirm_password" minlength="8" required>
                    </div>
                </div>
                <button class="btn-secondary" style="width:fit-content;">
                    <i class="bi bi-key-fill"></i> Change Password
                </button>
            </form>
        </div>
    </div>
</div>

<style>
@media (max-width: 768px) {
    .container > div[style*="grid-template-columns:1fr 2fr"] { grid-template-columns: 1fr !important; }
}
@media (max-width: 480px) {
    .profile-field-pair { grid-template-columns: 1fr !important; }
}
</style>
<?php require_once __DIR__ . '/includes/footer.php'; ?>


