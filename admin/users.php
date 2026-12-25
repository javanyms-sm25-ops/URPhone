<?php
require_once '../includes/app.php';
require_once '../includes/auth.php';

require_admin();

$pageTitle = 'User Management | URPhone';
$bodyClass = 'catalog-body';
$basePath = '../';

$message = '';
$messageType = 'info';
$users = [];
$search = trim($_GET['search'] ?? '');
$newFullName = '';
$newEmail = '';
$newRole = 'user';
$availableRoles = ['user'];

if (isSuperAdmin()) {
    $availableRoles = ['user', 'admin'];
}

if (!$pdo) {
    $message = 'Database is not connected. Import sql/database.sql first.';
    $messageType = 'error';
} else {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        $action = $_POST['action'];

        if ($action === 'create') {
            $newFullName = trim($_POST['full_name'] ?? '');
            $newEmail = trim($_POST['email'] ?? '');
            $newRole = $_POST['role'] ?? 'user';

            if (!in_array($newRole, $availableRoles, true)) {
                $message = 'You cannot assign that role.';
                $messageType = 'error';
            } elseif ($newFullName === '' || $newEmail === '' || empty($_POST['password'])) {
                $message = 'Full name, email, and password are required to create a new user.';
                $messageType = 'error';
            } elseif (mb_strlen($newFullName) > 100 || strlen($newEmail) > 100 || !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
                $message = 'Please enter a valid email address.';
                $messageType = 'error';
            } elseif (!isValidPassword($_POST['password'])) {
                $message = 'Password must be 8-16 characters, combining at least 2 of: digits, letters, special symbols.';
                $messageType = 'error';
            } else {
                try {
                    $stmt = $pdo->prepare('INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, ?)');
                    $stmt->execute([
                        $newFullName,
                        $newEmail,
                        password_hash($_POST['password'], PASSWORD_DEFAULT),
                        $newRole,
                    ]);
                    $message = 'New user created successfully.';
                    $messageType = 'success';
                    $newFullName = '';
                    $newEmail = '';
                    $newRole = 'user';
                } catch (PDOException $e) {
                    if ($e->getCode() == 23000) {
                        $message = 'This email is already registered.';
                    } else {
                        $message = 'Failed to create new user.';
                    }
                    $messageType = 'error';
                }
            }
        } elseif (isset($_POST['user_id'])) {
            $id = (int) $_POST['user_id'];
            $role = $_POST['role'] ?? '';
            $changes = [
                'block' => 'is_active = 0',
                'unblock' => 'is_active = 1',
                'archive' => 'archived_at = NOW(), is_active = 0',
                'restore' => 'archived_at = NULL, is_active = 1',
            ];
            $args = [];
            if (isSuperAdmin() && $action === 'update_role' && in_array($role, ['user','admin'], true)) {
                $changes['update_role'] = 'role = ?';
                $args[] = $role;
            }
            $messageType = 'error';
            $message = 'That account change is not allowed.';
            if (isset($changes[$action]) && $id !== (int) $_SESSION['user_id']) {
                $allowed = isSuperAdmin() ? "role IN ('user','admin')" : "role = 'user'";
                $archiveFilter = $action === 'restore' ? 'IS NOT NULL' : 'IS NULL';
                $stmt = $pdo->prepare("UPDATE users SET {$changes[$action]}, session_version = session_version + 1,
                    reset_hash = NULL, remember_token = NULL WHERE id = ? AND $allowed AND archived_at $archiveFilter");
                $stmt->execute([...$args, $id]);
                if ($stmt->rowCount()) {
                    $messageType = 'success';
                    $message = 'Account updated.';
                }
            }
        }
        if ($messageType === 'success') {
            setFlashMessage('success', $message);
            redirect('users.php?' . http_build_query($_GET));
        }
    }

    // Fetch users with optional search
    try {
        $query = 'SELECT id, full_name, email, role, is_active, archived_at, created_at FROM users';
        $params = [];

        if ($search !== '') {
            $query .= ' WHERE full_name LIKE ? OR email LIKE ? OR id LIKE ? OR role LIKE ?';
            $params = array_fill(0, 4, "%$search%");
        }

        $query .= ' ORDER BY id ASC';
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $users = $stmt->fetchAll();
    } catch (PDOException $e) {
        $message = 'Failed to load users.';
    }
}

