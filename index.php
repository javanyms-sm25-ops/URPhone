<?php
require_once 'includes/app.php';
require_once 'includes/tiles.php';

$keyword = trim($_GET['search'] ?? '');
$selectedBrand = trim($_GET['brand'] ?? 'all');
$min = is_numeric($_GET['min_price'] ?? '') ? max(0,(float) $_GET['min_price']) : null;
$max = is_numeric($_GET['max_price'] ?? '') ? max(0,(float) $_GET['max_price']) : null;
$sort = $_GET['sort'] ?? 'featured';
$deals = isset($_GET['deals']);
$inStock = isset($_GET['stock']);
$home = $keyword === '' && $selectedBrand === 'all' && $min === null && $max === null && !$deals && !$inStock && $sort === 'featured';
$all = getCatalogProducts($pdo);
$brands = [];
$promos = [];
foreach ($all as $p) {
    $brands[$p['brand']] ??= $p;
    if ($p['stock'] && getWasPrice($p)) {
        $promos[$p['title']] = $p;
    }
}
$air = $promos['iPhone Air'] ?? null;
unset($promos['iPhone Air']);
$promos = array_values($promos);
usort($promos, fn($a,$b) => ($b['discount_price'] - $b['current_price']) <=> ($a['discount_price'] - $a['current_price']));
$products = array_filter($all, function ($p) use ($selectedBrand,$keyword,$min,$max,$inStock,$deals) {
    $price = getNowPrice($p);
    return ($selectedBrand === 'all' || $p['brand'] === $selectedBrand)
        && (!$inStock || $p['stock'] > 0) && (!$deals || getWasPrice($p))
        && ($min === null || $price >= $min) && ($max === null || $price <= $max)
        && ($keyword === '' || mb_stripos(implode(' ', [$p['brand'], $p['title'], $p['description'], $p['storage'], $p['color']]), $keyword) !== false);
});
usort($products, fn($a,$b) => (match ($sort) {
    'low' => getNowPrice($a) <=> getNowPrice($b),
    'high' => getNowPrice($b) <=> getNowPrice($a),
    'sales' => $b['sold'] <=> $a['sold'],
    'rating' => $b['average_rating'] <=> $a['average_rating'],
    'new' => $b['id'] <=> $a['id'],
    default => ($b['stock'] > 0) <=> ($a['stock'] > 0),
}) ?: $a['id'] <=> $b['id']);
if (($_SERVER['HTTP_X_URPHONE_SEARCH'] ?? '') === 'suggestions') {
    if (!isAdmin()) {
        http_response_code(403);
        exit;
    }
    // The search form may be on a page inside admin/ or a subdirectory installation.
    $shop = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/';
    ?>
    <div id="phone-matches" class="phone-matches" aria-live="polite">
        <?php foreach (array_slice($products, 0, 5) as $phone): ?>
            <a href="<?= e($shop) ?>product_details.php?id=<?= (int) $phone['id'] ?>">
                <img src="<?= e(str_starts_with($phone['url'], 'assets/') ? $shop . $phone['url'] : $phone['url']) ?>" alt="">
                <span><?= e($phone['title']) ?><small><?= e($phone['brand']) ?> &middot; <?= $phone['stock'] ? 'In stock' : 'Out of stock' ?></small></span>
                <strong><?= formatPrice(getNowPrice($phone)) ?></strong>
            </a>
        <?php endforeach; ?>
        <?php if ($products): ?>
            <a class="all-matches" href="<?= e($shop) ?>index.php?search=<?= urlencode($keyword) ?>">View all results (<?= count($products) ?>)</a>
        <?php else: ?>
            <p>No matching phones.</p>
        <?php endif; ?>
    </div>
    <?php
    exit;
}

