<?php
require_once __DIR__ . '/includes/functions.php';

if (user()) {
    redirect('index.php');
}

$demoResetLink = $_SESSION['demo_reset_link'] ?? null;
unset($_SESSION['demo_reset_link']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $email = strtolower(trim($_POST['email'] ?? ''));
    $genericMessage = 'If an account with that email exists, password reset instructions have been sent.';

    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $s = $pdo->prepare('SELECT id, name, email FROM users WHERE email = ? AND is_active = 1 LIMIT 1');
        $s->execute([$email]);
        $u = $s->fetch();

        if ($u) {
            $rawToken = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $rawToken);
            $expiresAt = date('Y-m-d H:i:s', time() + 3600);

            $del = $pdo->prepare('DELETE FROM password_resets WHERE user_id = ?');
            $del->execute([(int)$u['id']]);

            $ins = $pdo->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)');
            $ins->execute([(int)$u['id'], $tokenHash, $expiresAt]);

            $resetUrl = site_base_url() . '/reset-password.php?token=' . urlencode($rawToken);

            $body = "Namaste {$u['name']},\n\n"
                  . "We received a request to reset your PRASH Furniture account password.\n"
                  . "Open the link below within 1 hour to choose a new password:\n\n"
                  . $resetUrl . "\n\n"
                  . "If you did not request a password reset, you can safely ignore this message.";

            send_store_mail($u['email'], 'Reset your PRASH password', $body);

            // Store demo preview link in session for localhost/XAMPP testing where SMTP may not be configured
            $host = $_SERVER['HTTP_HOST'] ?? '';
            if (strpos($host, 'localhost') !== false || strpos($host, '127.0.0.1') !== false) {
                $_SESSION['demo_reset_link'] = $resetUrl;
            }
        }
    }

    flash('success', $genericMessage);
    redirect('forgot-password.php');
}

$pageTitle = 'Forgot password';
require 'includes/header.php';
?>

<div class="container" style="padding: 45px 0 70px;">
    <div class="form-card" style="margin: auto; max-width: 520px;">
        <span class="eyebrow">Account recovery</span>
        <h1 style="font: 38px Georgia, serif; margin: 8px 0 14px;">Forgot your password?</h1>
        <p class="muted" style="margin-bottom: 22px;">Enter the email address associated with your account and we will send you a link to set a new password.</p>

        <?php if ($demoResetLink): ?>
            <div class="demo-mail-box">
                <strong>Localhost Mail Preview (XAMPP Demo):</strong>
                <p style="margin: 6px 0 10px; font-size: 12px;">Since local XAMPP often has no SMTP server, you can test the reset link directly here:</p>
                <a class="btn btn-small" href="<?= e($demoResetLink) ?>">Open Reset Password Link ↗</a>
            </div>
        <?php endif; ?>

        <form method="post" data-validate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="field">
                <label for="reset_email">Email address</label>
                <input id="reset_email" name="email" type="email" required autocomplete="email" placeholder="you@example.com">
            </div>

            <button class="btn" type="submit" style="width: 100%;">Send reset link</button>
        </form>

        <p class="muted" style="margin-top: 18px;">
            Remembered your password? <a class="text-link" href="login.php">Back to log in</a>
        </p>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