include '../includes/header.php';
?>

<main class="page-shell container">
    <section class="panel-card">
        <p class="eyebrow">Admin panel</p>
        <h1 class="page-title">User Management</h1>

        <?php if ($message): ?>
            <div class="auth-feedback <?php echo e($messageType); ?>"><?php echo e($message); ?></div>
        <?php endif; ?>

        <details class="user-create-card" <?= $message ? 'open' : '' ?>>
            <summary>Create new user</summary>
            <form method="post" class="admin-form">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="create">
                <div class="form-row">
                    <label for="full_name">Full name</label>
                    <input id="full_name" type="text" name="full_name" value="<?php echo e($newFullName); ?>" required>
                </div>
                <div class="form-row">
                    <label for="email">Email address</label>
                    <input id="email" type="email" name="email" value="<?php echo e($newEmail); ?>" required>
                </div>
                <div class="form-row">
                    <label for="password">Password</label>
                    <input id="password" type="password" name="password" required>
                </div>
                <div class="form-row">
                    <label for="role">Role</label>
                    <select id="role" name="role">
                        <?php foreach ($availableRoles as $roleOption): ?>
                            <option value="<?php echo e($roleOption); ?>" <?php echo $newRole === $roleOption ? 'selected' : ''; ?>><?php echo e(ucfirst($roleOption)); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="primary-btn action-button">Create user</button>
            </form>
        </details>

        <form method="get" class="search-form">
            <div class="search-controls">
                <input type="text" class="search-input" name="search" placeholder="Search by ID, name, email or role" value="<?php echo e($search); ?>">
                <div class="search-actions">
                    <button type="submit" class="action-button search-button">Search</button>
                    <?php if ($search !== ''): ?>
                        <a href="users.php" class="text-btn clear-button">Clear</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>

        <?php if ($users): ?>
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo e($user['id']); ?></td>
                                <td><?php echo e($user['full_name']); ?></td>
                                <td><?php echo e($user['email']); ?></td>
                                <td>
                                    <?php if (isSuperAdmin() && !$user['archived_at'] && $user['role'] !== 'superadmin' && $user['id'] !== $_SESSION['user_id']): ?>
                                        <form method="post" class="role-update-form">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="user_id" value="<?php echo e($user['id']); ?>">
                                            <select name="role">
                                                <option value="user" <?php echo $user['role'] === 'user' ? 'selected' : ''; ?>>User</option>
                                                <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>

                                            </select>
                                            <button type="submit" name="action" value="update_role" class="action-btn">Update</button>
                                        </form>
                                    <?php else: ?>
                                        <?php echo e(ucfirst($user['role'])); ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $user['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                        <?php echo $user['archived_at'] ? 'Archived' : ($user['is_active'] ? 'Active' : 'Blocked'); ?>
                                    </span>
                                </td>
                                <td><?php echo e(date('M j, Y', strtotime($user['created_at']))); ?></td>
                                <td>
                                    <?php if ($user['id'] != $_SESSION['user_id'] && $user['role'] !== 'superadmin' && ($user['role'] === 'user' || isSuperAdmin())): ?>
                                        <form method="post" class="user-actions">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                            <?php if ($user['archived_at']): ?>
                                                <button name="action" value="restore" data-confirm="Restore and activate account?" class="text-btn">Restore</button>
                                            <?php else: ?>
                                                <button name="action" value="<?= $user['is_active'] ? 'block' : 'unblock' ?>" data-confirm="Change account access?" class="text-btn"><?= $user['is_active'] ? 'Block' : 'Unblock' ?></button>
                                                <button name="action" value="archive" data-confirm="Archive account?" class="text-btn">Archive</button>
                                            <?php endif; ?>
                                        </form>
                                    <?php else: ?>
                                        <?= $user['id'] == $_SESSION['user_id'] ? 'Current user' : 'Protected' ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p>No users found.</p>
        <?php endif; ?>
    </section>
</main>
<?php include '../includes/footer.php'; ?>
