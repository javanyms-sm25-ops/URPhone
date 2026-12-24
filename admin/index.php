<?php
require_once '../includes/app.php';
require_once '../includes/auth.php';

require_admin();

$pageTitle = 'Admin Dashboard | URPhone';
$bodyClass = 'catalog-body';
$basePath = '../';
$navLinks = [
    ['href' => '../index.php', 'label' => 'Home'],
    ['href' => 'products.php', 'label' => 'Products'],
    ['href' => 'orders.php', 'label' => 'Orders'],
    ['href' => 'dashboard.php', 'label' => 'Dashboard'],
];

include '../includes/header.php';
?>

<main class="page-shell container two-column-layout">
    <section class="panel-card">
        <p class="eyebrow">Admin dashboard</p>
        <h1 class="page-title">Welcome, <?php echo e($_SESSION['user_name']); ?></h1>
        <p>This page is protected for admin only.</p>
    </section>

    <section class="panel-card">
        <p class="eyebrow">Manage product and View orders</p>
        <div class="dashboard-links">
            <a href="products.php" class="card-link inline-link">Manage products</a>
            <a href="orders.php" class="card-link inline-link">View orders</a>
            <a href="users.php" class="card-link inline-link">Manage users</a>
            <a href="dashboard.php" class="card-link inline-link">View Charts</a>
        </div>
    </section>
</main>

<?php include '../includes/footer.php'; ?>
