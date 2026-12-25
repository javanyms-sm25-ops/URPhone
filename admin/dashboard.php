<?php
require_once '../includes/app.php';
require_once '../includes/auth.php';
require_admin();
$pageTitle = 'Reports | URPhone';
$basePath = '../';
$paid = PAID_STATUSES_SQL;
$reports = [
    ['Orders by status', 'pie', false, 'SELECT status,COUNT(*) FROM orders GROUP BY status'],
    ['Top selling products', 'bar', false, "SELECT p.title,SUM(i.quantity) units FROM order_items i
        JOIN products p ON p.id=i.product_id JOIN orders o ON o.id=i.order_id
        WHERE o.status IN ($paid) GROUP BY p.id,p.title ORDER BY units DESC LIMIT 8"],
    ['Sales over the last 30 days', 'line', true, "SELECT DATE(created_at),SUM(total_amount) FROM orders
        WHERE status IN ($paid) AND created_at >= CURRENT_DATE - INTERVAL 29 DAY GROUP BY DATE(created_at) ORDER BY 1"],
    ['Product stock overview', 'bar', false, 'SELECT title,stock FROM products WHERE archived_at IS NULL ORDER BY stock DESC LIMIT 8'],
    ['Monthly revenue', 'bar', true, "SELECT DATE_FORMAT(created_at,'%Y-%m'),SUM(total_amount) FROM orders
        WHERE status IN ($paid) AND created_at >= DATE_FORMAT(CURRENT_DATE - INTERVAL 11 MONTH,'%Y-%m-01')
        GROUP BY DATE_FORMAT(created_at,'%Y-%m') ORDER BY 1"],
];
include '../includes/header.php';
?>
<main class="page-shell container">
    <h1 class="page-title">Reports</h1>
    <p>Sales include shipping on paid orders, grouped by order date.</p>
    <div class="report-grid">
        <?php foreach ($reports as [$name,$type,$money,$sql]): ?>
        <?php $data = $pdo->query($sql)->fetchAll(PDO::FETCH_NUM); ?>
        <section class="panel-card">
            <h2><?= e($name) ?></h2>
            <?php if (!$data): ?><p>No data yet.</p><?php else: ?>
            <div hidden><canvas aria-label="<?= e($name) ?>" data-chart="<?= $type ?>"></canvas></div>
            <details open>
                <summary>Data</summary>
                <?php foreach ($data as [$label,$value]): ?>
                    <div class="report-bar" data-label="<?= e($label) ?>" data-value="<?= e($value) ?>">
                        <span><?= e($label) ?></span>
                        <progress value="<?= e($value) ?>" max="<?= max(1,max(array_column($data,1))) ?>"></progress>
                        <strong><?= $money ? formatPrice($value) : e($value) ?></strong>
                    </div>
                <?php endforeach; ?>
            </details>
            <?php endif; ?>
        </section>
        <?php endforeach; ?>
    </div>
</main>
<script async src="https://cdn.jsdelivr.net/npm/chart.js@4.4.9/dist/chart.umd.min.js" id="chart-lib"></script>
<?php include '../includes/footer.php'; ?>
