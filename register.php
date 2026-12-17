<?php
require_once __DIR__ . '/includes/functions.php';

if (user()) {
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8 || $password !== $confirm) {
        flash('error', 'Check your name and email. Passwords must match and be at least 8 characters.');
    } else {
        try {
            $s = $pdo->prepare("INSERT INTO users(name, email, phone, password_hash, role) VALUES(?, ?, ?, ?, 'customer')");
            $s->execute([$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]);

            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'    => (int)$pdo->lastInsertId(),
                'name'  => $name,
                'email' => $email,
                'role'  => 'customer',
                'phone' => $phone
            ];

            $nextUrl = $_SESSION['redirect_after_login'] ?? '';
            unset($_SESSION['redirect_after_login']);
            flash('success', 'Your account is ready.');
            redirect($nextUrl !== '' ? safe_local_redirect($nextUrl, 'index.php') : 'index.php');
        } catch (PDOException $e) {
            flash('error', $e->getCode() === '23000' ? 'That email is already registered.' : 'Could not create your account. Please try again.');
        }
    }
}

$pageTitle = 'Create account';
require 'includes/header.php';
?>

<div class="container" style="padding: 45px 0 70px;">
    <div class="form-card" style="margin: auto; max-width: 560px;">
        <span class="eyebrow">Join PRASH</span>
        <h1 style="font: 38px Georgia, serif; margin: 8px 0 25px;">Create your account.</h1>

        <form method="post" data-validate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="field">
                <label>Full name *</label>
                <input name="name" required minlength="2" autocomplete="name">
            </div>

            <div class="field">
                <label>Email address *</label>
                <input name="email" type="email" required autocomplete="email">
            </div>

            <div class="field">
                <label>Phone number</label>
                <input name="phone" pattern="[0-9+()\-\s]{7,20}" autocomplete="tel">
            </div>

            <div class="field">
                <label>Password * (at least 8 characters)</label>
                <input name="password" type="password" required minlength="8" autocomplete="new-password">
            </div>

            <div class="field">
                <label>Confirm password *</label>
                <input name="confirm_password" type="password" required minlength="8" autocomplete="new-password">
            </div>

            <button class="btn" type="submit" style="width: 100%;">Create account</button>
        </form>

        <p class="muted" style="margin-top: 18px;">
            Already have an account? <a class="text-link" href="login.php">Log in</a>
        </p>

        <div class="auth-divider"><span>or sign up with</span></div>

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
