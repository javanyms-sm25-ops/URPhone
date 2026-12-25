<?php
require_once 'includes/app.php';

if (!isLoggedIn()) {
    setFlashMessage('error', 'Please sign in first.');
    redirect('login.php');
}

$orderId = (int) ($_GET['id'] ?? 0);
$flashMessage = getFlashMessage();
$order = null;
$orderItems = [];
$error = '';

// Retrieve order and item details for invoice display. Validate order ID and user permissions before fetching data.
if ($orderId <= 0) {
    $error = 'Invalid invoice request.';
} elseif (!$pdo) {
    $error = 'Database is not connected. Import sql/database.sql first.';
} else {
    if (isAdmin()) {
        $statement = $pdo->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
        $statement->execute([$orderId]);
    } else {
        $statement = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
        $statement->execute([$orderId, $_SESSION['user_id']]);
    }

    $order = $statement->fetch();

    if (!$order) {
        $error = 'Invoice not found.';
    } else {
        $itemStatement = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY line_total DESC, id');
        $itemStatement->execute([$orderId]);
        $orderItems = $itemStatement->fetchAll();
    }
}

$seller = getStoreProfile();
$invoiceNumber = $order ? generateInvoiceNumber($order['id'], $order['created_at']) : '';
$paymentReference = $order && isPaid($order) ? generatePaymentReference($order['id'], $order['created_at']) : 'Not collected';
$subtotal = $order ? (float)$order['total_amount'] - (float)$order['shipping_fee'] : 0;
$shippingFee = $order ? (float)$order['shipping_fee'] : 0;
$totalPaid = $order ? (float)$order['total_amount'] : 0;

$pageTitle = 'E-Invoice | URPhone';
$bodyClass = 'catalog-body';
$basePath = '';
$backLink = 'order_history.php';
$backLabel = 'Back to My Orders';

if (isAdmin()) {
    $backLink = 'admin/orders.php';
    $backLabel = 'Back to Admin Orders';
}

include 'includes/header.php';
?>

