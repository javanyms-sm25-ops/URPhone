<?php
function favoriteIds(PDO $pdo): array
{
    if (!isLoggedIn()) {
        return [];
    }
    $q = $pdo->prepare('SELECT product_id FROM user_favorites WHERE user_id = ? ORDER BY id DESC');
    $q->execute([$_SESSION['user_id']]);
    return $q->fetchAll(PDO::FETCH_COLUMN);
}

function productTile(array $product, bool $saved, bool $wishlist = false): void
{
    $id = $product['id'];
    $now = getNowPrice($product);
    $was = getWasPrice($product);
    $stock = $product['archived_at'] ? 0 : $product['stock'];
    $url = 'product_details.php?id=' . $id;
    $name = $product['title'];
    if (!str_starts_with(strtolower($name), strtolower($product['brand']))) {
        $name = $product['brand'] . ' ' . $name;
    }
    $label = $saved ? 'Remove from wishlist' : 'Add to wishlist';
    ?>
    <article class="phone-tile">
        <a class="tile-link" <?= $product['archived_at'] ? '' : 'href="' . $url . '"' ?>>
            <img loading="lazy" src="<?= e($product['url']) ?>" alt="<?= e($product['title']) ?>">
            <?php if ($was): ?><span class="tile-off">-<?= discountPercent($was,$now) ?>%</span><?php endif; ?>
            <h3><?= e($name) ?></h3>
            <div class="tile-money"><?= formatPrice($now) ?> <?php if ($was): ?><del><?= formatPrice($was) ?></del><?php endif; ?></div>
            <div class="tile-meta">
                <?php if (!empty($product['review_count'])): ?><?= icon('Star',14) ?> <?= number_format($product['average_rating'],1) ?> (<?= $product['review_count'] ?>)<?php endif; ?>
                <?php if (!$stock): ?><b>Unavailable</b>
                <?php elseif ($stock < 5): ?><b>Only <?= $stock ?> left</b>
                <?php elseif (!empty($product['sold'])): ?><span><?= $product['sold'] ?> sold</span>
                <?php else: ?><span>In stock</span><?php endif; ?>
            </div>
        </a>
        <form class="tile-heart" action="wishlist.php" method="post">
            <?= csrfField() ?>
            <input type="hidden" name="product_id" value="<?= $id ?>">
            <input type="hidden" name="redirect" value="<?= $wishlist ? 'list' : 'home' ?>">
            <input type="hidden" name="filters" value="<?= e(http_build_query($_GET)) ?>">
            <button class="<?= $saved ? 'saved' : '' ?>" name="action" value="<?= $saved ? 'remove' : 'add' ?>" aria-label="<?= $label ?>" title="<?= $label ?>"><?= icon('Heart',19) ?></button>
        </form>
        <form class="tile-cart" action="cart.php" method="post">
            <?= csrfField() ?>
            <input type="hidden" name="product_id" value="<?= $id ?>">
            <button name="action" value="add" title="Add to cart" aria-label="Add <?= e($name) ?> to cart" <?= $stock ? '' : 'disabled' ?>><?= icon('ShoppingCart',18) ?></button>
        </form>
    </article>
    <?php
}
