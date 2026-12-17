<?php
require_once __DIR__ . '/includes/functions.php';

if (user()) {
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    $s = $pdo->prepare('SELECT id, name, email, phone, password_hash, role FROM users WHERE email = ? AND is_active = 1 LIMIT 1');
    $s->execute([$email]);
    $u = $s->fetch();

    if ($u && password_verify($password, $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'    => (int)$u['id'],
            'name'  => $u['name'],
            'email' => $u['email'],
            'phone' => $u['phone'],
            'role'  => $u['role']
        ];
        $nextUrl = $_SESSION['redirect_after_login'] ?? '';
        unset($_SESSION['redirect_after_login']);
        flash('success', 'Welcome back, ' . $u['name'] . '.');
        if ($nextUrl !== '') {
            redirect(safe_local_redirect($nextUrl, 'index.php'));
        }
        redirect($u['role'] === 'admin' ? 'admin/index.php' : 'index.php');
    }

    flash('error', 'Email or password is incorrect.');
}

$pageTitle = 'Log in';
require 'includes/header.php';
?>

<div class="container" style="padding: 45px 0 70px;">
    <div class="form-card" style="margin: auto; max-width: 520px;">
        <span class="eyebrow">Welcome back</span>
        <h1 style="font: 38px Georgia, serif; margin: 8px 0 25px;">Log in to PRASH.</h1>

        <form method="post" data-validate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="field">
                <label for="login_email">Email address</label>
                <input id="login_email" name="email" type="email" required autocomplete="email">
            </div>

            <div class="field">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                    <label for="login_password" style="margin: 0;">Password</label>
                    <a class="text-link" href="forgot-password.php" style="font-size: 11px;">Forgot password?</a>
                </div>
                <input id="login_password" name="password" type="password" required autocomplete="current-password">
            </div>

            <button class="btn" type="submit" style="width: 100%;">Log in</button>
        </form>

        <p class="muted" style="margin-top: 18px;">
            New here? <a class="text-link" href="register.php">Create an account</a>
        </p>

        <div class="auth-divider"><span>or continue with</span></div>

        <?php require_once __DIR__ . '/config/google.php'; ?>
        <?php if (GOOGLE_CLIENT_ID === 'YOUR_GOOGLE_WEB_CLIENT_ID.apps.googleusercontent.com'): ?>
            <div class="google-signin-note">
                Google sign-in setup is pending. Add your Google Web Client ID in config/google.php to enable it.
            </div>
        <?php else: ?>
            <div class="google-signin-wrap">
                <div id="google-signin"
                     data-google-login
                     data-client-id="<?= e(GOOGLE_CLIENT_ID) ?>"
                     data-csrf="<?= e(csrf_token()) ?>">
                </div>
            </div>
            <script src="assets/js/google-auth.js" defer></script>
        <?php endif; ?>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
