<?php
require_once 'includes/app.php';

$error = '';
$flashMessage = getFlashMessage();
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$pdo) {
        $error = 'Database connection is not available yet. Please check includes/db_connect.php.';
    } elseif ($email === '' || $password === '') {
        $error = 'Please enter both email and password.';
    } else {
        $statement = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $statement->execute([$email]);
        $user = $statement->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            if ((int) $user['is_active'] === 0) {
                $error = 'Your account has been blocked. Please contact support for assistance.';
            } else {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'];

                if (!empty($_POST['remember'])) {
                    setRememberMeToken($pdo, $user['id']);
                } else {
                    clearRememberMeToken($pdo, $user['id']);
                }

                redirect('index.php');
            }
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

$pageTitle = 'Sign in | URPhone';
$bodyClass = 'auth-page';
$basePath = '';
$navLinks = [
    ['href' => 'index.php', 'label' => 'Home'],
    ['href' => 'index.php#catalog', 'label' => 'Products'],
    ['href' => 'register.php', 'label' => 'Create account'],
];

include 'includes/header.php';
?>

<main class="auth-shell container">
    <section class="auth-card">
        <h1>URPhone Account</h1>
        <p class="subtitle">Sign in to manage your profile, cart, and orders.</p>

        <?php if ($flashMessage): ?>
            <div class="auth-feedback <?php echo e($flashMessage['type']); ?>"><?php echo e($flashMessage['message']); ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="auth-feedback error"><?php echo e($error); ?></div>
        <?php endif; ?>

        <form method="post" class="form-stack" autocomplete="off">
            <div class="form-field">
                <label for="email">Email address</label>
                <input id="email" type="email" name="email" placeholder="you@example.com" value="<?php echo e($email); ?>" autocomplete="username">
            </div>

        <div class="form-field">
            <label for="passwordField">Password</label>

            <div class="password-wrap">
                <input type="password" id="passwordField" name="password" required autocomplete="new-password">
            </div>
        </div>

            <div class="form-field remember-me-field">
                <label>
                    <input type="checkbox" name="remember" id="remember" <?php echo isset($_POST['remember']) ? 'checked' : ''; ?>>
                    Remember me
                </label>
            </div>

            <div class="auth-links">
                <a href="forgot_password.php">Forgot password?</a>
                <a href="register.php">Need an account?</a>
            </div>

            <button type="submit" class="primary-btn action-button">Sign in</button>
        </form>
    </section>
</main>

<?php include 'includes/footer.php'; ?>
