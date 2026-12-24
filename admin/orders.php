<?php
require_once '../includes/app.php';
require_once '../includes/auth.php';

require_admin();

$orders = [];
$error = '';
$success = '';
$search = trim($_GET['search'] ?? '');

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $formAction = $_POST['form_action'] ?? '';
    $orderId = (int) ($_POST['order_id'] ?? 0);

    if ($formAction === 'delete_order' && $orderId > 0) {
        $deleteStatement = $pdo->prepare('DELETE FROM orders WHERE id = ?');
        $deleteStatement->execute([$orderId]);
        $success = 'Order deleted successfully.';
    }
}

if (!$pdo) {
    $error = 'Database is not connected. Import sql/database.sql first.';
} else {
    if ($search !== '') {
        $searchTerm = '%' . $search . '%';
        $orderIdParam = is_numeric($search) ? (int) $search : 0;
        $statement = $pdo->prepare(
            "SELECT o.*, GROUP_CONCAT(i.item_name SEPARATOR ', ') AS model_names
             FROM orders o
             LEFT JOIN order_items i ON o.id = i.order_id
             WHERE o.id = ?
                OR o.customer_name LIKE ?
                OR o.customer_email LIKE ?
                OR o.phone LIKE ?
                OR o.status LIKE ?
                OR i.item_name LIKE ?
             GROUP BY o.id
             ORDER BY o.id ASC"
        );
        $statement->execute([
            $orderIdParam,
            $searchTerm,
            $searchTerm,
            $searchTerm,
            $searchTerm,
            $searchTerm,
        ]);
    } else {
        $statement = $pdo->query(
            "SELECT o.*, GROUP_CONCAT(i.item_name SEPARATOR ', ') AS model_names
             FROM orders o
             LEFT JOIN order_items i ON o.id = i.order_id
             GROUP BY o.id
             ORDER BY o.id ASC"
        );
    }
    $orders = $statement->fetchAll();
}

$pageTitle = 'Admin Orders | URPhone';
$bodyClass = 'catalog-body';
$basePath = '../';
$navLinks = [
    ['href' => 'index.php', 'label' => 'Dashboard'],
    ['href' => 'products.php', 'label' => 'Products'],
];

include '../includes/header.php';
?>

<main class="page-shell container admin-orders-page">
    <section class="panel-card">
        <p class="eyebrow">Admin orders</p>
        <h1 class="page-title">All orders</h1>

        <?php if ($error !== ''): ?>
            <div class="auth-feedback error"><?php echo e($error); ?></div>
        <?php endif; ?>
        <?php if ($success !== ''): ?>
            <div class="auth-feedback success"><?php echo e($success); ?></div>
        <?php endif; ?>

        <form method="get" class="search-form">
            <div class="search-controls">
                <input type="text" class="search-input" name="search" placeholder="Search by order ID, customer, email, phone, status, or model" value="<?php echo e($search); ?>">
                <div class="search-actions">
                    <button type="submit" class="action-button search-button">Search</button>
                    <?php if ($search !== ''): ?>
                        <a href="orders.php" class="text-btn clear-button">Clear</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>

        <div class="simple-table-wrap">
            <table class="simple-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Status</th>
                        <th class="model-column">Model</th>
                        <th>Total</th>
                        <th>Date</th>
                        <th>View invoice</th>
                        <th>Download pdf</th>
                        <th class="action-column">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td>#<?php echo (int) $order['id']; ?></td>
                            <td><?php echo e($order['customer_name']); ?></td>
                            <td><?php echo e($order['customer_email']); ?></td>
                            <td><?php echo e($order['phone']); ?></td>
                            <td><?php echo e($order['status']); ?></td>
                            <td class="model-column"><?php echo e($order['model_names'] ?? '—'); ?></td>
                            <td><?php echo formatPrice($order['total_amount']); ?></td>
                            <td><?php echo e($order['created_at']); ?></td>
                            <td><a class="action-btn primary" href="../invoice.php?id=<?php echo (int) $order['id']; ?>">View invoice</a></td>
                            <td><a class="action-btn" href="../invoice_pdf.php?id=<?php echo (int) $order['id']; ?>&download=1">PDF</a></td>
                            <td class="action-column">
                                <form method="post" class="inline-form delete-order-form">
                                    <input type="hidden" name="form_action" value="delete_order">
                                    <input type="hidden" name="order_id" value="<?php echo (int) $order['id']; ?>">
                                    <button type="submit" class="action-btn danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<?php include '../includes/footer.php'; ?>
