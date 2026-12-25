<?php
require_once '../includes/app.php';
require_once '../includes/auth.php';
require_admin();
$pageTitle = 'Admin centre | URPhone';
$basePath = '../';
$stats = [
    ['Products', 'products.php', 'Smartphone', 'SELECT COUNT(*) FROM products WHERE archived_at IS NULL'],
    ['Low stock', 'products.php?low=1', 'CircleAlert', 'SELECT COUNT(*) FROM products WHERE archived_at IS NULL AND stock < 5'],
    ['Pending orders', 'orders.php?status=Pending', 'Package', "SELECT COUNT(*) FROM orders WHERE status = 'Pending'"],
    ['All orders', 'orders.php', 'Boxes', 'SELECT COUNT(*) FROM orders'],
    ['Accounts', 'users.php', 'UserRound', 'SELECT COUNT(*) FROM users WHERE archived_at IS NULL'],
    ['Paid sales', 'dashboard.php', 'ChartColumn', 'SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status IN (' . PAID_STATUSES_SQL . ')'],
];
include '../includes/header.php';
?>
<main class="container page-shell">
    <h1 class="page-title">Welcome, <?= e($_SESSION['user_name']) ?></h1>
    <div class="stats">
        <?php foreach ($stats as [$label,$link,$symbol,$sql]): ?>
            <?php $value = $pdo->query($sql)->fetchColumn(); ?>
            <a class="panel-card" href="<?= $link ?>"><?= icon($symbol) ?> <?= $label ?><strong><?= $label === 'Paid sales' ? formatPrice($value) : $value ?></strong></a>
        <?php endforeach; ?>
    </div>
</main>
<?php include '../includes/footer.php'; ?>
