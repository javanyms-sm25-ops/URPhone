<?php
require_once 'includes/app.php';

$keyword = trim($_GET['search'] ?? '');
$selectedBrand = trim($_GET['brand'] ?? 'all');
$minPrice = trim($_GET['min_price'] ?? '');
$maxPrice = trim($_GET['max_price'] ?? '');

$products = [];
$brands = ['all' => 'All brands'];
$allProducts = [];
$dbUnavailable = $pdo === null;

if (!$dbUnavailable) {
    $products = getCatalogProducts($pdo);

    if ($keyword !== '') {
        $filteredProducts = [];

        foreach ($products as $product) {
            $haystack = strtolower($product['brand'] . ' ' . $product['title'] . ' ' . $product['description']);

            if (strpos($haystack, strtolower($keyword)) !== false) {
                $filteredProducts[] = $product;
            }
        }

        $products = $filteredProducts;
    }

    $allProducts = getCatalogProducts($pdo);
}

foreach ($allProducts as $product) {
    $brandName = trim($product['brand']);

    if ($brandName !== '' && !isset($brands[$brandName])) {
        $brands[$brandName] = $brandName;
    }
}

if ($selectedBrand !== 'all') {
    $filteredProducts = [];

    foreach ($products as $product) {
        if ($product['brand'] === $selectedBrand) {
            $filteredProducts[] = $product;
        }
    }

    $products = $filteredProducts;
}

if ($minPrice !== '' || $maxPrice !== '') {
    $filteredProducts = [];
    $min = $minPrice !== '' ? (float) $minPrice : 0;
    $max = $maxPrice !== '' ? (float) $maxPrice : PHP_FLOAT_MAX;

    foreach ($products as $product) {
        $price = getNowPrice($product);
        if ($price >= $min && $price <= $max) {
            $filteredProducts[] = $product;
        }
    }

    $products = $filteredProducts;
}

$productCount = count($allProducts);

$startingPrice = 0;
foreach ($allProducts as $product) {
    $price = getNowPrice($product);

    if ($startingPrice === 0 || $price < $startingPrice) {
        $startingPrice = $price;
    }
}

$flashMessage = getFlashMessage();
if ($dbUnavailable && !$flashMessage) {
    $flashMessage = [
        'type' => 'error',
        'message' => 'Database connection unavailable. Enable MySQL/phpMyAdmin and reload the page to see products.',
    ];
}
$pageTitle = 'URPhone | Multi-brand phone store';
$bodyClass = 'catalog-body';
$basePath = '';
$navLinks = [
    ['href' => 'index.php', 'label' => 'Home'],
    ['href' => 'index.php#catalog', 'label' => 'Products'],
];

if (isLoggedIn()) {
    $navLinks[] = ['href' => 'wishlist.php', 'label' => 'Wishlist'];
} else {
    $navLinks[] = ['href' => 'login.php', 'label' => 'Sign in'];
    $navLinks[] = ['href' => 'register.php', 'label' => 'Register'];
}

include 'includes/header.php';
?>

<section class="hero-banner">
    <div class="container">
        <img src="assets/images/showcase/banner-neo.jpg" alt="Hello Neo Banner">
    </div>
</section>

