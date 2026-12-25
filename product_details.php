<?php
require_once 'includes/app.php';

$productId = (int) ($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isAdmin() && isset($_POST['review_id'])) {
    $restore = ($_POST['action'] ?? '') === 'restore';
    $update = $pdo->prepare('UPDATE product_reviews SET is_approved = ? WHERE id = ? AND product_id = ?');
    $update->execute([$restore ? 1 : 0, (int) $_POST['review_id'], $productId]);
    if ($update->rowCount()) {
        setFlashMessage('success', $restore ? 'Review restored.' : 'Review hidden.');
    } else {
        setFlashMessage('warning', 'No review was changed.');
    }
    redirect('product_details.php?id=' . $productId . '#reviews');
}
if ($productId <= 0) {
    http_response_code(400);
    $product = null;
} else {
    $product = findCatalogProductById($pdo, $productId);
}
$relatedProducts = [];
$maxQuantity = 1;
$productSpecs = [];
$isInWishlist = false;

if ($product) {
    $allProducts = getCatalogProducts($pdo);
    $relatedCount = 0;

    foreach ($allProducts as $catalogProduct) {
        if ((int) $catalogProduct['id'] !== (int) $product['id'] && $catalogProduct['brand'] === $product['brand']) {
            $relatedProducts[] = $catalogProduct;
            $relatedCount++;

            if ($relatedCount >= 4) {
                break;
            }
        }
    }

    $maxQuantity = max(1, (int) $product['stock']);
    $productSpecs = [
        ['icon' => 'Palette', 'label' => 'Color', 'value' => $product['color']],
        ['icon' => 'Database', 'label' => 'Storage', 'value' => $product['storage']],
        ['icon' => 'MemoryStick', 'label' => 'RAM', 'value' => $product['ram']],
        ['icon' => 'Smartphone', 'label' => 'Display', 'value' => $product['display_size']],
        ['icon' => 'Cpu', 'label' => 'Processor', 'value' => $product['processor']],
        ['icon' => 'Camera', 'label' => 'Rear camera', 'value' => $product['rear_camera']],
        ['icon' => 'Camera', 'label' => 'Front camera', 'value' => $product['front_camera']],
        ['icon' => 'BatteryFull', 'label' => 'Battery', 'value' => $product['battery']],
        ['icon' => 'Settings', 'label' => 'Operating system', 'value' => $product['operating_system']],
        ['icon' => 'Wifi', 'label' => 'Connectivity', 'value' => $product['connectivity']],
    ];

    // Filter out empty specs
    $productSpecs = array_filter($productSpecs, function($spec) {
        return !empty(trim($spec['value'] ?? ''));
    });

    // Check if product is in user's wishlist
    if (isLoggedIn() && $pdo) {
        $stmt = $pdo->prepare('SELECT id FROM user_favorites WHERE user_id = ? AND product_id = ? LIMIT 1');
        $stmt->execute([$_SESSION['user_id'], $productId]);
        $isInWishlist = $stmt->fetch() !== false;
    }
} else {
    http_response_code(404);
}

$pageTitle = $product ? $product['title'] . ' | URPhone' : 'Product not found | URPhone';
$bodyClass = 'catalog-body details-page-body';
$basePath = '';

include 'includes/header.php';
?>

