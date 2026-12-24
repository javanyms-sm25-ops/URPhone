<?php
// Shared header file used to display common page structure, styles, and navigation menu.
if (!isset($pageTitle)) {
    $pageTitle = 'URPhone';
}

if (!isset($bodyClass)) {
    $bodyClass = 'catalog-body';
}

if (!isset($basePath)) {
    $basePath = '';
}

if (!isset($navLinks)) {
    $navLinks = [];
}

if (!isset($showHeaderActions)) {
    $showHeaderActions = true;
}

if (!isset($showSearchScript)) {
    $showSearchScript = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($pageTitle ?? 'URPhone'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?php echo e($basePath . 'assets/css/style.css'); ?>">
    <link rel="icon" href="<?php echo e($basePath . 'assets/images/favicon.png'); ?>" type="image/png">
    <?php if ($showSearchScript): ?>
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <script src="<?php echo e($basePath . 'assets/js/main.js'); ?>" defer></script>
    <?php endif; ?>
</head>
<body class="<?php echo e($bodyClass); ?>">
    <header class="main-header">
        <div class="container header-container">
            <a href="<?php echo e($basePath . 'index.php'); ?>" class="logo">URPhone</a>

            <nav class="nav-menu">
                <?php foreach ($navLinks as $link): ?>
                    <a href="<?php echo e($link['href']); ?>"><?php echo e($link['label']); ?></a>
                <?php endforeach; ?>
            </nav>

            <?php if ($showHeaderActions): ?>
                <div class="header-actions">
                    <a class="icon-btn cart-badge" href="<?php echo e($basePath . 'cart.php'); ?>" aria-label="Cart">
                        <i class="fa-solid fa-cart-shopping"></i>
                        <span class="cart-count"><?php echo cartItemCount(); ?></span>
                    </a>

                    <div class="user-menu">
                        <button class="icon-btn user-trigger" type="button" aria-label="Account menu" aria-expanded="false">
                            <i class="fa-regular fa-user"></i>
                        </button>

                        <div class="dropdown-card">
                            <a href="<?php echo e($basePath . 'index.php#catalog'); ?>">
                                <i class="fa-solid fa-mobile-screen-button"></i> Browse phones
                            </a>

                            <a href="<?php echo e($basePath . 'cart.php'); ?>">
                                <i class="fa-solid fa-cart-shopping"></i> Cart
                            </a>

                            <?php if (isLoggedIn()): ?>
                                <a href="<?php echo e($basePath . 'profile.php'); ?>">
                                    <i class="fa-regular fa-circle-user"></i> Profile
                                </a>

                                <a href="<?php echo e($basePath . 'order_history.php'); ?>">
                                    <i class="fa-regular fa-rectangle-list"></i> My orders
                                </a>

                                <?php if (isAdmin()): ?>
                                    <a href="<?php echo e($basePath . 'admin/index.php'); ?>">
                                        <i class="fa-solid fa-screwdriver-wrench"></i> Admin panel
                                    </a>
                                <?php endif; ?>

                                <a href="<?php echo e($basePath . 'logout.php'); ?>">
                                    <i class="fa-solid fa-right-from-bracket"></i> Logout
                                </a>
                            <?php else: ?>
                                <a href="<?php echo e($basePath . 'login.php'); ?>">
                                    <i class="fa-regular fa-user"></i> Sign in
                                </a>

                                <a href="<?php echo e($basePath . 'register.php'); ?>">
                                    <i class="fa-regular fa-address-card"></i> Register
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </header>