<main class="page-shell container">
    <section class="panel-card invoice-card invoice-card-real">
        <?php if ($flashMessage): ?>
            <div class="auth-feedback <?php echo e($flashMessage['type']); ?>"><?php echo e($flashMessage['message']); ?></div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="auth-feedback error"><?php echo e($error); ?></div>
        <?php elseif ($order): ?>
            <div class="invoice-hero">
                <div>
                    <p class="eyebrow">URPhone official e-invoice</p>
                    <h1 class="page-title">E-Invoice</h1>
                    <p class="hero-copy invoice-copy">A computer-generated invoice issued after successful checkout. Please keep it for payment reference, warranty, and support.</p>
                </div>
                <div class="invoice-hero-right">
                    <div class="invoice-badge"><?php echo e($invoiceNumber); ?></div>
                    <div class="invoice-status-pill"><?php echo e($order['status']); ?></div>
                </div>
            </div>

            <div class="invoice-grid invoice-grid-primary">
                <div class="invoice-box">
                    <p class="invoice-box-label">Seller</p>
                    <h2 class="small-title invoice-box-title"><?php echo e($seller['name']); ?></h2>
                    <p>Business Registration: <?php echo e($seller['business_registration']); ?></p>
                    <p>Tax ID: <?php echo e($seller['tax_id']); ?></p>
                    <p>SST Registration: <?php echo e($seller['sst_registration']); ?></p>
                    <p><?php echo e(implode(', ', $seller['address_lines'])); ?></p>
                    <p>Email: <?php echo e($seller['email']); ?></p>
                    <p>Phone: <?php echo e($seller['phone']); ?></p>
                </div>

                <div class="invoice-box">
                    <p class="invoice-box-label">Customer</p>
                    <h2 class="small-title invoice-box-title"><?php echo e($order['customer_name']); ?></h2>
                    <p><?php echo e($order['customer_email']); ?></p>
                    <p><?php echo e($order['phone']); ?></p>
                    <p><?php echo nl2br(e($order['address'])); ?></p>
                </div>
            </div>

            <div class="invoice-grid invoice-grid-secondary">
                <div class="invoice-box">
                    <p class="invoice-box-label">Invoice Details</p>
                    <p><strong>Invoice No:</strong> <?php echo e($invoiceNumber); ?></p>
                    <p><strong>Order ID:</strong> #<?php echo (int) $order['id']; ?></p>
                    <p><strong>Issue Date:</strong> <?php echo e(formatDateTimeValue($order['created_at'])); ?></p>
                    <p><strong>Payment Reference:</strong> <?php echo e($paymentReference); ?></p>
                </div>

                <div class="invoice-box">
                    <p class="invoice-box-label">Payment Details</p>
                    <p><strong>Payment Method:</strong> <?php echo e($order['payment_method']); ?></p>
                    <p><strong>Order status:</strong> <?php echo e($order['status']); ?></p>
                    <p><strong>Subtotal:</strong> <?php echo formatPrice($order['total_amount'] - $order['shipping_fee']); ?></p>
                    <p><strong>Shipping Fee:</strong> <?php echo formatPrice($order['shipping_fee']); ?></p>
                    <p><strong>Order total:</strong> <?php echo formatPrice($order['total_amount']); ?></p>
                </div>
            </div>

            <div class="simple-table-wrap invoice-table-wrap">
                <table class="simple-table invoice-table-real">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Description</th>
                            <th>Unit Price</th>
                            <th>Quantity</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $rowNumber = 1; ?>
                        <?php foreach ($orderItems as $item): ?>
                            <tr>
                                <td><?php echo $rowNumber; ?></td>
                                <td><?php echo e($item['item_name']); ?></td>
                                <td><?php echo formatPrice($item['unit_price']); ?></td>
                                <td><?php echo (int) $item['quantity']; ?></td>
                                <td><?php echo formatPrice($item['line_total']); ?></td>
                            </tr>
                            <?php $rowNumber++; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="invoice-summary-row">
                <div class="invoice-box invoice-note-box">
                    <p class="invoice-box-label">Notes</p>
                    <p>- Goods sold are non-returnable after successful payment.</p>
                    <p>- Please keep this e-invoice for warranty and support.</p>
                    <p>- This invoice is generated automatically and does not require a signature.</p>
                </div>

                <div class="invoice-total-card">
                    <div class="invoice-total-line">
                        <span>Subtotal</span>
                        <strong><?php echo formatPrice($subtotal); ?></strong>
                    </div>
                    <div class="invoice-total-line">
                        <span>Shipping Fee</span>
                        <strong><?php echo formatPrice($shippingFee); ?></strong>
                    </div>
                    <div class="invoice-total-line total">
                        <span><?= isPaid($order) ? 'Total paid' : 'Order total' ?></span>
                        <strong><?php echo formatPrice($totalPaid); ?></strong>
                    </div>
                </div>
            </div>

            <div class="invoice-actions">
                <!-- Generate downloadable PDF invoice for the selected order. -->
                <?php if (isPaid($order) && $order['user_id'] == $_SESSION['user_id']): ?>
                    <a class="card-link invoice-link" href="review.php?order_id=<?= $orderId ?>">Review products</a>
                <?php endif; ?>
                <a href="invoice_pdf.php?id=<?php echo (int) $order['id']; ?>" class="card-link invoice-link" target="_blank">Open PDF</a>
                <a href="invoice_pdf.php?id=<?php echo (int) $order['id']; ?>&download=1" class="card-link invoice-link">Download PDF</a>
                <a href="<?php echo e($backLink); ?>" class="card-link invoice-link"><?php echo e($backLabel); ?></a>
                <button type="button" class="inline-btn print-invoice-btn">Print Invoice</button>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php include 'includes/footer.php'; ?>
