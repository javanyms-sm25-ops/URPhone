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
$paymentOptions = [
    'Cash on Delivery' => ['Banknote', 'Pay when your order arrives'],
    'Card Payment' => ['CreditCard', 'Visa or Mastercard'],
    'Online Banking' => ['Landmark', 'Pay via FPX'],
];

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

<main class="page-shell container two-column-layout checkout-page">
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
                <label id="payment-label" for="payment_method">Payment method</label>
                <select id="payment_method" name="payment_method">
                    <?php foreach (PAYMENT_METHODS as $method): ?>
                        <option <?= $method === $paymentMethod ? 'selected' : '' ?>><?= e($method) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="payment-picker" hidden>
                    <div class="payment-dropdown">
                        <button type="button" id="payment-trigger" class="payment-trigger" aria-haspopup="menu"
                                aria-expanded="false" aria-controls="payment-menu" aria-labelledby="payment-label payment-value">
                            <span class="payment-icon"></span>
                            <span id="payment-value"></span>
                            <?= icon('ChevronDown', 18) ?>
                        </button>
                        <div id="payment-menu" role="menu" aria-labelledby="payment-label" inert>
                            <?php foreach (PAYMENT_METHODS as $method): ?>
                                <?php [$symbol, $description] = $paymentOptions[$method]; ?>
                                <button type="button" role="menuitemradio" tabindex="-1" value="<?= e($method) ?>"
                                        class="payment-option" aria-checked="false">
                                    <?= icon($symbol, 22) ?>
                                    <span><strong><?= e($method) ?></strong><small><?= e($description) ?></small></span>
                                    <?= icon('Check', 19) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="payment-panel" data-method="Cash on Delivery" inert>
                        <div><div class="payment-content payment-info">
                            <?= icon('Info', 19) ?>
                            <span>Pay in cash when your order is delivered.</span>
                        </div></div>
                    </div>
                    <div class="payment-panel" data-method="Card Payment" inert>
                        <div><div class="payment-content">
                            <div class="payment-logos">
                                <span>VISA</span>
                                <span class="payment-mastercard" role="img" aria-label="Mastercard"></span>
                            </div>
                            <label for="card-preview">Card number</label>
                            <input id="card-preview" placeholder="1234 5678 9012 3456" autocomplete="off" disabled>
                            <div class="payment-card-row">
                                <div>
                                    <label for="expiry-preview">Expiry date</label>
                                    <input id="expiry-preview" placeholder="MM / YY" autocomplete="off" disabled>
                                </div>
                                <div>
                                    <label for="cvv-preview">CVV</label>
                                    <input id="cvv-preview" placeholder="&bull;&bull;&bull;" autocomplete="off" disabled>
                                </div>
                            </div>
                        </div></div>
                    </div>
                    <div class="payment-panel" data-method="Online Banking" inert>
                        <div><div class="payment-content">
                            <div class="payment-logos"><span>FPX</span></div>
                            <label for="bank">Select your bank</label>
                            <select id="bank">
                                <option value="">Choose a bank</option>
                                <option>Maybank</option>
                                <option>CIMB Bank</option>
                                <option>Public Bank</option>
                                <option>Hong Leong Bank</option>
                                <option>RHB Bank</option>
                            </select>
                        </div></div>
                    </div>
                </div>
                <small class="payment-note">This places your order only. No money will be taken on this page.</small>
            </div>

            <div class="payment-total"><span>Total payment</span><strong><?= formatPrice($grandTotal) ?></strong></div>
            <button type="submit" class="primary-btn action-button" id="place-order">Place order</button>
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
