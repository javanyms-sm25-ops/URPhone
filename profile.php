<?php
require_once 'includes/app.php';

if (!isLoggedIn()) {
    setFlashMessage('error', 'Please sign in first.');
    redirect('login.php');
}

$error = '';
$success = '';
$user = null;

if (!$pdo) {
    $error = 'Database is not connected. Import sql/database.sql first.';
}

if ($pdo) {
    $statement = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $statement->execute([$_SESSION['user_id']]);
    $user = $statement->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo && $user) {
    $formAction = $_POST['form_action'] ?? '';

    if ($formAction === 'profile') {
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $profilePhoto = $user['profile_photo'];

        if ($fullName === '' || $email === '') {
            $error = 'Name and email are required.';
        } else {
            $uploadedFile = uploadImage('profile_photo', __DIR__ . '/assets/uploads/profiles', 'profile');

            if ($uploadedFile !== '') {
                $profilePhoto = 'assets/uploads/profiles/' . $uploadedFile;
            }

            try {
                $updateStatement = $pdo->prepare('UPDATE users SET full_name = ?, email = ?, profile_photo = ? WHERE id = ?');
                $updateStatement->execute([$fullName, $email, $profilePhoto, $_SESSION['user_id']]);
                $_SESSION['user_name'] = $fullName;
                $success = 'Profile updated successfully.';
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                    $error = 'That email is already used by another account.';
                } else {
                    $error = 'Profile update failed. Please try again.';
                }
            }
        }
    }

    if ($formAction === 'password') {
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($newPassword === '' || $confirmPassword === '') {
            $error = 'Please fill in both password fields.';
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'Passwords do not match.';
        } elseif (!isValidPassword($newPassword)) {
            $error = 'Password must be 8-16 characters, combining at least 2 of: digits, letters, special symbols.';
        } else {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $passwordStatement = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $passwordStatement->execute([$hash, $_SESSION['user_id']]);
            $success = 'Password updated successfully.';
        }
    }

    $statement = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $statement->execute([$_SESSION['user_id']]);
    $user = $statement->fetch();
}

$pageTitle = 'Profile | URPhone';
$bodyClass = 'catalog-body';
$basePath = '';
$navLinks = [
    ['href' => 'index.php', 'label' => 'Home'],
    ['href' => 'order_history.php', 'label' => 'My Orders'],
];

include 'includes/header.php';
?>

<main class="page-shell container two-column-layout">
    <section class="panel-card">
        <p class="eyebrow">Member profile</p>
        <h1 class="page-title">My profile</h1>

        <?php if ($error !== ''): ?>
            <div class="auth-feedback error"><?php echo e($error); ?></div>
        <?php endif; ?>
        <?php if ($success !== ''): ?>
            <div class="auth-feedback success"><?php echo e($success); ?></div>
        <?php endif; ?>

        <?php if ($user): ?>
            <div class="profile-top">
                <?php if (!empty($user['profile_photo'])): ?>
                    <img class="profile-photo" src="<?php echo e($user['profile_photo']); ?>" alt="Profile photo">
                <?php else: ?>
                    <div class="profile-placeholder"><?php echo strtoupper(substr($user['full_name'], 0, 1)); ?></div>
                <?php endif; ?>
                <div>
                    <h2><?php echo e($user['full_name']); ?></h2>
                    <p><?php echo e($user['email']); ?></p>
                </div>
            </div>

            <form method="post" enctype="multipart/form-data" class="form-stack">
                <input type="hidden" name="form_action" value="profile">

                <div class="form-field">
                    <label for="full_name">Full name</label>
                    <input type="text" id="full_name" name="full_name" value="<?php echo e($user['full_name']); ?>">
                </div>

                <div class="form-field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?php echo e($user['email']); ?>">
                </div>

                <div class="form-field">
                    <label for="profile_photo">Profile photo</label>
                    <input type="file" id="profile_photo" name="profile_photo" accept="image/*">
                </div>

                <button type="submit" class="primary-btn action-button">Update profile</button>
            </form>
        <?php endif; ?>
    </section>

    <section class="panel-card">
        <p class="eyebrow">Security</p>
        <h2 class="page-title small-title">Change password</h2>

        <form method="post" class="form-stack">
            <input type="hidden" name="form_action" value="password">

            <div class="form-field">
                <label for="new_password">New password</label>
                <input type="password" id="new_password" name="new_password">
                <p class="password-hint">8-16 characters, combining at least 2 of the following: digits, letters, and special symbols.</p>
            </div>

            <div class="form-field">
                <label for="confirm_password">Confirm password</label>
                <input type="password" id="confirm_password" name="confirm_password">
            </div>

            <button type="submit" class="primary-btn action-button">Update password</button>
        </form>
    </section>
</main>

<?php include 'includes/footer.php'; ?>
