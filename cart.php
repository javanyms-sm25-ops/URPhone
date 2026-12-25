<?php
require_once 'includes/app.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove'])) {
    updateCartItem((int) $_POST['remove'], 0);
    setFlashMessage('success', 'Product removed from cart.');
    redirect('cart.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $productId = (int) ($_POST['product_id'] ?? 0);
    $quantity = filter_var($_POST['quantity'] ?? 1, FILTER_VALIDATE_INT);

    if ($action === 'add') {
        $product = findCatalogProductById($pdo, $productId);

        if (!$product || $quantity < 1) {
            setFlashMessage('error', 'Choose a valid product and positive quantity.');
            redirect('cart.php');
        }

        $currentQty = $_SESSION['cart'][$productId] ?? 0;
        $available = max(0, (int) $product['stock'] - $currentQty);

        if ($available <= 0) {
            setFlashMessage('error', 'Product is out of stock.');
            redirect('cart.php');
        }

        if ($quantity > $available) {
            $quantity = $available;
            setFlashMessage('warning', 'Quantity reduced to available stock.');
        } else {
            setFlashMessage('success', 'Product added to cart.');
        }

        addToCart($productId, $quantity);
        redirect('cart.php');
    }

    if ($action === 'update' && isset($_POST['quantities']) && is_array($_POST['quantities'])) {
        $adjusted = false;

        foreach ($_POST['quantities'] as $id => $qty) {
            $id = (int) $id;
            if (!isset($_SESSION['cart'][$id])) {
                continue;
            }
            $qty = (int) $qty;

            if ($qty < 1) {
                $qty = 1;
            }

            $product = findCatalogProductById($pdo, $id);
            if (!$product) {
                continue;
            }

            $stock = (int) $product['stock'];
            if ($qty > $stock) {
                $qty = $stock;
                $adjusted = true;
            }

            updateCartItem($id, $qty);
        }

        if ($adjusted) {
            setFlashMessage('warning', 'Some quantities were reduced to available stock.');
        } else {
            setFlashMessage('success', 'Cart updated successfully.');
        }

        redirect('cart.php');
    }
}

$cartData = getCartItems($pdo);
$flashMessage = getFlashMessage();
$pageTitle = 'Cart | URPhone';
$bodyClass = 'catalog-body';
$basePath = '';

include 'includes/header.php';
?>

<main class="page-shell container">
    <section class="panel-card">
        <div class="section-header between">
            <div>
                <p class="eyebrow">Shopping cart</p>
                <h1 class="page-title">Your cart</h1>
            </div>
            <a href="index.php#catalog" class="card-link inline-link">Continue shopping</a>
        </div>

        <?php if ($flashMessage): ?>
            <div class="auth-feedback <?php echo e($flashMessage['type']); ?>"><?php echo e($flashMessage['message']); ?></div>
        <?php endif; ?>

        <?php if (!$cartData['items']): ?>
            <div class="empty-card">
                <h2>Your cart is empty</h2>
                <p>Add a phone from the homepage first.</p>
            </div>
        <?php else: ?>
            <form method="post" id="cart-form">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="update">

                <div class="cart-list">
                    <?php foreach ($cartData['items'] as $item): ?>
                        <div class="cart-item">
                            <img src="<?php echo e($item['product']['url']); ?>" alt="<?php echo e($item['product']['title']); ?>">

                            <div class="cart-item-copy">
                                <p class="series-label"><?php echo e($item['product']['brand']); ?></p>
                                <h3><?php echo e($item['product']['title']); ?></h3>
                                <p><?php echo formatPrice(getNowPrice($item['product'])); ?></p>
                            </div>

                            <div class="cart-item-controls">
                                <label>Qty</label>
                                <input
                                    type="number"
                                    class="cart-qty-input"
                                    name="quantities[<?php echo (int) $item['product']['id']; ?>]"
                                    value="<?php echo (int) $item['quantity']; ?>"
                                    min="1"
                                    max="<?php echo (int) $item['product']['stock']; ?>"
                                >
                            </div>

                            <div class="cart-item-price">
                                <strong><?php echo formatPrice($item['subtotal']); ?></strong>
                                <button type="submit" class="text-btn" name="remove" value="<?php echo (int) $item['product']['id']; ?>" formnovalidate>Remove</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="summary-box">
                    <p><span>Subtotal</span> <strong><?php echo formatPrice($cartData['grand_total']); ?></strong></p>
                    <div class="checkout">
                        <button type="submit" class="text-btn">Update cart</button>
                        <a href="checkout.php" class="primary-btn inline-btn action-button">Go to checkout</a>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </section>
</main>

<?php include 'includes/footer.php'; ?>
