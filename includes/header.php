<?php
require_once __DIR__ . '/icons.php';
$basePath ??= '';
$headerBrands = $pdo->query('SELECT DISTINCT brand FROM products WHERE archived_at IS NULL ORDER BY brand')->fetchAll(PDO::FETCH_COLUMN);
$headerMessage = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'URPhone') ?></title>
    <link rel="stylesheet" href="<?= $basePath ?>assets/css/style.css">
    <link rel="icon" href="<?= $basePath ?>assets/images/favicon.png" type="image/png">
    <script src="<?= $basePath ?>assets/js/main.js" defer></script>
</head>
<body class="<?= e($bodyClass ?? 'catalog-body') ?>">
<header class="market-head">
    <div class="container">
        <div class="top-links">
            <div>
                <?php if (isAdmin()): ?><a href="<?= $basePath ?>admin/index.php"><?= icon('Store',15) ?> Admin centre</a><?php endif; ?>
                <a class="desktop-link" href="#contact"><?= icon('Headphones',15) ?> Customer service</a>
            </div>
            <nav aria-label="Account">
                <a href="<?= $basePath ?>order_history.php"><?= icon('Package',16) ?> My orders</a>
                <a href="<?= $basePath ?>wishlist.php"><?= icon('Heart',16) ?> Wishlist</a>
                <?php if (isLoggedIn()): ?>
                    <a href="<?= $basePath ?>profile.php"><?= icon('UserRound',16) ?><span class="account-name"><?= e($_SESSION['user_name']) ?></span></a>
                    <form action="<?= $basePath ?>logout.php" method="post">
                        <?= csrfField() ?>
                        <button>Logout</button>
                    </form>
                <?php else: ?>
                    <a href="<?= $basePath ?>login.php"><b>Sign in</b></a>
                <?php endif; ?>
            </nav>
        </div>
        <div class="store-row">
            <a class="store-brand" href="<?= $basePath ?>index.php">URPhone</a>
            <form class="store-search" role="search" action="<?= $basePath ?>index.php">
                <input type="search" name="search" placeholder="Search phones, brands and more" aria-label="Search phones" value="<?= e($keyword ?? '') ?>"
                    <?php if (isAdmin()): ?>autocomplete="off" aria-controls="phone-matches"<?php endif; ?>>
                <button aria-label="Search" title="Search"><?= icon('Search',22) ?></button>
                <?php if (isAdmin()): ?>
                    <div class="phone-matches" id="phone-matches" aria-live="polite" hidden></div>
                <?php endif; ?>
            </form>
            <a class="store-cart" href="<?= $basePath ?>cart.php" aria-label="Cart, <?= cartItemCount() ?> items"><?= icon('ShoppingCart',29) ?><span><?= cartItemCount() ?></span></a>
            <nav class="suggestions" aria-label="Quick links">
                <a href="<?= $basePath ?>index.php">Home</a>
                <a href="<?= $basePath ?>index.php?deals=1">Phone deals</a>
                <?php foreach ($headerBrands as $name): ?>
                    <a href="<?= $basePath ?>index.php?brand=<?= urlencode($name) ?>"><?= e($name) ?></a>
                <?php endforeach; ?>
            </nav>
        </div>
    </div>
</header>
<?php if ($basePath && isAdmin()): ?>
    <nav class="admin-strip" aria-label="Admin">
        <div class="container">
        <?php foreach (['index'=>'Overview','products'=>'Products','orders'=>'Orders','users'=>'Accounts','dashboard'=>'Reports'] as $key => $label): ?>
            <a href="<?= $key ?>.php" <?= basename($_SERVER['SCRIPT_NAME']) === "$key.php" ? 'aria-current="page"' : '' ?>><?= $label ?></a>
        <?php endforeach; ?>
        </div>
    </nav>
<?php endif; ?>
<?php if ($headerMessage): ?>
    <div class="container"><p role="status" class="auth-feedback <?= e($headerMessage['type']) ?>" data-toast="<?= e($headerMessage['type']) ?>"><?= e($headerMessage['message']) ?></p></div>
<?php endif; ?>
<div class="toast-stack" role="region" aria-label="Notifications"></div>
<template id="toast-template">
    <div class="toast">
        <span class="toast-icon"><?= icon('CircleCheck', 26) ?><?= icon('CircleAlert', 26) ?></span>
        <div class="toast-copy">
            <strong></strong>
            <p></p>
        </div>
        <button type="button" class="dialog-close" title="Dismiss" aria-label="Dismiss notification"><?= icon('X', 21) ?></button>
    </div>
</template>
