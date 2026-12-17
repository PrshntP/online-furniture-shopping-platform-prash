<?php
require_once __DIR__ . '/includes/functions.php';

if (user()) {
    redirect('index.php');
}

$rawToken = trim($_GET['token'] ?? ($_POST['token'] ?? ''));
$resetRecord = null;

if ($rawToken !== '' && ctype_xdigit($rawToken) && strlen($rawToken) === 64) {
    $tokenHash = hash('sha256', $rawToken);
    $s = $pdo->prepare(
        'SELECT pr.id, pr.user_id, pr.expires_at, u.email
         FROM password_resets pr
         INNER JOIN users u ON u.id = pr.user_id
         WHERE pr.token_hash = ? AND pr.expires_at > NOW() AND u.is_active = 1
         LIMIT 1'
    );
    $s->execute([$tokenHash]);
    $resetRecord = $s->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!$resetRecord) {
        flash('error', 'This reset link is invalid or has expired.');
        redirect('forgot-password.php');
    }

    if (strlen($password) < 8 || $password !== $confirm) {
        flash('error', 'Passwords must match and be at least 8 characters.');
    } else {
        try {
            $pdo->beginTransaction();

            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $upd->execute([$newHash, (int)$resetRecord['user_id']]);

            $del = $pdo->prepare('DELETE FROM password_resets WHERE user_id = ?');
            $del->execute([(int)$resetRecord['user_id']]);

            $pdo->commit();

            flash('success', 'Your password has been updated. Please log in.');
            redirect('login.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            flash('error', 'Could not reset your password. Please try again.');
        }
    }
}

$pageTitle = 'Reset password';
require 'includes/header.php';
?>

<div class="container" style="padding: 45px 0 70px;">
    <div class="form-card" style="margin: auto; max-width: 520px;">
        <span class="eyebrow">Account recovery</span>
        <h1 style="font: 38px Georgia, serif; margin: 8px 0 22px;">Choose a new password.</h1>

        <?php if (!$resetRecord): ?>
            <p class="muted">This password reset link is invalid or has expired.</p>
            <p style="margin-top: 18px;">
                <a class="btn btn-small" href="forgot-password.php">Request a new reset link</a>
            </p>
        <?php else: ?>
            <p class="muted" style="margin-bottom: 20px;">Resetting password for <strong><?= e($resetRecord['email']) ?></strong></p>
            <form method="post" data-validate>
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="token" value="<?= e($rawToken) ?>">

                <div class="field">
                    <label for="new_password">New password (at least 8 characters)</label>
                    <input id="new_password" name="password" type="password" required minlength="8" autocomplete="new-password">
                </div>

                <div class="field">
                    <label for="confirm_password">Confirm new password</label>
                    <input id="confirm_password" name="confirm_password" type="password" required minlength="8" autocomplete="new-password">
                </div>

                <button class="btn" type="submit" style="width: 100%;">Update password</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
