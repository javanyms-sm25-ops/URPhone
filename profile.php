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

        if ($fullName === '' || mb_strlen($fullName) > 100 || strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Enter a name and valid email, up to 100 characters each.';
        } elseif ($email !== $user['email'] && !password_verify($_POST['email_password'] ?? '', $user['password_hash'])) {
            $error = 'Enter your current password to change your email.';
        } else {
            $uploadedFile = uploadImage('profile_photo', __DIR__ . '/assets/uploads/profiles', 'profile');

            if ($uploadedFile !== '') {
                $profilePhoto = 'assets/uploads/profiles/' . $uploadedFile;
            }

            if (($_FILES['profile_photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE && !$uploadedFile) {
                $error = 'Choose a JPEG, PNG or WebP file up to 5 MB.';
            } else {
                try {
                    $emailChanged = $email !== $user['email'];
                    $revoke = $emailChanged ? 'session_version = session_version + 1, remember_token = NULL, reset_hash = NULL,' : '';
                    $updateStatement = $pdo->prepare("UPDATE users SET $revoke full_name = ?, email = ?, profile_photo = ?
                        WHERE id = ? AND session_version = ?");
                    $updateStatement->execute([$fullName, $email, $profilePhoto, $_SESSION['user_id'], $_SESSION['version']]);
                    if ($emailChanged && $updateStatement->rowCount()) {
                        deleteRememberMeCookie();
                        loginUserById($pdo, $_SESSION['user_id']);
                    }
                    $_SESSION['user_name'] = $fullName;
                    $success = 'Profile updated successfully.';
                } catch (PDOException $e) {
                    $error = $e->getCode() == 23000 ? 'That email is already used by another account.' : 'Profile update failed. Please try again.';
                }
            }
        }
    }

    if ($formAction === 'password') {
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (!password_verify($_POST['current_password'] ?? '', $user['password_hash'])) {
            $error = 'Your current password is incorrect.';
        } elseif ($newPassword === '' || $confirmPassword === '') {
            $error = 'Please fill in both password fields.';
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'Passwords do not match.';
        } elseif (!isValidPassword($newPassword)) {
            $error = 'Password must be 8-16 characters, combining at least 2 of: digits, letters, special symbols.';
        } else {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $passwordStatement = $pdo->prepare('UPDATE users SET password_hash = ?, session_version = session_version + 1, remember_token = NULL, reset_hash = NULL WHERE id = ? AND session_version = ?');
            $passwordStatement->execute([$hash, $_SESSION['user_id'], $_SESSION['version']]);
            if ($passwordStatement->rowCount()) {
                deleteRememberMeCookie();
                loginUserById($pdo, $_SESSION['user_id']);
                $success = 'Password updated successfully.';
            } else {
                $error = 'Account changed. Sign in again.';
            }
        }
    }

    $statement = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $statement->execute([$_SESSION['user_id']]);
    $user = $statement->fetch();
}

$pageTitle = 'Profile | URPhone';
$bodyClass = 'catalog-body';
$basePath = '';

include 'includes/header.php';
?>

<main class="page-shell container two-column-layout">
    <section class="panel-card">
        <p class="eyebrow">Member profile</p>
        <h1 class="page-title">My profile</h1>

        <?php if ($error !== ''): ?>
            <div class="auth-feedback error" data-toast="error" data-summary="<?= ($formAction ?? '') === 'password' ? 'Could not update password.' : 'Could not update profile.' ?>"><?= e($error) ?></div>
        <?php endif; ?>
        <?php if ($success !== ''): ?>
            <div class="auth-feedback success" data-toast="success"><?= e($success) ?></div>
        <?php endif; ?>

        <?php if ($user): ?>
            <div class="profile-top">
                <?php if (!empty($user['profile_photo'])): ?>
                    <img class="profile-photo" src="<?php echo e($user['profile_photo']); ?>" alt="Profile photo">
                <?php else: ?>
                    <div class="profile-placeholder"><?php echo e(mb_strtoupper(mb_substr($user['full_name'], 0, 1))); ?></div>
                <?php endif; ?>
                <div>
                    <h2><?php echo e($user['full_name']); ?></h2>
                    <p><?php echo e($user['email']); ?></p>
                </div>
            </div>

            <form method="post" enctype="multipart/form-data" class="form-stack">
                <?= csrfField() ?>
                <input type="hidden" name="form_action" value="profile">

                <div class="form-field">
                    <label for="full_name">Full name</label>
                    <input type="text" id="full_name" name="full_name" value="<?php echo e($user['full_name']); ?>">
                </div>

                <div class="form-field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?php echo e($user['email']); ?>">
                </div>
                <div class="form-field" data-email-password>
                    <label for="email_password">Confirm email change with your current password</label>
                    <input id="email_password" type="password" name="email_password" autocomplete="current-password">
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
            <?= csrfField() ?>
            <input type="hidden" name="form_action" value="password">
            <div class="form-field">
                <label for="current_password">Current password *</label>
                <input id="current_password" type="password" name="current_password" autocomplete="current-password" required>
            </div>

            <div class="form-field">
                <label for="new_password">New password *</label>
                <input type="password" required autocomplete="new-password" placeholder="Please enter a new password" id="new_password" name="new_password">
                <p class="password-hint">8-16 characters, combining at least 2 of the following: digits, letters, and special symbols.</p>
            </div>

            <div class="form-field">
                <label for="confirm_password">Confirm password *</label>
                <input type="password" required autocomplete="new-password" id="confirm_password" name="confirm_password">
            </div>

            <button type="submit" class="primary-btn action-button">Update password</button>
        </form>
    </section>
</main>

<?php include 'includes/footer.php'; ?>
