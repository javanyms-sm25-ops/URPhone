<?php
require_once 'includes/app.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$partial = false;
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

    if (isset($_POST['remove']) || ($action === 'update' && is_array($_POST['quantities'] ?? null))) {
        $partial = ($_SERVER['HTTP_X_URPHONE_CART'] ?? '') === 'update';
        if (isset($_POST['remove'])) {
            updateCartItem((int) $_POST['remove'], 0);
        }

        $adjusted = false;
        $stockById = $pdo->query('SELECT id, stock FROM products WHERE archived_at IS NULL')->fetchAll(PDO::FETCH_KEY_PAIR);
        foreach (array_keys($_SESSION['cart']) as $id) {
            if (!isset($_POST['quantities'][$id], $stockById[$id])) {
                continue;
            }

            $qty = filter_var($_POST['quantities'][$id], FILTER_VALIDATE_INT);
            if ($qty === false || $qty < 1) {
                $adjusted = true;
                continue;
            }
            $stock = (int) $stockById[$id];
            if ($qty > $stock) {
                $qty = $stock;
                $adjusted = true;
            }

            updateCartItem($id, $qty);
        }

        if ($adjusted) {
            setFlashMessage('warning', 'Some quantities were adjusted. Check the available stock.');
        } elseif (isset($_POST['remove'])) {
            setFlashMessage('success', 'Product removed from cart.');
        } else {
            setFlashMessage('success', 'Cart updated successfully.');
        }

        if (!$partial) {
            redirect('cart.php');
        }
    }
}

$cartData = getCartItems($pdo);
if ($partial) {
    renderCart($cartData, getFlashMessage());
    exit;
}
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

        <?php renderCart($cartData); ?>
    </section>
</main>

<?php include 'includes/footer.php';

function renderCart(array $cartData, ?array $notice = null): void
{
    ?>
    <div id="cart-content" data-count="<?= cartItemCount() ?>"
         data-notice="<?= e($notice['message'] ?? '') ?>" data-type="<?= e($notice['type'] ?? '') ?>">
        <?php if (!$cartData['items']): ?>
            <div class="empty-card">
                <h2>Your cart is empty</h2>
                <p>Add a phone from the homepage first.</p>
            </div>
        <?php else: ?>
            <form method="post" action="cart.php" id="cart-form">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="update">

                <div class="cart-list">
                    <?php foreach ($cartData['items'] as $item): ?>
                        <div class="cart-item" data-product="<?= (int) $item['product']['id'] ?>">
                            <img src="<?php echo e($item['product']['url']); ?>" alt="<?php echo e($item['product']['title']); ?>">

                            <div class="cart-item-copy">
                                <p class="series-label"><?php echo e($item['product']['brand']); ?></p>
                                <h3><?php echo e($item['product']['title']); ?></h3>
                                <p class="cart-unit-price"><?php echo formatPrice(getNowPrice($item['product'])); ?></p>
                            </div>

                            <div class="cart-item-controls">
                                <label for="qty-<?= (int) $item['product']['id'] ?>">Qty</label>
                                <input
                                    type="number"
                                    id="qty-<?= (int) $item['product']['id'] ?>"
                                    class="cart-qty-input"
                                    required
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
                    <p aria-live="polite" aria-atomic="true"><span>Subtotal</span> <strong><?php echo formatPrice($cartData['grand_total']); ?></strong></p>
                    <div class="checkout">
                        <a href="checkout.php" class="primary-btn inline-btn action-button">Go to checkout</a>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </div>
    <?php
}