<main class="catalog-page">
    <section class="hero-section container">
        <p class="eyebrow">Your One-Stop Phone Shop</p>
        <h1>Discover your perfect phone.</h1>
        <p class="hero-copy">Amazing phone. Surprising price</p>

        <div class="hero-stats">
            <div class="stat-pill">
                <span class="stat-value"><?php echo $productCount; ?></span>
                <span class="stat-label">models listed</span>
            </div>
            <div class="stat-pill">
                <span class="stat-value"><?php echo formatPrice($startingPrice); ?></span>
                <span class="stat-label">starting from</span>
            </div>
            <div class="stat-pill">
                <span class="stat-value"><?php echo count($brands) - 1; ?></span>
                <span class="stat-label">brands ready</span>
            </div>
        </div>

        <?php if ($flashMessage): ?>
            <div class="auth-feedback <?php echo e($flashMessage['type']); ?> center-message"><?php echo e($flashMessage['message']); ?></div>
        <?php endif; ?>

        <?php if ($dbUnavailable): ?>
            <section class="panel-card container" style="margin-top: 32px; padding: 40px; text-align: center;">
                <p class="eyebrow">Service unavailable</p>
                <h2 style="margin: 16px 0 12px;">Database connection lost</h2>
                <p style="max-width: 600px; margin: 0 auto 24px; color: #475569;">MySQL is not running or the database connection is unavailable. Start your database service and reload this page to view products.</p>
            </section>
        <?php else: ?>
            <form class="search-bar" method="get" action="index.php">
                <input type="text" name="search" placeholder="Search brand or phone name" value="<?php echo e($keyword); ?>">
                <button type="submit" class="inline-btn search-btn">
                    <i class="fa-solid fa-magnifying-glass"></i> Search
                </button>
            </form>
        <?php endif; ?>
    </section>

    <?php if (!$dbUnavailable): ?>
    <section class="catalog-shell container" id="catalog">
        <div class="filter-section">
            <form method="get" action="index.php#catalog" class="filter-form">
                <div class="filter-group">
                    <label for="min_price">Min Price:</label>
                    <input type="number" name="min_price" id="min_price" placeholder="0" value="<?php echo e($minPrice); ?>" min="0" step="0.01">
                </div>
                <div class="filter-group">
                    <label for="max_price">Max Price:</label>
                    <input type="number" name="max_price" id="max_price" placeholder="No limit" value="<?php echo e($maxPrice); ?>" min="0" step="0.01">
                </div>
                <button type="submit" class="filter-btn">Apply Filters</button>
                <a href="index.php#catalog" class="clear-filters">Clear All</a>
            </form>
        </div>

        <div class="tabs" role="tablist" aria-label="Phone brands">
            <?php foreach ($brands as $brandValue => $brandLabel): ?>
                <a class="tab-link <?php echo $selectedBrand === $brandValue ? 'active' : ''; ?>" href="index.php?brand=<?php echo urlencode($brandValue); ?>#catalog"><?php echo e($brandLabel); ?></a>
            <?php endforeach; ?>
        </div>

        <?php if ($products): ?>
            <div class="catalog-grid">
                <?php foreach ($products as $product): ?>
                    <?php
                    $nowPrice = getNowPrice($product);
                    $wasPrice = getWasPrice($product);
                    $discount = $wasPrice > 0 ? discountPercent($wasPrice, $nowPrice) : 0;
                    ?>
                    <article class="catalog-card" data-brand="<?php echo e($product['brand']); ?>">
                        <?php if ($discount > 0): ?>
                            <span class="sale-badge">-<?php echo $discount; ?>%</span>
                        <?php endif; ?>

                        <div class="product-image-wrap">
                            <img src="<?php echo e($product['url']); ?>" alt="<?php echo e($product['title']); ?>">
                        </div>

                        <div class="card-copy">
                            <p class="series-label"><?php echo e($product['brand']); ?></p>
                            <h2><?php echo e($product['title']); ?></h2>
                            <p class="product-tagline"><?php echo e($product['description']); ?></p>
                        </div>

                        <div class="price-row">
                            <div>
                                <p class="price-label">Now</p>
                                <p class="price-current"><?php echo formatPrice($nowPrice); ?></p>
                            </div>

                            <?php if ($wasPrice > 0): ?>
                                <div>
                                    <p class="price-label">Was</p>
                                    <p class="price-old"><?php echo formatPrice($wasPrice); ?></p>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="card-actions two-buttons">
                            <a class="card-link small-link" href="product_details.php?id=<?php echo (int) $product['id']; ?>">View details</a>
                            <form action="cart.php" method="post">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" class="primary-btn small-btn action-button">Add to cart</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-card">
                <h2>No products found</h2>
                <p>Try another search or choose another brand.</p>
            </div>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <section class="home-contact-section container">
        <div class="contact-card">
            <h2>Contact Information</h2>
            <ul class="contact-list">
                <li><i class="fa-solid fa-location-dot"></i> No. 64 Jalan SS15/4B, Subang Jaya</li>
                <li><i class="fa-solid fa-phone"></i> +603-56211355</li>
            </ul>
        </div>
    </section>
</main>

<?php include 'includes/footer.php'; ?>