$saved = favoriteIds($pdo);
$pageTitle = ($keyword ?: 'Phone store') . ' | URPhone';
include 'includes/header.php';
?>
<main class="container marketplace">
    <?php if ($home && $air): ?>
    <section class="promotions <?= count($promos) < 2 ? 'solo' : '' ?>" aria-label="Featured offers">
        <a class="main-offer" href="product_details.php?id=<?= $air['id'] ?>">
            <img src="assets/images/showcase/banner-neo.jpg" alt="Introducing iPhone Air">
        </a>
        <?php if (count($promos) >= 2): ?>
        <div class="side-offers">
            <?php foreach (array_slice($promos,0,2) as $deal): ?>
            <a href="product_details.php?id=<?= $deal['id'] ?>">
                <div>
                    <small>Save <?= formatPrice(getWasPrice($deal) - getNowPrice($deal)) ?></small>
                    <h2><?= e(str_starts_with(strtolower($deal['title']),strtolower($deal['brand'])) ? $deal['title'] : $deal['brand'] . ' ' . $deal['title']) ?></h2>
                    <strong><?= formatPrice(getNowPrice($deal)) ?> <?= icon('ChevronRight',17) ?></strong>
                </div>
                <img src="<?= e($deal['url']) ?>" alt="">
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>
    <?php endif; ?>
    <?php if ($home && $brands): ?>
    <nav class="brand-shelf" aria-label="Shop by brand">
        <?php foreach ($brands as $brand => $model): ?>
            <a href="?brand=<?= urlencode($brand) ?>"><img src="<?= e($model['url']) ?>" alt=""><?= e($brand) ?></a>
        <?php endforeach; ?>
    </nav>
    <?php endif; ?>
    <section id="catalog">
        <div class="row-head catalog-title">
            <h1><?= $home ? 'Discover phones' : ($keyword !== '' ? 'Results for &ldquo;' . e($keyword) . '&rdquo;' : e($selectedBrand === 'all' ? ($deals ? 'Phone deals' : 'All phones') : $selectedBrand)) ?></h1>
            <span><?= count($products) ?> models<?php if ($home && $all): ?> &middot; From <?= formatPrice(min(array_map('getNowPrice',$all))) ?><?php endif; ?></span>
        </div>
        <form class="shop-tools catalog-filters" method="get">
            <input type="hidden" name="search" value="<?= e($keyword) ?>">
            <select name="brand" aria-label="Brand">
                <option value="all">All brands</option>
                <?php foreach ($brands as $brand => $model): ?>
                    <option <?= $selectedBrand === (string) $brand ? 'selected' : '' ?>><?= e($brand) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="sort" aria-label="Sort by">
                <?php foreach (['featured'=>'Featured','sales'=>'Top sales','rating'=>'Top rated','new'=>'Latest','low'=>'Price: Low to high','high'=>'Price: High to low'] as $key => $label): ?>
                <option value="<?= $key ?>" <?= $key === $sort ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
            <label class="price-field">
                <span aria-hidden="true">RM</span>
                <input type="number" aria-label="Minimum price (RM)" name="min_price" value="<?= e($min) ?>" step="0.01" min="0" placeholder="Min">
            </label>
            <label class="price-field">
                <span aria-hidden="true">RM</span>
                <input type="number" aria-label="Maximum price (RM)" name="max_price" value="<?= e($max) ?>" step="0.01" min="0" placeholder="Max">
            </label>
            <label><input type="checkbox" name="deals" <?= $deals ? 'checked' : '' ?>> On sale</label>
            <label><input type="checkbox" name="stock" <?= $inStock ? 'checked' : '' ?>> In stock</label>
            <button class="primary-btn"><?= icon('SlidersHorizontal',16) ?> Apply</button>
            <a href="index.php#catalog">Reset</a>
        </form>
        <div class="phone-grid">
            <?php foreach ($products as $phone) { productTile($phone, in_array($phone['id'], $saved, true)); } ?>
        </div>
        <?php if (!$products): ?>
            <div class="empty-card">
                <?php if ($min !== null && $max !== null && $min > $max): ?>
                    <h2 data-toast="warning" data-summary="Check your price range.">Minimum price exceeds maximum price.</h2>
                <?php else: ?>
                    <h2>No matching phones</h2>
                <?php endif; ?>
                <a href="index.php#catalog">View all phones</a>
            </div>
        <?php endif; ?>
    </section>
</main>
<?php include 'includes/footer.php'; ?>
