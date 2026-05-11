<?php
$page_title = 'Password Reset';
require_once __DIR__ . '/includes/functions.php';

$mode = 'request';
$token = $_GET['token'] ?? $_POST['token'] ?? '';
$userId = (int) ($_GET['uid'] ?? $_POST['uid'] ?? 0);
$resetUser = null;
$resetError = null;
$demoResetLink = null;

function find_valid_password_reset(int $userId, string $token): ?array
{
    if ($userId <= 0 || $token === '') {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT pr.*, u.name, u.email
         FROM password_resets pr
         JOIN users u ON u.user_id = pr.user_id
         WHERE pr.user_id = ? AND pr.expires_at >= NOW()
         ORDER BY pr.created_at DESC'
    );
    $stmt->execute([$userId]);

    foreach ($stmt->fetchAll() as $row) {
        if (password_verify($token, $row['token'])) {
            return $row;
        }
    }

    return null;
}

if ($token !== '' || $userId > 0) {
    $mode = 'reset';
    $resetUser = find_valid_password_reset($userId, $token);
    if (!$resetUser) {
        $resetError = 'This reset link is invalid or expired. Please request a new one.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'request';

    if ($action === 'request') {
        $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
        if ($email) {
            $stmt = db()->prepare('SELECT user_id FROM users WHERE email = ?');
            $stmt->execute([$email]);
            if ($user = $stmt->fetch()) {
                db()->prepare('DELETE FROM password_resets WHERE user_id = ?')->execute([$user['user_id']]);

                $plainToken = bin2hex(random_bytes(32));
                $stmt = db()->prepare(
                    'INSERT INTO password_resets (user_id, token, expires_at)
                     VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))'
                );
                $stmt->execute([$user['user_id'], password_hash($plainToken, PASSWORD_DEFAULT)]);

                $demoResetLink = 'password_reset.php?uid=' . (int) $user['user_id'] . '&token=' . urlencode($plainToken);
                $_SESSION['demo_reset_link'] = $demoResetLink;
            }
        }
        flash('success', 'If that email exists, a 15-minute one-time reset link was created.');
    }

    if ($action === 'reset') {
        $mode = 'reset';
        $resetUser = find_valid_password_reset($userId, $token);
        if (!$resetUser) {
            $resetError = 'This reset link is invalid or expired. Please request a new one.';
        } else {
            $password = $_POST['password'] ?? '';
            $confirm = $_POST['confirm_password'] ?? '';

            if (strlen($password) < 8) {
                $resetError = 'Password must be at least 8 characters.';
            } elseif ($password !== $confirm) {
                $resetError = 'New password and confirmation do not match.';
            } else {
                db()->prepare('UPDATE users SET password = ? WHERE user_id = ?')
                    ->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
                db()->prepare('DELETE FROM password_resets WHERE user_id = ?')->execute([$userId]);
                unset($_SESSION['demo_reset_link']);
                flash('success', 'Password changed successfully. Please login with your new password.');
                redirect('login.php');
            }
        }
    }
}

if (!$demoResetLink && !empty($_SESSION['demo_reset_link'])) {
    $demoResetLink = $_SESSION['demo_reset_link'];
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="auth-shell">
    <div class="auth-card fade-up">
        <div class="auth-logo">
            <div class="brand-icon"><i class="bi bi-cpu-fill"></i></div>
            SmartTech Store
        </div>

        <?php if ($mode === 'reset'): ?>
            <h1 class="auth-title">Create New Password</h1>
            <p class="auth-subtitle">
                <?= $resetUser ? 'Resetting password for ' . e($resetUser['email']) : e($resetError) ?>
            </p>

            <?php if ($resetUser): ?>
                <?php
                $remaining = max(0, strtotime($resetUser['expires_at']) - time());
                $minutes = (int) ceil($remaining / 60);
                ?>
                <div class="alert alert-info" style="margin-bottom:14px;">
                    <i class="bi bi-clock-fill"></i> Link expires in about <?= $minutes ?> minute<?= $minutes !== 1 ? 's' : '' ?>.
                </div>
                <?php if ($resetError): ?>
                    <div class="alert alert-danger" style="margin-bottom:14px;">
                        <i class="bi bi-exclamation-triangle-fill"></i> <?= e($resetError) ?>
                    </div>
                <?php endif; ?>
                <form method="post" style="display:grid;gap:14px;">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="reset">
                    <input type="hidden" name="uid" value="<?= (int) $userId ?>">
                    <input type="hidden" name="token" value="<?= e($token) ?>">
                    <div class="form-group" style="margin:0;">
                        <label class="form-label"><i class="bi bi-lock"></i> New Password</label>
                        <input class="form-control" type="password" name="password" minlength="8" required>
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label class="form-label"><i class="bi bi-lock-fill"></i> Confirm Password</label>
                        <input class="form-control" type="password" name="confirm_password" minlength="8" required>
                    </div>
                    <button class="btn-primary w-100" style="justify-content:center;padding:13px;">
                        <i class="bi bi-check-circle-fill"></i> Change Password
                    </button>
                </form>
            <?php else: ?>
                <a href="password_reset.php" class="btn-primary w-100" style="justify-content:center;">
                    Request New Link
                </a>
            <?php endif; ?>
        <?php else: ?>
            <h1 class="auth-title">Reset Password</h1>
            <p class="auth-subtitle">Enter your email to create a secure one-time reset link.</p>
            <form method="post" style="display:grid;gap:14px;">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="request">
                <div class="form-group" style="margin:0;">
                    <label class="form-label"><i class="bi bi-envelope"></i> Email Address</label>
                    <input class="form-control" type="email" name="email" placeholder="you@example.com" required>
                </div>
                <button class="btn-primary w-100" style="justify-content:center;padding:13px;">
                    <i class="bi bi-send"></i> Request Reset
                </button>
            </form>

            <?php if ($demoResetLink): ?>
                <div class="alert alert-info" style="margin-top:16px;display:block;">
                    <strong>Demo reset link:</strong><br>
                    <a href="<?= e($demoResetLink) ?>" style="color:var(--blue-light);word-break:break-all;">
                        <?= e($demoResetLink) ?>
                    </a>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <p style="text-align:center;margin-top:16px;font-size:.875rem;color:var(--text-muted);">
            <a href="login.php" style="color:var(--blue-light);">Back to Login</a>
        </p>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
