<?php
require_once 'includes/app.php';
require_once 'includes/tiles.php';

if (!isLoggedIn()) {
    $_SESSION['next'] = 'wishlist.php';
    setFlashMessage('error', 'Please sign in to manage your wishlist.');
    redirect('login.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['product_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($action === 'add' && findCatalogProductById($pdo, $id)) {
        $pdo->prepare('INSERT INTO user_favorites (user_id, product_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE id = id')
            ->execute([$_SESSION['user_id'], $id]);
        setFlashMessage('success', 'Added to your wishlist.');
    } elseif ($action === 'remove') {
        $pdo->prepare('DELETE FROM user_favorites WHERE user_id = ? AND product_id = ?')->execute([$_SESSION['user_id'], $id]);
        setFlashMessage('success', 'Removed from your wishlist.');
    } else {
        setFlashMessage('error', 'Product unavailable.');
    }
    parse_str($_POST['filters'] ?? '', $filters);
    redirect(match ($_POST['redirect'] ?? '') {
        'home' => 'index.php?' . http_build_query($filters) . '#catalog',
        'product' => 'product_details.php?id=' . $id,
        default => 'wishlist.php',
    });
}
$catalog = array_column(getCatalogProducts($pdo), null, 'id');
$query = $pdo->prepare('SELECT p.* FROM user_favorites f JOIN products p ON p.id = f.product_id WHERE f.user_id = ? ORDER BY f.id DESC');
$query->execute([$_SESSION['user_id']]);
$savedItems = $query->fetchAll();
$pageTitle = 'My wishlist | URPhone';
include 'includes/header.php';
?>
<main class="page-shell container wishlist-page">
    <div class="row-head"><h1 class="page-title">My wishlist (<?= count($savedItems) ?>)</h1><a href="index.php#catalog">Continue shopping</a></div>
    <?php if (!$savedItems): ?><p class="panel-card">Your wishlist is empty.</p><?php endif; ?>
    <div class="phone-grid">
        <?php foreach ($savedItems as $item) { productTile($catalog[$item['id']] ?? $item, true, true); } ?>
    </div>
</main>
<?php include 'includes/footer.php'; ?>
