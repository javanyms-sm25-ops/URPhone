<?php
require_once 'includes/app.php';

if (!isLoggedIn()) {
    setFlashMessage('error', 'Please sign in before checkout.');
    redirect('login.php');
}

$error = '';
$cartData = getCartItems($pdo);
$fullName = trim($_POST['full_name'] ?? ($_SESSION['user_name'] ?? ''));
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$address = trim($_POST['address'] ?? '');
$paymentMethod = trim($_POST['payment_method'] ?? 'Cash on Delivery');
$subtotal = $cartData['grand_total'];
$shippingFee = 15.00; // fixed shipping fee
$grandTotal = $subtotal + $shippingFee;

if (!$pdo) {
    $error = 'Database is not connected. Import sql/database.sql first.';
}

// Insert a new order record after checkout is confirmed. Validate input and check stock before processing the order.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '') {
    if (!$cartData['items']) {
        $error = 'Your cart is empty.';
    } elseif ($fullName === '' || $email === '' || $phone === '' || $address === '') {
        $error = 'Please fill in all checkout fields.';
    } elseif (!preg_match('/^[0-9]+$/', $phone)) {
        $error = 'Please enter a phone number using digits only.';
    } else {
        foreach ($cartData['items'] as $item) {
            $productId = (int) $item['product']['id'];
            $quantity = (int) $item['quantity'];
            $checkStatement = $pdo->prepare('SELECT stock FROM products WHERE id = ? LIMIT 1');
            $checkStatement->execute([$productId]);
            $stockRow = $checkStatement->fetch();

            if (!$stockRow || (int) $stockRow['stock'] < $quantity) {
                $error = 'Some items do not have enough stock. Please update your cart.';
                break;
            }
        }
    }

    if ($error === '') {
        try {
            $pdo->beginTransaction();

            $userId = (int) $_SESSION['user_id'];
            $customerName = $fullName;
            $customerEmail = $email;
            $orderStatus = getOrderStatusForPayment($paymentMethod);

            $orderStatement = $pdo->prepare(
                'INSERT INTO orders (user_id, customer_name, customer_email, phone, address, payment_method, status, shipping_fee, total_amount)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );

            $orderStatement->execute([
                $userId,
                $customerName,
                $customerEmail,
                $phone,
                $address,
                $paymentMethod,
                $orderStatus,
                $shippingFee,
                $grandTotal
            ]);

            $orderId = $pdo->lastInsertId();

            $itemStatement = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, item_name, unit_price, quantity, line_total)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );

            $stockStatement = $pdo->prepare(
                'UPDATE products SET stock = stock - ? WHERE id = ?'
            );
            
            foreach ($cartData['items'] as $item) {
                $itemStatement->execute([
                    $orderId,
                    $item['product']['id'],
                    $item['product']['title'],
                    getNowPrice($item['product']),
                    $item['quantity'],
                    $item['subtotal'],
                ]);

                $stockStatement->execute([
                    $item['quantity'],
                    $item['product']['id'],
                ]);
            }

            $pdo->commit();
            clearCart();
            setFlashMessage('success', 'Payment successful. Please leave a review for your purchase.');
            redirect('review.php?order_id=' . $orderId);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = 'Checkout failed. Please try again.';
        }
    }
}

$pageTitle = 'Checkout | URPhone';
$bodyClass = 'catalog-body';
$basePath = '../';
$navLinks = [
    ['href' => '../index.php', 'label' => 'Home'],
    ['href' => '../cart.php', 'label' => 'Cart'],
    ['href' => 'order_history.php', 'label' => 'My Orders'],
];

include 'includes/header.php';
?>

<main class="page-shell container two-column-layout">
    <section class="panel-card">
        <p class="eyebrow">Checkout form</p>
        <h1 class="page-title">Complete your order</h1>

        <?php if ($error !== ''): ?>
            <div class="auth-feedback error"><?php echo e($error); ?></div>
        <?php endif; ?>

        <form method="post" class="form-stack">
            <div class="form-field">
                <label for="full_name">Full name</label>
                <input type="text" id="full_name" name="full_name" value="<?php echo e($fullName); ?>">
            </div>

            <div class="form-field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?php echo e($email); ?>">
            </div>

            <div class="form-field">
                <label for="phone">Phone number</label>
                <input type="tel" id="phone" name="phone" value="<?php echo e($phone); ?>" inputmode="numeric" pattern="\d*" maxlength="15" autocomplete="tel" placeholder="Digits only">
            </div>

            <div class="form-field">
                <label for="address">Delivery address</label>
                <textarea id="address" name="address" rows="4"><?php echo e($address); ?></textarea>
            </div>

            <div class="form-field">
                <label for="payment_method">Payment method</label>
                <select id="payment_method" name="payment_method">
                    <option value="Cash on Delivery" <?php echo $paymentMethod === 'Cash on Delivery' ? 'selected' : ''; ?>>Cash on Delivery</option>
                    <option value="Card Payment" <?php echo $paymentMethod === 'Card Payment' ? 'selected' : ''; ?>>Card Payment</option>
                    <option value="Online Banking" <?php echo $paymentMethod === 'Online Banking' ? 'selected' : ''; ?>>Online Banking</option>
                </select>
            </div>

            <button type="submit" class="primary-btn action-button">Place order</button>
        </form>
        <script>
            $(document).ready(function() {
                $('#phone').on('input', function() {
                    $(this).val($(this).val().replace(/\D/g, ''));
                });
            });
        </script>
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
        <div class="mini-row total-row">
            <span>Total</span>
            <strong><?php echo formatPrice($cartData['grand_total']); ?></strong>
        </div>
    </section>
</main>

<?php include 'includes/footer.php'; ?>
