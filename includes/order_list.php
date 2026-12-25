<?php
defined('PAYMENT_METHODS') || exit;
$basePath = $manage ? '../' : '';
$route = $manage ? 'orders.php' : 'order_history.php';
$heading = $manage ? 'Manage orders' : 'My orders';
$pageTitle = "$heading | URPhone";
$search = trim($_GET['search'] ?? '');
$filter = $_GET['status'] ?? '';
$archive = $manage && isset($_GET['archive']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        changeOrder($pdo, (int) ($_POST['id'] ?? 0), $_POST['next'] ?? '', $manage);
        setFlashMessage('success', 'Order updated.');
    } catch (DomainException $e) {
        setFlashMessage('error', $e->getMessage());
    } catch (Throwable $e) {
        error_log($e->getMessage());
        setFlashMessage('error', 'Order update failed. Please try again.');
    }
    redirect($route . '?' . http_build_query($_GET));
}
$where = $manage ? 'o.archived_at IS ' . ($archive ? 'NOT NULL' : 'NULL') : 'o.user_id = ?';
$args = $manage ? [] : [$_SESSION['user_id']];
if ($search !== '') {
    $where .= ' AND (o.id LIKE ? OR o.customer_name LIKE ? OR o.customer_email LIKE ? OR o.phone LIKE ?
        OR o.status LIKE ? OR o.payment_method LIKE ? OR EXISTS
        (SELECT 1 FROM order_items i WHERE i.order_id = o.id AND i.item_name LIKE ?))';
    array_push($args, ...array_fill(0, 7, "%$search%"));
}
if ($filter !== '') {
    $where .= ' AND o.status = ?';
    $args[] = $filter;
}
$query = $pdo->prepare("SELECT o.*, (SELECT GROUP_CONCAT(CONCAT(i.item_name, ' x ', i.quantity)
    ORDER BY i.line_total DESC SEPARATOR ', ') FROM order_items i WHERE i.order_id = o.id) summary
    FROM orders o WHERE $where ORDER BY o.id DESC");
$query->execute($args);
$orders = $query->fetchAll();
if (isAdmin() && ($_SERVER['HTTP_X_URPHONE_SEARCH'] ?? '') === 'results') {
    renderOrderResults($orders, $manage, $basePath);
    exit;
}
include __DIR__ . '/header.php';
?>
<main class="page-shell container">
    <div class="row-head">
        <h1 class="page-title"><?= $heading ?></h1>
        <?php if ($manage): ?><a href="<?= $archive ? 'orders.php' : '?archive=1' ?>"><?= $archive ? 'Current orders' : 'Archived orders' ?></a><?php endif; ?>
    </div>
    <form class="shop-tools" method="get" <?= isAdmin() ? 'data-live-search' : '' ?>>
        <?php if ($archive): ?><input type="hidden" name="archive" value="1"><?php endif; ?>
        <input type="search" aria-label="Search orders" aria-controls="search-results" name="search" placeholder="Order, customer or model" value="<?= e($search) ?>">
        <select name="status" aria-label="Order status">
            <option value="">All statuses</option>
            <?php foreach (['Pending','Paid','Dispatched','Shipped','Completed','Cancelled'] as $status): ?>
                <option <?= $filter === $status ? 'selected' : '' ?>><?= $status ?></option>
            <?php endforeach; ?>
        </select>
        <button class="primary-btn">Search</button><a data-clear-search href="<?= $archive ? '?archive=1' : $route ?>">Clear</a>
    </form>
    <p class="search-status" role="status"></p>
    <?php renderOrderResults($orders, $manage, $basePath); ?>
</main>
<?php include __DIR__ . '/footer.php';

function renderOrderResults(array $orders, bool $manage, string $basePath): void
{
    ?>
    <div id="search-results" data-count="<?= count($orders) ?>">
        <?php if (!$orders): ?><p class="panel-card">No orders found.</p><?php endif; ?>
        <?php foreach ($orders as $order): ?>
            <article class="panel-card order-line">
                <div class="row-head">
                    <strong>#<?= $order['id'] ?> &middot; <?= e(formatDateTimeValue($order['created_at'])) ?></strong>
                    <b><?= e($order['status']) ?> &middot; <?= isPaid($order) ? 'Paid' : 'Unpaid' ?></b>
                </div>
                <h3><?= e($order['summary']) ?></h3>
                <p><?= e($order['customer_name']) ?> &middot; <?= e($order['phone']) ?> &middot; <?= e($order['customer_email']) ?></p>
                <p><?= e($order['address']) ?></p>
                <div class="row-head">
                    <span><?= e($order['payment_method']) ?> &middot; Shipping <?= formatPrice($order['shipping_fee']) ?></span>
                    <strong><?= formatPrice($order['total_amount']) ?></strong>
                </div>
                <form method="post" class="order-actions">
                    <?= csrfField() ?>
                    <input type="hidden" name="id" value="<?= $order['id'] ?>">
                    <a href="<?= $basePath ?>invoice.php?id=<?= $order['id'] ?>">View invoice</a>
                    <a href="<?= $basePath ?>invoice_pdf.php?id=<?= $order['id'] ?>&amp;download=1">PDF</a>
                    <?php if (!$manage && isPaid($order)): ?>
                        <a href="review.php?order_id=<?= $order['id'] ?>">Review products</a>
                    <?php endif; ?>
                    <?php foreach (orderActions($order, $manage) as $value => $label): ?>
                        <button class="action-btn" name="next" data-confirm="<?= e($label) ?>?" value="<?= $value ?>"><?= e($label) ?></button>
                    <?php endforeach; ?>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
    <?php
}
