<?php
require_once 'includes/app.php';

if (!isLoggedIn()) {
    setFlashMessage('error', 'Please sign in to review your purchase.');
    redirect('login.php');
}

$orderId = (int) ($_GET['order_id'] ?? $_POST['order_id'] ?? 0);
if ($orderId <= 0) {
    setFlashMessage('error', 'Invalid order selected for review.');
    redirect('order_history.php');
}

$orderStmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
$orderStmt->execute([$orderId, $_SESSION['user_id']]);
$order = $orderStmt->fetch(PDO::FETCH_ASSOC);

if (!$order || !isPaid($order)) {
    setFlashMessage('error', 'Reviews are available only for your paid orders.');
    redirect('order_history.php');
}

$itemStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$itemStmt->execute([$orderId]);
$orderItems = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_review') {
    $productId = (int) ($_POST['product_id'] ?? 0);
    $rating = filter_var($_POST['rating'] ?? 0, FILTER_VALIDATE_INT);
    $title = trim($_POST['title'] ?? '');
    $reviewText = trim($_POST['review_text'] ?? '');

    $validProduct = false;
    foreach ($orderItems as $item) {
        if ((int) $item['product_id'] === $productId) {
            $validProduct = true;
            break;
        }
    }

    if (!$validProduct) {
        setFlashMessage('error', 'Invalid product selected for review.');
        redirect('review.php?order_id=' . $orderId);
    }

    if ($rating < 1 || $rating > 5) {
        setFlashMessage('error', 'Please select a valid rating.');
        redirect('review.php?order_id=' . $orderId);
    }

    if (addProductReview($pdo, $productId, $_SESSION['user_id'], $rating, $title ?: null, $reviewText, $orderId)) {
        setFlashMessage('success', 'Thank you! Your review has been submitted.');
        redirect('review.php?order_id=' . $orderId);
    }

    setFlashMessage('error', 'Failed to submit review. Please try again.');
    redirect('review.php?order_id=' . $orderId);
}

$submittedReviews = [];
foreach ($orderItems as $item) {
    $submittedReviews[(int) $item['product_id']] = getUserReviewForProductOrder($pdo, $item['product_id'], $_SESSION['user_id'], $orderId);
}

$pageTitle = 'Review your purchase | URPhone';
$bodyClass = 'catalog-body';
$basePath = '';

include 'includes/header.php';
?>

<main class="page-shell container review-page">
    <section class="panel-card">
        <p class="eyebrow">Post-purchase review</p>
        <h1 class="page-title">Tell us about your purchase</h1>
        <p class="hero-copy"><a href="order_history.php">Back to my orders</a></p>

        <div class="review-order-summary">
            <p><strong>Order #<?php echo e($order['id']); ?></strong></p>
            <p>Order date: <?php echo e(date('M j, Y', strtotime($order['created_at'] ?? $order['updated_at'] ?? ''))); ?></p>
        </div>

        <?php if (empty($orderItems)): ?>
            <div class="auth-feedback error" data-toast="error" data-summary="Review unavailable.">No products found in this order.</div>
        <?php endif; ?>

        <div class="review-list">
            <?php foreach ($orderItems as $item): ?>
                <?php $productId = (int) $item['product_id']; ?>
                <div class="review-card">
                    <div class="review-header">
                        <div>
                            <h3><?php echo e($item['item_name']); ?></h3>
                            <p class="review-meta">Quantity: <?php echo (int) $item['quantity']; ?></p>
                        </div>
                    </div>

                        <form action="review.php?order_id=<?php echo $orderId; ?>" method="post" class="form-stack">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="add_review">
                            <input type="hidden" name="order_id" value="<?php echo $orderId; ?>">
                            <input type="hidden" name="product_id" value="<?php echo $productId; ?>">

                            <div class="form-field">
                                <label>Rating</label>
                                <div class="rating-input">
                                    <?php for ($i = 5; $i >= 1; $i--): ?>
                                        <input type="radio" id="review-star-<?php echo $productId; ?>-<?php echo $i; ?>" name="rating" value="<?= $i ?>" aria-label="<?= $i ?> stars" <?= ($submittedReviews[$productId]['rating'] ?? 0) == $i ? 'checked' : '' ?> required>
                                        <label for="review-star-<?php echo $productId; ?>-<?php echo $i; ?>"></label>
                                    <?php endfor; ?>
                                </div>
                            </div>

                            <div class="form-field">
                                <label for="review_title_<?php echo $productId; ?>">Review Title (Optional)</label>
                                <input type="text" id="review_title_<?php echo $productId; ?>" name="title" value="<?= e($submittedReviews[$productId]['title'] ?? '') ?>" maxlength="100" placeholder="Summarize your experience">
                            </div>

                            <div class="form-field">
                                <label for="review_text_<?php echo $productId; ?>">Your review (optional)</label>
                                <textarea id="review_text_<?php echo $productId; ?>" name="review_text" rows="4" placeholder="Share your thoughts about this product..." maxlength="5000"><?= e($submittedReviews[$productId]['content'] ?? '') ?></textarea>
                            </div>

                            <button type="submit" class="primary-btn"><?= $submittedReviews[$productId] ? 'Update review' : 'Submit review' ?></button>
                        </form>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</main>

<?php include 'includes/footer.php'; ?>

