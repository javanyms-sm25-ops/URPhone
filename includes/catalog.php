<?php require_once __DIR__ . '/icons.php'; ?>
<div id="catalog-results" data-title="<?= e($catalogTitle) ?>" data-summary="<?= e($catalogSummary) ?>"
     data-page-title="<?= e($pageTitle) ?>">
    <template data-catalog-counts>
        <?php foreach ($brandOptions as $brand => $label): ?>
            <span data-brand="<?= e($brand) ?>"><?= (int) ($brandCounts[$brand] ?? 0) ?></span>
        <?php endforeach; ?>
    </template>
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
</div>
