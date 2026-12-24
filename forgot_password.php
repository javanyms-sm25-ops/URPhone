<?php
require_once 'includes/app.php';

$error = '';
$success = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $newPassword = $_POST['new_password'] ?? '';

    if (!$pdo) {
        $error = 'Database is not connected. Import sql/database.sql first.';
    } elseif ($email === '' || $newPassword === '') {
        $error = 'Please enter both email and new password.';
    } elseif (!isValidPassword($newPassword)) {
        $error = 'New password must be 8-16 characters, combining at least 2 of: digits, letters, special symbols.';
    } else {
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $statement = $pdo->prepare('UPDATE users SET password_hash = ? WHERE email = ?');
        $statement->execute([$hash, $email]);

        if ($statement->rowCount() > 0) {
            $success = 'Password reset successful. You can sign in now.';
            $email = '';
        } else {
            $error = 'Email address not found.';
        }
    }
}

$pageTitle = 'Forgot password | URPhone';
$bodyClass = 'auth-page';
$basePath = '';
$navLinks = [
    ['href' => 'index.php', 'label' => 'Home'],
    ['href' => 'login.php', 'label' => 'Sign in'],
];

include 'includes/header.php';
?>

<main class="auth-shell container">
    <section class="auth-card">
        <h1>Reset password</h1>
        <p class="subtitle">Enter your email and set a new password.</p>

        <?php if ($error !== ''): ?>
            <div class="auth-feedback error"><?php echo e($error); ?></div>
        <?php endif; ?>
        <?php if ($success !== ''): ?>
            <div class="auth-feedback success"><?php echo e($success); ?></div>
        <?php endif; ?>

        <form method="post" class="form-stack">
            <div class="form-field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="you@example.com" value="<?php echo e($email); ?>">
            </div>

            <div class="form-field">
                <label for="new_password">New password</label>
                <input type="password" id="new_password" name="new_password" placeholder="Create a new password" autocomplete="new-password">
            </div>

            <button type="submit" class="primary-btn action-button">Reset password</button>
        </form>

        <p class="auth-switch"><a href="login.php" class="inline-btn action-button">Back to sign in</a></p>
    </section>
</main>

<?php include 'includes/footer.php'; ?>
