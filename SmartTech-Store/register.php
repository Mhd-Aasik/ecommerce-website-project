<?php
$page_title = 'Create Account';
require_once __DIR__ . '/includes/header.php';

if (is_logged_in()) redirect('index.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name     = trim($_POST['name'] ?? '');
    $email    = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $phone    = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if ($name === '' || !$email || strlen($password) < 6) {
        flash('error', 'Please enter a valid name, email, and password (min 6 characters).');
    } elseif ($password !== $confirm) {
        flash('error', 'Passwords do not match.');
    } else {
        try {
            $stmt = db()->prepare(
                'INSERT INTO users (name, email, password, phone, role) VALUES (?, ?, ?, ?, "customer")'
            );
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $phone]);
            flash('success', 'Account created! Please login.');
            redirect('login.php');
        } catch (PDOException $e) {
            flash('error', 'Email address is already registered. Try logging in.');
        }
    }
}
?>

<div class="auth-shell">
    <div class="auth-card fade-up">
        <div class="auth-logo">
            <div class="brand-icon"><i class="bi bi-cpu-fill"></i></div>
            SmartTech Store
        </div>
        <h1 class="auth-title">Create account</h1>
        <p class="auth-subtitle">Join SmartTech for the best electronics deals</p>

        <form method="post" style="display:grid;gap:14px;">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="form-group" style="margin:0;">
                <label class="form-label"><i class="bi bi-person"></i> Full Name *</label>
                <input class="form-control" name="name" placeholder="Your full name" required
                       value="<?= e($_POST['name'] ?? '') ?>">
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label"><i class="bi bi-envelope"></i> Email Address *</label>
                <input class="form-control" type="email" name="email" placeholder="you@example.com" required
                       value="<?= e($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label"><i class="bi bi-telephone"></i> Phone Number</label>
                <input class="form-control" name="phone" placeholder="+94 77 XXX XXXX"
                       value="<?= e($_POST['phone'] ?? '') ?>">
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label"><i class="bi bi-lock"></i> Password *</label>
                <input class="form-control" type="password" name="password" placeholder="Min 6 characters" minlength="6" required>
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label"><i class="bi bi-lock-fill"></i> Confirm Password *</label>
                <input class="form-control" type="password" name="confirm_password" placeholder="Repeat password" required>
            </div>
            <button class="btn-primary w-100" style="justify-content:center;font-size:1rem;padding:13px;">
                <i class="bi bi-person-plus-fill"></i> Create Account
            </button>
        </form>

        <div class="auth-divider">or</div>
        <p style="text-align:center;color:var(--text-muted);font-size:.875rem;">
            Already have an account? <a href="login.php" style="color:var(--blue-light);font-weight:600;">Sign in</a>
        </p>

        <div style="font-size:.75rem;color:var(--text-muted);text-align:center;line-height:1.6;">
            <i class="bi bi-shield-lock"></i> Passwords are hashed with PHP <code>password_hash()</code>. We never store plain text passwords.
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
