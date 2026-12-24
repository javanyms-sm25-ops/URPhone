<?php
require_once 'includes/app.php';

if (!isLoggedIn()) {
    setFlashMessage('error', 'Please sign in to manage your wishlist.');
    redirect('login.php');
}

$message = '';
$wishlistItems = [];

if (!$pdo) {
    $message = 'Database is not connected.';
} else {
    // Handle add/remove actions
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['product_id'])) {
        $action = $_POST['action'];
        $productId = (int)$_POST['product_id'];
        $userId = $_SESSION['user_id'];

        if ($action === 'add') {
            try {
                $stmt = $pdo->prepare('INSERT IGNORE INTO user_favorites (user_id, product_id) VALUES (?, ?)');
                $stmt->execute([$userId, $productId]);
                $message = 'Product added to wishlist.';
            } catch (PDOException $e) {
                $message = 'Failed to add product to wishlist.';
            }
        } elseif ($action === 'remove') {
            try {
                $stmt = $pdo->prepare('DELETE FROM user_favorites WHERE user_id = ? AND product_id = ?');
                $stmt->execute([$userId, $productId]);
                $message = 'Product removed from wishlist.';
            } catch (PDOException $e) {
                $message = 'Failed to remove product from wishlist.';
            }
        }

        // Redirect back to product page or stay on wishlist
        if (isset($_POST['redirect']) && $_POST['redirect'] === 'product') {
            redirect('product_details.php?id=' . $productId);
        }
    }

    // Fetch wishlist items
    try {
        $stmt = $pdo->prepare('
            SELECT p.*, uf.created_at as added_date
            FROM user_favorites uf
            JOIN products p ON uf.product_id = p.id
            WHERE uf.user_id = ?
            ORDER BY uf.created_at DESC
        ');
        $stmt->execute([$_SESSION['user_id']]);
        $wishlistItems = $stmt->fetchAll();
    } catch (PDOException $e) {
        $message = 'Failed to load wishlist.';
    }
}

$pageTitle = 'My Wishlist | URPhone';
$bodyClass = 'catalog-body';
$basePath = '';
$navLinks = [
    ['href' => 'index.php', 'label' => 'Home'],
    ['href' => 'index.php#catalog', 'label' => 'Products'],
];

include 'includes/header.php';
?>

<main class="page-shell container">
    <section class="panel-card">
        <p class="eyebrow">My account</p>
        <h1 class="page-title">My Wishlist</h1>

        <?php if ($message): ?>
            <div class="alert alert-info"><?php echo e($message); ?></div>
        <?php endif; ?>

        <?php if ($wishlistItems): ?>
            <div class="catalog-grid">
                <?php foreach ($wishlistItems as $item): ?>
                    <?php
                    $nowPrice = getNowPrice($item);
                    $wasPrice = getWasPrice($item);
                    ?>
                    <article class="catalog-card wishlist-card">
                        <div class="product-image-wrap">
                            <img src="<?php echo e($item['url']); ?>" alt="<?php echo e($item['title']); ?>">
                        </div>

                        <div class="card-copy">
                            <p class="series-label"><?php echo e($item['brand']); ?></p>
                            <h2><a href="product_details.php?id=<?php echo e($item['id']); ?>"><?php echo e($item['title']); ?></a></h2>
                            <p class="product-tagline"><?php echo e($item['storage']); ?> • <?php echo e($item['ram']); ?></p>

                            <div class="card-price">
                                <p class="price-current"><?php echo formatPrice($nowPrice); ?></p>
                                <?php if ($wasPrice > 0): ?>
                                    <p class="price-old"><?php echo formatPrice($wasPrice); ?></p>
                                <?php endif; ?>
                            </div>

                            <div class="card-actions">
                                <a href="product_details.php?id=<?php echo e($item['id']); ?>" class="card-link">View details</a>
                                <form action="cart.php" method="post" style="display: inline; width: 100%;">
                                    <input type="hidden" name="action" value="add">
                                    <input type="hidden" name="product_id" value="<?php echo e($item['id']); ?>">
                                    <input type="hidden" name="quantity" value="1">
                                    <button type="submit" class="primary-btn small-btn action-button" <?php echo (int) $item['stock'] <= 0 ? 'disabled' : ''; ?>>
                                        Add to cart
                                    </button>
                                </form>
                                <form action="wishlist.php" method="post" style="display: inline;">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="product_id" value="<?php echo e($item['id']); ?>">
                                    <button type="submit" class="secondary-btn small-btn remove-btn">
                                        <i class="fas fa-trash"></i> Remove
                                    </button>
                                </form>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <h3>Your wishlist is empty</h3>
                <p>Browse our catalog and add products you like to your wishlist.</p>
                <a href="index.php#catalog" class="primary-btn">Browse products</a>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php include 'includes/footer.php'; ?>