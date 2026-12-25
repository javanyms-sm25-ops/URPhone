<?php
require_once 'includes/app.php';

if (!isLoggedIn()) {
    $_SESSION['next'] = 'checkout.php';
    setFlashMessage('error', 'Please sign in before checkout.');
    redirect('login.php');
}

$error = '';
$key = $_POST['checkout_key'] ?? '';
if ($key !== '') {
    $prior = $pdo->prepare('SELECT id FROM orders WHERE checkout_key = ? AND user_id = ?');
    $prior->execute([$key, $_SESSION['user_id']]);
    if ($previous = $prior->fetchColumn()) {
        redirect('invoice.php?id=' . $previous);
    }
}
$cartData = getCartItems($pdo);
if (!$cartData['items']) {
    redirect('cart.php');
}
$lookup = $pdo->prepare('SELECT email FROM users WHERE id = ?');
$lookup->execute([$_SESSION['user_id']]);
$fullName = trim($_POST['full_name'] ?? ($_SESSION['user_name'] ?? ''));
$accountEmail = $lookup->fetchColumn();
$email = trim($_POST['email'] ?? $accountEmail);
$phone = trim($_POST['phone'] ?? '');
$address = trim($_POST['address'] ?? '');
$paymentMethod = trim($_POST['payment_method'] ?? 'Cash on Delivery');
$subtotal = $cartData['grand_total'];
$shippingFee = SHIPPING_FEE_CENTS / 100;
$grandTotal = $subtotal + $shippingFee;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$key || $key !== ($_SESSION['checkout']['key'] ?? null)) {
        $error = 'Checkout has changed. Review your order before submitting again.';
    } elseif (!$fullName || mb_strlen($fullName) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100
        || !preg_match('/^[0-9]{8,15}$/D', $phone) || !$address || mb_strlen($address) > 1000
        || !in_array($paymentMethod, PAYMENT_METHODS, true)) {
        $error = 'Check your delivery details, phone (8-15 digits) and payment method.';
    } else {
        try {
            $orderId = placeOrder($pdo, [$fullName, $email, $phone, $address, $paymentMethod], $_SESSION['checkout']['quote'], $key);
            clearCart();
            unset($_SESSION['checkout']);
            setFlashMessage('success', 'Order placed. Payment has not yet been collected.');
            redirect('invoice.php?id=' . $orderId);
        } catch (DomainException $e) {
            $error = $e->getMessage();
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $error = 'Could not place order. Please check your orders before retrying.';
        }
    }
}
$quote = [];
foreach ($cartData['items'] as $line) {
    $p = $line['product'];
    $quote[$p['id']] = [$line['quantity'], (int) round(getNowPrice($p) * 100), $p['title']];
}
if (($_SESSION['checkout']['quote'] ?? null) !== $quote) {
    $_SESSION['checkout'] = ['key' => bin2hex(random_bytes(32)), 'quote' => $quote];
}
$pageTitle = 'Checkout | URPhone';
$bodyClass = 'catalog-body';
$basePath = '';

include 'includes/header.php';
?>

<main class="page-shell container two-column-layout">
    <section class="panel-card">
        <p class="eyebrow">Checkout form</p>
        <h1 class="page-title">Complete your order</h1>

        <?php if ($error !== ''): ?>
            <div class="auth-feedback error" data-toast="error" data-summary="Could not place your order."><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" class="form-stack">
            <?= csrfField() ?>
            <input type="hidden" name="checkout_key" value="<?= e($_SESSION['checkout']['key']) ?>">
            <div class="form-field">
                <label for="full_name">Full name</label>
                <input type="text" id="full_name" name="full_name" required maxlength="100" value="<?php echo e($fullName); ?>">
            </div>

            <div class="form-field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required maxlength="100" value="<?php echo e($email); ?>">
            </div>

            <div class="form-field">
                <label for="phone">Phone number</label>
                <input type="tel" id="phone" name="phone" value="<?php echo e($phone); ?>" inputmode="numeric" pattern="\d*" minlength="8" maxlength="15" required autocomplete="tel" placeholder="Digits only">
            </div>

            <div class="form-field">
                <label for="address">Delivery address</label>
                <textarea id="address" name="address" required maxlength="1000" rows="4"><?php echo e($address); ?></textarea>
            </div>

            <div class="form-field">
                <label for="payment_method">Payment method</label>
                <select id="payment_method" name="payment_method">
                    <option value="Cash on Delivery" <?php echo $paymentMethod === 'Cash on Delivery' ? 'selected' : ''; ?>>Cash on Delivery</option>
                    <option value="Card Payment" <?php echo $paymentMethod === 'Card Payment' ? 'selected' : ''; ?>>Card Payment</option>
                    <option value="Online Banking" <?php echo $paymentMethod === 'Online Banking' ? 'selected' : ''; ?>>Online Banking</option>
                </select>
                <small>Payment is arranged separately. No money will be taken on this page.</small>
            </div>

            <button type="submit" class="primary-btn action-button">Place order</button>
        </form>

    </section>

    <section class="panel-card">
        <p class="eyebrow">Order summary</p>
        <h2 class="page-title small-title">Items</h2>

        <?php foreach ($cartData['items'] as $item): ?>
            <div class="mini-row">
                <span><?php echo e($item['product']['title']); ?> x <?php echo (int) $item['quantity']; ?></span>
                <strong><?php echo formatPrice($item['subtotal']); ?></strong>
            </div>
        <?php endforeach; ?>

        <hr class="soft-line">
        <div class="mini-row"><span>Subtotal</span><strong><?= formatPrice($subtotal) ?></strong></div>
        <div class="mini-row"><span>Shipping</span><strong><?= formatPrice($shippingFee) ?></strong></div>
        <div class="mini-row total-row">
            <span>Total</span>
            <strong><?php echo formatPrice($grandTotal); ?></strong>
        </div>
    </section>
</main>

<?php include 'includes/footer.php'; ?>
