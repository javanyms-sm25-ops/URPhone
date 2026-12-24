<?php
require_once '../includes/app.php';
require_once '../includes/auth.php';

require_admin();

$pageTitle = 'User Management | URPhone';
$bodyClass = 'catalog-body';
$basePath = '../';
$navLinks = [
    ['href' => '../index.php', 'label' => 'Home'],
    ['href' => 'index.php', 'label' => 'Dashboard'],
    ['href' => 'products.php', 'label' => 'Products'],
];

$message = '';
$messageType = 'info';
$users = [];
$search = trim($_GET['search'] ?? '');
$newFullName = '';
$newEmail = '';
$newRole = 'user';
$availableRoles = ['user'];

if (isSuperAdmin()) {
    $availableRoles = ['user', 'admin', 'superadmin'];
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
                $newRole = 'user';
            }

            if ($newFullName === '' || $newEmail === '' || empty($_POST['password'])) {
                $message = 'Full name, email, and password are required to create a new user.';
                $messageType = 'error';
            } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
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
        } elseif ($action === 'update_role' && isset($_POST['user_id'])) {
            $userId = (int)$_POST['user_id'];
            $role = $_POST['role'] ?? 'user';

            if (!isSuperAdmin()) {
                $message = 'Only superadmin can change user roles.';
                $messageType = 'error';
            } elseif ($userId === $_SESSION['user_id']) {
                $message = 'You cannot change your own role.';
                $messageType = 'error';
            } elseif (!in_array($role, ['user', 'admin', 'superadmin'], true)) {
                $message = 'Invalid role selected.';
                $messageType = 'error';
            } else {
                try {
                    $stmt = $pdo->prepare('UPDATE users SET role = ? WHERE id = ?');
                    $stmt->execute([$role, $userId]);
                    $message = 'User role updated successfully.';
                    $messageType = 'success';
                } catch (PDOException $e) {
                    $message = 'Failed to update user role.';
                    $messageType = 'error';
                }
            }
        } elseif (isset($_POST['user_id'])) {
            $action = $_POST['action'];
            $userId = (int)$_POST['user_id'];
            $stmt = $pdo->prepare('SELECT role FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$userId]);
            $targetUser = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$targetUser) {
                $message = 'User not found.';
                $messageType = 'error';
            } elseif ($userId === $_SESSION['user_id'] && ($action === 'block' || $action === 'delete')) {
                $message = 'You cannot perform this action on your own account.';
                $messageType = 'error';
            } elseif ($targetUser['role'] !== 'user' && !isSuperAdmin()) {
                $message = 'Only superadmin can manage admin or superadmin accounts.';
                $messageType = 'error';
            } else {
                if ($action === 'block' || $action === 'unblock') {
                    $isActive = ($action === 'unblock') ? 1 : 0;
                    try {
                        $stmt = $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?');
                        $stmt->execute([$isActive, $userId]);
                        $message = 'User ' . ($action === 'block' ? 'blocked' : 'unblocked') . ' successfully.';
                        $messageType = 'success';
                    } catch (PDOException $e) {
                        $message = 'Failed to update user status.';
                        $messageType = 'error';
                    }
                } elseif ($action === 'delete') {
                    try {
                        // Start transaction for safe deletion
                        $pdo->beginTransaction();

                        // Delete user's orders and order items (cascade)
                        $stmt = $pdo->prepare('SELECT id FROM orders WHERE user_id = ?');
                        $stmt->execute([$userId]);
                        $orders = $stmt->fetchAll();

                        foreach ($orders as $order) {
                            $pdo->prepare('DELETE FROM order_items WHERE order_id = ?')->execute([$order['id']]);
                        }
                        $pdo->prepare('DELETE FROM orders WHERE user_id = ?')->execute([$userId]);

                        // Delete user's favorites
                        $pdo->prepare('DELETE FROM user_favorites WHERE user_id = ?')->execute([$userId]);

                        // Delete the user
                        $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
                        $stmt->execute([$userId]);

                        $pdo->commit();
                        $message = 'User account deleted successfully. All associated data has been removed.';
                        $messageType = 'success';
                    } catch (PDOException $e) {
                        $pdo->rollback();
                        $message = 'Failed to delete user account.';
                        $messageType = 'error';
                    }
                }
            }
        }
    }

    // Fetch users with optional search
    try {
        $query = 'SELECT id, full_name, email, role, is_active, created_at FROM users';
        $params = [];

        if ($search !== '') {
            $query .= ' WHERE full_name LIKE ? OR email LIKE ?';
            $params = ["%$search%", "%$search%"];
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

        <section class="panel-card user-create-card">
            <h2 class="section-title">Create new user</h2>
            <form method="post" class="admin-form">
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
        </section>

        <form method="get" class="search-form">
            <div class="search-controls">
                <input type="text" class="search-input" name="search" placeholder="Search by name or email" value="<?php echo e($search); ?>">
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
                                    <?php if (isSuperAdmin() && $user['id'] !== $_SESSION['user_id']): ?>
                                        <form method="post" class="role-update-form">
                                            <input type="hidden" name="user_id" value="<?php echo e($user['id']); ?>">
                                            <select name="role">
                                                <option value="user" <?php echo $user['role'] === 'user' ? 'selected' : ''; ?>>User</option>
                                                <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                                <option value="superadmin" <?php echo $user['role'] === 'superadmin' ? 'selected' : ''; ?>>Superadmin</option>
                                            </select>
                                            <button type="submit" name="action" value="update_role" class="btn btn-sm btn-secondary">Update</button>
                                        </form>
                                    <?php else: ?>
                                        <?php echo e(ucfirst($user['role'])); ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $user['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                        <?php echo $user['is_active'] ? 'Active' : 'Blocked'; ?>
                                    </span>
                                </td>
                                <td><?php echo e(date('M j, Y', strtotime($user['created_at']))); ?></td>
                                <td>
                                    <?php if ($user['id'] !== $_SESSION['user_id']): // Don't allow self-actions ?>
                                        <form method="post" style="display: inline;">
                                            <input type="hidden" name="user_id" value="<?php echo e($user['id']); ?>">
                                            <?php if ($user['is_active']): ?>
                                                <button type="submit" name="action" value="block" class="btn btn-sm btn-danger block-user-btn"
                                                        >Block</button>
                                            <?php else: ?>
                                                <button type="submit" name="action" value="unblock" class="btn btn-sm btn-success unblock-user-btn"
                                                        >Unblock</button>
                                            <?php endif; ?>
                                            <button type="submit" name="action" value="delete" class="btn btn-sm btn-danger delete-user-btn"
                                                    >Delete</button>
                                        </form>
                                    <?php else: ?>
                                        <em>Current user</em>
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