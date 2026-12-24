<?php
require_once 'includes/app.php';

if (!isLoggedIn()) {
    setFlashMessage('error', 'Please sign in first.');
    redirect('login.php');
}

$flashMessage = getFlashMessage();
$orders = [];
$error = '';
$search = trim($_GET['search'] ?? '');

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $formAction = $_POST['form_action'] ?? '';
    $orderId = (int) ($_POST['order_id'] ?? 0);

    if ($formAction === 'cancel_order' && $orderId > 0) {
        // Check if order can be cancelled (only if status is Pending)
        $checkStatement = $pdo->prepare('SELECT status FROM orders WHERE id = ? AND user_id = ?');
        $checkStatement->execute([$orderId, $_SESSION['user_id']]);
        $order = $checkStatement->fetch();

        if ($order && $order['status'] === 'Pending') {
            // Start transaction to restore stock
            $pdo->beginTransaction();
            
            try {
                // Get order items to restore stock
                $itemsStatement = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ?');
                $itemsStatement->execute([$orderId]);
                $items = $itemsStatement->fetchAll();
                
                // Restore stock for each item
                $stockStatement = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
                foreach ($items as $item) {
                    $stockStatement->execute([$item['quantity'], $item['product_id']]);
                }
                
                // Update order status
                $updateStatement = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ? AND user_id = ?');
                $updateStatement->execute(['Cancelled', $orderId, $_SESSION['user_id']]);
                
                $pdo->commit();
                setFlashMessage('success', 'Order cancelled successfully.');
            } catch (Exception $e) {
                $pdo->rollBack();
                setFlashMessage('error', 'Unable to cancel order.');
            }
        } else {
            setFlashMessage('error', 'Order cannot be cancelled at this stage.');
        }

        redirect('order_history.php');
    }
}

if (!$pdo) {
    $error = 'Database is not connected. Import sql/database.sql first.';
} else {
    if ($search !== '') {
        $searchTerm = '%' . $search . '%';
        $orderIdParam = is_numeric($search) ? (int) $search : 0;
        $statement = $pdo->prepare("
            SELECT o.*, GROUP_CONCAT(p.title SEPARATOR ', ') AS model_names
            FROM orders o
            LEFT JOIN order_items i ON o.id = i.order_id
            LEFT JOIN products p ON i.product_id = p.id
            WHERE o.user_id = ?
              AND (
                    o.id = ?
                    OR o.customer_name LIKE ?
                    OR o.customer_email LIKE ?
                    OR o.phone LIKE ?
                    OR o.status LIKE ?
                    OR p.title LIKE ?
                    OR i.item_name LIKE ?
              )
            GROUP BY o.id
            ORDER BY o.id ASC
        ");
        $statement->execute([
            $_SESSION['user_id'],
            $orderIdParam,
            $searchTerm,
            $searchTerm,
            $searchTerm,
            $searchTerm,
            $searchTerm,
            $searchTerm,
        ]);
    } else {
        $statement = $pdo->prepare("
            SELECT o.*, GROUP_CONCAT(p.title SEPARATOR ', ') AS model_names
            FROM orders o
            LEFT JOIN order_items i ON o.id = i.order_id
            LEFT JOIN products p ON i.product_id = p.id
            WHERE o.user_id = ?
            GROUP BY o.id
            ORDER BY o.id ASC
        ");
        $statement->execute([$_SESSION['user_id']]);
    }
    $orders = $statement->fetchAll();
}

$pageTitle = 'My Orders | URPhone';
$bodyClass = 'catalog-body';
$basePath = '../';
$navLinks = [
    ['href' => '../index.php', 'label' => 'Home'],
    ['href' => '../profile.php', 'label' => 'Profile'],
];

include 'includes/header.php';
?>

<main class="page-shell container">
    <section class="panel-card">
        <p class="eyebrow">Order Page</p>
        <h1 class="page-title">My order history</h1>

        <?php if ($flashMessage): ?>
            <div class="auth-feedback <?php echo e($flashMessage['type']); ?>"><?php echo e($flashMessage['message']); ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="auth-feedback error"><?php echo e($error); ?></div>
        <?php endif; ?>

        <form method="get" class="search-form">
            <div class="search-controls">
                <input type="text" class="search-input" name="search" placeholder="Search by order ID, model, status, or payment" value="<?php echo e($search); ?>">
                <div class="search-actions">
                    <button type="submit" class="action-button search-button">Search</button>
                    <?php if ($search !== ''): ?>
                        <a href="order_history.php" class="text-btn clear-button">Clear</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>

        <?php if (!$orders): ?>
            <div class="empty-card">
                <h2>No orders yet</h2>
                <p>After checkout, your orders will appear here.</p>
            </div>
        <?php else: ?>
            <div class="simple-table-wrap">
                <table class="simple-table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Name</th>
                            <th class="model-column">Model</th>
                            <th>Status</th>
                            <th>Payment</th>
                            <th>Shipping Fee</th>
                            <th>Total</th>
                            <th>Date</th>
                            <th>Receipt</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td>#<?php echo (int) $order['id']; ?></td>
                                <td><?php echo e($order['customer_name']); ?></td>
                                <td class="model-column"><?php echo e($order['model_names'] ?? '—'); ?></td>
                                <td><?php echo e($order['status']); ?></td>
                                <td><?php echo e($order['payment_method']); ?></td>
                                <td><?php echo formatPrice((float)($order['shipping_fee'] ?? 0)); ?></td>
                                <td><?php echo formatPrice($order['total_amount']); ?></td>
                                <td><?php echo e($order['created_at']); ?></td>
                                <td>
                                    <div class="order-actions">
                                        <a class="action-btn primary" href="invoice.php?id=<?php echo (int) $order['id']; ?>">View invoice</a>
                                        <a class="action-btn" href="invoice_pdf.php?id=<?php echo (int) $order['id']; ?>&download=1">Download PDF</a>
                                        <?php if ($order['status'] === 'Pending'): ?>
                                            <form method="post" class="inline-form cancel-order-form">
                                                <input type="hidden" name="form_action" value="cancel_order">
                                                <input type="hidden" name="order_id" value="<?php echo (int) $order['id']; ?>">
                                                <button type="submit" class="action-btn danger">Cancel</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php include 'includes/footer.php'; ?>