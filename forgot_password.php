<?php
require_once 'includes/app.php';
header('Referrer-Policy: no-referrer');
$token = trim($_GET['token'] ?? '');
$error = $success = '';
$email = trim($_POST['email'] ?? '');
$origin = rtrim((string) getenv('URPHONE_URL'), '/');
$sender = getenv('URPHONE_MAIL_FROM');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($token !== '') {
        $password = $_POST['new_password'] ?? '';
        if (!isValidPassword($password)) {
            $error = 'Use 8-16 characters with at least two of letters, numbers and symbols.';
        } else {
            $reset = $pdo->prepare('UPDATE users SET password_hash = ?, reset_hash = NULL, reset_until = NULL,
                remember_token = NULL, session_version = session_version + 1
                WHERE reset_hash = ? AND reset_until > NOW() AND is_active = 1 AND archived_at IS NULL');
            $reset->execute([password_hash($password, PASSWORD_DEFAULT), hash('sha256', $token)]);
            if ($reset->rowCount()) {
                setFlashMessage('success', 'Password updated. Sign in with your new password.');
                redirect('login.php');
            }
            $error = 'This link is invalid or expired. Request a new link.';
        }
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (!filter_var($sender, FILTER_VALIDATE_EMAIL) || !filter_var($origin, FILTER_VALIDATE_URL)
        || !str_starts_with($origin, 'https://') || !function_exists('mail')) {
        $error = 'Password reset email is unavailable. Contact support@urphone.com.';
    } else {
        $key = bin2hex(random_bytes(32));
        $request = $pdo->prepare('UPDATE users SET reset_hash = ?, reset_until = DATE_ADD(NOW(), INTERVAL 30 MINUTE)
            WHERE email = ? AND is_active = 1 AND archived_at IS NULL
            AND (reset_until IS NULL OR reset_until < DATE_ADD(NOW(), INTERVAL 29 MINUTE))');
        $request->execute([hash('sha256', $key), $email]);
        if ($request->rowCount() && !@mail($email, 'URPhone password reset',
            "This link expires in 30 minutes:\n$origin/forgot_password.php?token=$key", "From: $sender")) {
            error_log('URPhone password reset mail transport failed.');
        }
        $success = 'If the account is active, check your email for a reset link.';
    }
}
$pageTitle = 'Forgot password | URPhone';
$bodyClass = 'auth-page';
$basePath = '';

include 'includes/header.php';
?>

<main class="auth-shell container">
    <section class="auth-card">
        <h1>Reset password</h1>
        <p class="subtitle"><?= $token ? 'Choose a new password.' : 'Request a one-time link by email.' ?></p>

        <?php if ($error !== ''): ?>
            <div class="auth-feedback error" data-toast="error" data-summary="<?= $token ? 'Could not reset password.' : 'Could not request a reset link.' ?>"><?= e($error) ?></div>
        <?php endif; ?>
        <?php if ($success !== ''): ?>
            <div class="auth-feedback success" data-toast="success"><?= e($success) ?></div>
        <?php endif; ?>

        <form method="post" class="form-stack">
            <?= csrfField() ?>
            <div class="form-field">
                <?php if (!$token): ?>
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="you@example.com" value="<?php echo e($email); ?>">
                <?php else: ?>
                <label for="new_password">New password</label>
                <input type="password" id="new_password" name="new_password" placeholder="Create a new password" autocomplete="new-password" required>
                <?php endif; ?>
            </div>

            <button type="submit" class="primary-btn action-button"><?= $token ? 'Reset password' : 'Send reset link' ?></button>
        </form>

        <p class="auth-switch"><a href="login.php" class="inline-btn action-button">Back to sign in</a></p>
    </section>
</main>

<?php include 'includes/footer.php'; ?>