<main class="details-shell container">
    <?php if (!$product): ?>
        <section class="details-card not-found-card">
            <p class="eyebrow">Product page</p>
            <h1>Product not found</h1>
            <p class="hero-copy">The product you selected is not available.</p>
            <a href="index.php" class="inline-btn">Back to catalog</a>
        </section>
    <?php else: ?>
        <section class="details-card">
            <div class="details-image-panel">
                <?php
                $productImages = $product['images'] ?? [];
                if (empty($productImages)) {
                    // Fallback to old url field
                    $productImages = [['url' => $product['url'], 'is_primary' => 1]];
                }
                $primaryImage = '';
                foreach ($productImages as $image) {
                    if ($image['is_primary']) {
                        $primaryImage = $image['url'];
                        break;
                    }
                }
                if (!$primaryImage && !empty($productImages)) {
                    $primaryImage = $productImages[0]['url'];
                }
                ?>
                <div class="product-image-slider">
                    <button aria-label="Previous image" class="slider-arrow slider-prev"><?= icon('ChevronLeft') ?></button>
                    <div class="slider-container">
                        <div class="slider-track" id="slider-track" data-gallery>
                            <?php foreach ($productImages as $index => $image): ?>
                                <button type="button" data-preview aria-haspopup="dialog" title="View photo" <?= $index ? 'inert' : '' ?>>
                                    <img src="<?= e($image['url']) ?>" alt="<?= e($product['title']) ?>" class="slider-image">
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <button aria-label="Next image" class="slider-arrow slider-next"><?= icon('ChevronRight') ?></button>
                </div>

                <?php if (count($productImages) > 1): ?>
                    <div class="slider-dots">
                        <?php foreach ($productImages as $index => $image): ?>
                            <button type="button" aria-label="Show image <?= $index + 1 ?>" class="dot <?php echo $index === 0 ? 'active' : ''; ?>" data-slide="<?php echo $index; ?>"></button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="details-copy-panel">
                <p class="eyebrow"><?php echo e($product['brand']); ?></p>
                <h1><?php echo e($product['title']); ?></h1>
                <p class="hero-copy"><?php echo e($product['description']); ?></p>

                <?php
                $nowPrice = getNowPrice($product);
                $wasPrice = getWasPrice($product);
                ?>

                <div class="details-price-box">
                    <p class="price-current large"><?php echo formatPrice($nowPrice); ?></p>

                    <?php if ($wasPrice > 0): ?>
                        <p class="price-old"><?php echo formatPrice($wasPrice); ?></p>
                    <?php endif; ?>
                </div>

                <div class="details-highlights">
                    <div class="highlight-item"><?= icon('Layers',17) ?> Brand: <?php echo e($product['brand']); ?></div>
                    <div class="highlight-item"><?= icon('Package',17) ?> Stock: <?php echo (int) $product['stock']; ?> units</div>
                    <div class="highlight-item"><?= icon('CircleCheck',17) ?> Status: <?php echo (int) $product['stock'] > 0 ? 'In stock' : 'Out of stock'; ?></div>
                </div>

                <form action="cart.php" method="post" class="buy-form">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">

                    <div class="form-field quantity-field">
                        <label for="quantity">Quantity</label>
                        <input type="number" id="quantity" name="quantity" value="1" min="1" max="<?php echo $maxQuantity; ?>" <?php echo (int) $product['stock'] <= 0 ? 'disabled' : ''; ?>>
                    </div>

                    <div class="details-actions">
                        <button type="submit" class="primary-btn action-button" <?php echo (int) $product['stock'] <= 0 ? 'disabled' : ''; ?>>Add to cart</button>
                    </div>
                </form>

                <?php if (isLoggedIn()): ?>
                    <div class="details-actions wishlist-actions">
                        <form action="wishlist.php" method="post" style="width: 100%;">
                            <?= csrfField() ?>
                            <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
                            <input type="hidden" name="action" value="<?php echo $isInWishlist ? 'remove' : 'add'; ?>">
                            <input type="hidden" name="redirect" value="product">
                            <button type="submit" class="secondary-btn wishlist-btn action-button">
                                <?= icon('Heart') ?>
                                <?php echo $isInWishlist ? 'Remove from wishlist' : 'Add to wishlist'; ?>
                            </button>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="details-actions wishlist-actions">
                        <a href="login.php" class="secondary-btn wishlist-btn action-button">
                            <?= icon('Heart') ?> Add to wishlist
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="panel-card specs-section">
            <div class="section-header">
                <p class="eyebrow">Phone details</p>
                <h2 class="page-title small-title">Full details for <?php echo e($product['title']); ?></h2>
            </div>

            <div class="specs-grid">
                <?php foreach ($productSpecs as $spec): ?>
                    <div class="spec-card">
                        <div class="spec-icon"><?= icon($spec['icon']) ?></div>
                        <div>
                            <p class="spec-label"><?php echo e($spec['label']); ?></p>
                            <p class="spec-value"><?php echo e($spec['value'] !== '' ? $spec['value'] : 'Not added yet'); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <?php
        $averageRating = $product['average_rating'] ?? 0;
        $reviewCount = $product['review_count'] ?? 0;
        $productReviews = $product['reviews'] ?? [];
        ?>

        <section id="reviews" class="panel-card reviews-section">
            <div class="section-header">
                <div>
                    <p class="eyebrow">Customer reviews</p>
                    <h2 class="page-title small-title">What customers say about <?php echo e($product['title']); ?></h2>
                </div>
                </div>

            <?php if ($reviewCount > 0): ?>
                <div class="rating-summary">
                    <div class="rating-display">
                        <div class="stars">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <span class="stars"><?= $i <= $averageRating ? '&#9733;' : '&#9734;' ?></span>
                            <?php endfor; ?>
                        </div>
                        <span class="rating-number"><?php echo number_format($averageRating, 1); ?></span>
                    </div>
                    <p class="review-count"><?php echo $reviewCount; ?> review<?php echo $reviewCount !== 1 ? 's' : ''; ?></p>
                </div>
            <?php endif; ?>

            <div class="reviews-list">
                <?php if (empty($productReviews)): ?>
                    <div class="no-reviews">
                        <p>No reviews yet. Please leave a review after purchasing this product from your order page.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($productReviews as $review): ?>
                        <div class="review-card">
                            <div class="review-header">
                                <div class="reviewer-info">
                                    <strong><?php echo e($review['user_name']); ?></strong>
                                    <div class="review-rating">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <span class="stars"><?= $i <= $review['rating'] ? '&#9733;' : '&#9734;' ?></span>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                <?php if ($review['is_verified_purchase']): ?><small>Verified purchase</small><?php endif; ?>
                                <div class="review-date">
                                    <?php echo date('M j, Y', strtotime($review['created_at'])); ?>
                                </div>
                                <?php if (isAdmin()): ?>
                                    <div class="review-action">
                                        <form action="product_details.php?id=<?php echo $productId; ?>" method="post" class="moderate-review-form">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="<?= $review['is_approved'] ? 'hide' : 'restore' ?>">
                                            <input type="hidden" name="review_id" value="<?php echo (int) $review['id']; ?>">
                                            <button type="submit" class="text-btn danger-text"><?= $review['is_approved'] ? 'Hide' : 'Restore' ?></button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <?php if (!empty($review['title'])): ?>
                                <h4 class="review-title"><?php echo e($review['title']); ?></h4>
                            <?php endif; ?>

                            <?php if (!empty($review['content'])): ?>
                                <p class="review-text"><?php echo nl2br(e($review['content'])); ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <?php if ($relatedProducts): ?>
            <section class="panel-card related-section">
                <div class="section-header between">
                    <div>
                        <p class="eyebrow">Same brand</p>
                        <h2 class="page-title small-title">More <?php echo e($product['brand']); ?> phones</h2>
                    </div>
                    <a href="index.php?brand=<?php echo urlencode($product['brand']); ?>#catalog" class="text-btn">See all</a>
                </div>

                <div class="catalog-grid related-grid">
    <?php foreach ($relatedProducts as $relatedProduct): ?>
        <?php
        $nowPrice = getNowPrice($relatedProduct);
        $wasPrice = getWasPrice($relatedProduct);
        ?>
        <article class="catalog-card related-card">
            <div class="product-image-wrap">
                <img src="<?php echo e($relatedProduct['url']); ?>" alt="<?php echo e($relatedProduct['title']); ?>">
            </div>

            <div class="card-copy">
                <p class="series-label"><?php echo e($relatedProduct['brand']); ?></p>
                <h2><?php echo e($relatedProduct['title']); ?></h2>
                <p class="product-tagline"><?php echo e($relatedProduct['storage']); ?> • <?php echo e($relatedProduct['ram']); ?></p>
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

            <a class="card-link" href="product_details.php?id=<?php echo (int) $relatedProduct['id']; ?>">View details</a>
        </article>
    <?php endforeach; ?>
</div>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</main>

<?php if ($product) include 'includes/photo_preview.php'; ?>
<?php include 'includes/footer.php'; ?>
