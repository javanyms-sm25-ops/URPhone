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
$matchingProducts = array_filter($all, function ($p) use ($keyword,$min,$max,$inStock,$deals) {
    $price = getNowPrice($p);
    return (!$inStock || $p['stock'] > 0) && (!$deals || getWasPrice($p))
        && ($min === null || $price >= $min) && ($max === null || $price <= $max)
        && ($keyword === '' || mb_stripos(implode(' ', [$p['brand'], $p['title'], $p['description'], $p['storage'], $p['color']]), $keyword) !== false);
});
$products = $selectedBrand === 'all' ? $matchingProducts
    : array_filter($matchingProducts, fn($p) => $p['brand'] === $selectedBrand);
usort($products, fn($a,$b) => (match ($sort) {
    'low' => getNowPrice($a) <=> getNowPrice($b),
    'high' => getNowPrice($b) <=> getNowPrice($a),
    'sales' => $b['sold'] <=> $a['sold'],
    'rating' => $b['average_rating'] <=> $a['average_rating'],
    'new' => $b['id'] <=> $a['id'],
    default => ($b['stock'] > 0) <=> ($a['stock'] > 0),
}) ?: $a['id'] <=> $b['id']);
header('Vary: X-URPhone-Search');
$searchMode = $_SERVER['HTTP_X_URPHONE_SEARCH'] ?? '';
if ($searchMode === 'suggestions') {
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

$brandOptions = ['all' => 'All brands'] + array_column($brands, 'brand', 'brand');
$brandCounts = array_count_values(array_column($matchingProducts, 'brand'));
$brandCounts['all'] = count($matchingProducts);
$sortOptions = [
    'featured' => 'Featured',
    'sales' => 'Top sales',
    'rating' => 'Top rated',
    'new' => 'Latest',
    'low' => 'Price: Low to high',
    'high' => 'Price: High to low',
];
$saved = favoriteIds($pdo);
$pageTitle = ($keyword ?: 'Phone store') . ' | URPhone';
$catalogTitle = $home ? 'Discover phones' : (
    $keyword !== '' ? "Results for \u{201C}$keyword\u{201D}"
        : ($selectedBrand === 'all' ? ($deals ? 'Phone deals' : 'All phones') : $selectedBrand)
);
$catalogSummary = count($products) . ' models';
if ($home && $all) {
    $catalogSummary .= ' ' . "\u{00B7}" . ' From ' . formatPrice(min(array_map('getNowPrice', $all)));
}
if ($searchMode === 'catalog') {
    header('Content-Type: text/html; charset=UTF-8');
    require 'includes/catalog.php';
    exit;
}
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
            <h1><?= e($catalogTitle) ?></h1>
            <span data-catalog-summary><?= e($catalogSummary) ?></span>
        </div>
        <form class="shop-tools catalog-filters" method="get" data-live-catalog>
            <input type="hidden" name="search" value="<?= e($keyword) ?>">
            <select name="brand" aria-label="Brand">
                <?php foreach ($brandOptions as $brand => $label): ?>
                    <option value="<?= e($brand) ?>" <?= $selectedBrand === (string) $brand ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <div class="catalog-picker" data-catalog-picker="brand" hidden>
                <button type="button" class="catalog-picker-trigger" popovertarget="brand-menu">
                    <?= icon('SlidersHorizontal', 17) ?>
                    <span><?= e($brandOptions[$selectedBrand] ?? $brandOptions['all']) ?></span>
                    <?= icon('ChevronDown', 16) ?>
                </button>
                <div id="brand-menu" class="catalog-picker-menu" popover="auto" role="group" aria-label="Filter by brand">
                    <div class="brand-picker-search">
                        <?= icon('Search', 16) ?>
                        <input type="search" placeholder="Search brands" aria-label="Search brands" autocomplete="off" autofocus>
                    </div>
                    <div class="catalog-picker-options">
                        <?php foreach ($brandOptions as $brand => $label): ?>
                            <button type="button" class="catalog-picker-option" value="<?= e($brand) ?>" aria-pressed="false">
                                <span class="catalog-picker-label"><?= e($label) ?></span>
                                <span class="brand-picker-count"><?= $brandCounts[$brand] ?? 0 ?></span>
                                <?= icon('Check', 16) ?>
                            </button>
                        <?php endforeach; ?>
                        <p class="brand-picker-empty" role="status" hidden>No brands found</p>
                    </div>
                </div>
            </div>
            <select name="sort" aria-label="Sort by">
                <?php foreach ($sortOptions as $key => $label): ?>
                    <option value="<?= $key ?>" <?= $key === $sort ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
            <div class="catalog-picker" data-catalog-picker="sort" hidden>
                <button type="button" class="catalog-picker-trigger" popovertarget="sort-menu">
                    <?= icon('SlidersHorizontal', 17) ?>
                    <span><?= e($sortOptions[$sort] ?? $sortOptions['featured']) ?></span>
                    <?= icon('ChevronDown', 16) ?>
                </button>
                <div id="sort-menu" class="catalog-picker-menu" popover="auto" role="group" aria-label="Sort by">
                    <div class="catalog-picker-options">
                        <?php foreach ($sortOptions as $key => $label): ?>
                            <button type="button" class="catalog-picker-option" value="<?= $key ?>" aria-pressed="false">
                                <span class="catalog-picker-label"><?= $label ?></span>
                                <?= icon('Check', 16) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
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
        <p class="search-status" data-catalog-status role="status"></p>
        <?php require 'includes/catalog.php'; ?>
    </section>
</main>
<?php include 'includes/footer.php'; ?>
