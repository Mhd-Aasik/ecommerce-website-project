<?php
$page_title = 'Login';
require_once __DIR__ . '/includes/header.php';

if (is_logged_in()) redirect('index.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email    = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'] ?? '';
    $stmt     = db()->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $found = $stmt->fetch();

    if ($found && password_verify($password, $found['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $found['user_id'];
        flash('success', 'Welcome back, ' . $found['name'] . '!');
        redirect($found['role'] === 'admin' ? 'admin/index.php' : 'index.php');
    }
    flash('error', 'Invalid email or password.');
}
?>

<div class="auth-shell">
    <div class="auth-card fade-up">
        <div class="auth-logo">
            <div class="brand-icon"><i class="bi bi-cpu-fill"></i></div>
            SmartTech Store
        </div>
        <h1 class="auth-title">Welcome back</h1>
        <p class="auth-subtitle">Sign in to your account to continue shopping</p>

        <form method="post" style="display:grid;gap:14px;">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="form-group" style="margin:0;">
                <label class="form-label"><i class="bi bi-envelope"></i> Email Address</label>
                <input class="form-control" type="email" name="email"
                       placeholder="you@example.com" required
                       value="<?= e($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label"><i class="bi bi-lock"></i> Password</label>
                <div style="position:relative;">
                    <input class="form-control" type="password" name="password"
                           id="pwdInput" placeholder="Enter your password" required style="padding-right:44px;">
                    <button type="button" onclick="togglePwd()" style="position:absolute;right:0;top:0;height:100%;padding:0 14px;background:none;border:none;color:var(--text-muted);cursor:pointer;">
                        <i class="bi bi-eye" id="pwdEye"></i>
                    </button>
                </div>
            </div>
            <div style="display:flex;justify-content:flex-end;">
                <a href="password_reset.php" style="font-size:.82rem;color:var(--text-muted);">Forgot password?</a>
            </div>
            <button class="btn-primary w-100" style="justify-content:center;font-size:1rem;padding:13px;">
                <i class="bi bi-box-arrow-in-right"></i> Sign In
            </button>
        </form>

        <div class="auth-divider">or</div>
        <p style="text-align:center;color:var(--text-muted);font-size:.875rem;">
            Don't have an account? <a href="register.php" style="color:var(--blue-light);font-weight:600;">Create one</a>
        </p>

        <div class="demo-hint">
            <i class="bi bi-info-circle"></i>
            <strong>Demo credentials:</strong><br>
            Admin: <strong>admin@smarttech.lk</strong> / <strong>password</strong><br>
            Customer: <strong>customer@smarttech.lk</strong> / <strong>password</strong>
        </div>
    </div>
</div>

<script>
function togglePwd() {
    var i = document.getElementById('pwdInput');
    var e = document.getElementById('pwdEye');
    if (i.type === 'password') { i.type = 'text'; e.className = 'bi bi-eye-slash'; }
    else { i.type = 'password'; e.className = 'bi bi-eye'; }
}
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
