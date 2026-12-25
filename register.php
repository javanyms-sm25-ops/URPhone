<?php
require_once 'includes/app.php';

$error = '';
$success = '';
$fullName = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$pdo) {
        $error = 'Database connection is not available yet. Please check includes/db_connect.php.';
    } elseif ($fullName === '' || $email === '' || $password === '') {
        $error = 'All fields are required.';
    } elseif (strlen($email) > 100 || mb_strlen($fullName) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email and keep both fields within 100 characters.';
    } elseif (!isValidPassword($password)) {
        $error = 'Password must be 8-16 characters, combining at least 2 of: digits, letters, special symbols.';
    } else {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        try {
            $statement = $pdo->prepare(
                'INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, ?)'
            );
            $statement->execute([
                $fullName,
                $email,
                $hashedPassword,
                'user'
            ]);

            $success = 'Registration successful! You can now sign in to your account.';
            $fullName = '';
            $email = '';
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $error = 'This email is already registered.';
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}

$pageTitle = 'Create account | URPhone';
$bodyClass = 'auth-page';
$basePath = '';

include 'includes/header.php';
?>

<main class="auth-shell container">
    <section class="auth-card">
        <h1>Create your account</h1>
        <p class="subtitle">Set up your member profile to save orders and continue shopping.</p>

        <?php if ($error !== ''): ?>
            <div class="auth-feedback error" data-toast="error" data-summary="Could not create account."><?= e($error) ?></div>
        <?php endif; ?>
        <?php if ($success !== ''): ?>
            <div class="auth-feedback success" data-toast="success"><?= e($success) ?></div>
        <?php endif; ?>

        <form method="post" class="form-stack" autocomplete="off">
            <?= csrfField() ?>
            <div class="form-field">
                <label for="full_name">Full name</label>
                <input id="full_name" type="text" name="full_name" autocomplete="name" placeholder="Your full name" value="<?php echo e($fullName); ?>">
            </div>

            <div class="form-field">
                <label for="email">Email address</label>
                <input id="email" type="email" name="email" autocomplete="new-email" placeholder="you@example.com" value="<?php echo e($email); ?>">
            </div>

            <div class="form-field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" autocomplete="new-password" placeholder="Create a password">
                <p class="password-hint">8-16 characters, combining at least 2 of the following: digits, letters, and special symbols.</p>
            </div>

            <button type="submit" class="primary-btn action-button">Create account</button>
        </form>

        <p class="auth-switch">Already have an account? <a href="login.php">Sign in</a></p>
    </section>
</main>

<?php include 'includes/footer.php'; ?>
