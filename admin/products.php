<?php
require_once '../includes/app.php';
require_once '../includes/auth.php';
require_admin();

function previewPath(string $path): string
{
    return str_starts_with($path, 'assets/') ? '../' . $path : $path;
}

function productListUrl(int $editId = 0): string
{
    $params = array_intersect_key($_GET, ['search' => true, 'low' => true, 'archive' => true]);
    if ($editId) {
        $params['edit'] = $editId;
    }
    return 'products.php' . ($params ? '?' . http_build_query($params) : '');
}

function productSnapshot(array $product, array $photos): string
{
    return hash('sha256', serialize([$product, $photos]));
}

function productPhotoUrls(array $product, array $photos): array
{
    return $product ? [$product['url'], ...array_column($photos, 'url')] : [];
}

function productPhotos(array $existing): array
{
    $urls = $_POST['image_urls'] ?? [];
    $files = $_FILES['product_photos'] ?? [];
    $result = [];
    $errors = $files['error'] ?? [];
    if (!is_array($urls) || !is_array($errors) || array_filter($errors, fn($codes) => !is_array($codes))) {
        throw new DomainException('Invalid gallery submission.');
    }
    foreach ($urls as $slot => $url) {
        if (isset($_POST['remove_photo'][$slot])) {
            continue;
        }
        $uploaded = [];
        foreach ($files['error'][$slot] ?? [] as $i => $code) {
            if ($code === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $name = $code === UPLOAD_ERR_OK ? uploadImageFromFile($files['tmp_name'][$slot][$i],
                $files['name'][$slot][$i], __DIR__ . '/../assets/uploads/products', 'phone') : '';
            if (!$name) {
                throw new DomainException('Choose a JPEG, PNG or WebP file within the upload limit.');
            }
            $uploaded[] = 'assets/uploads/products/' . $name;
        }
        if ($uploaded) {
            array_push($result, ...$uploaded);
        } elseif (trim($url) !== '') {
            $url = trim($url);
            $local = str_starts_with($url, 'assets/') && !str_contains($url, '..') && !str_contains($url, '\\')
                && preg_match('/\.(jpe?g|png|webp|gif)$/iD', $url) && is_file(__DIR__ . '/../' . $url);
            $remote = preg_match('#^https?://#i', $url) && filter_var($url, FILTER_VALIDATE_URL);
            if (strlen($url) > 255 || (!$local && !$remote && !in_array($url, $existing, true))) {
                throw new DomainException('Choose an existing image in assets/ or a valid image URL.');
            }
            $result[] = $url;
        } elseif (isset($existing[$slot])) {
            throw new DomainException('Replace the photo or select Remove.');
        }
    }
    if (!$result || array_diff_key($existing, $urls)) {
        throw new DomainException('Keep at least one photo and submit the complete gallery.');
    }
    return $result;
}

$fields = [
    'brand' => ['Brand',50], 'title' => ['Model',255], 'discount_price' => ['Regular price (RM)',11],
    'current_price' => ['Sale price (RM, optional)',11], 'stock' => ['Stock',9],
    'color' => ['Colour',100], 'storage' => ['Storage',50], 'ram' => ['RAM',50],
    'display_size' => ['Display',100], 'processor' => ['Processor',255], 'rear_camera' => ['Rear camera',255],
    'front_camera' => ['Front camera',255], 'battery' => ['Battery',100], 'operating_system' => ['Operating system',100],
    'connectivity' => ['Connectivity',100], 'description' => ['Description',15000],
];
$basePath = '../';
$pageTitle = 'Products | URPhone';
$id = (int) ($_GET['edit'] ?? 0);
$editing = $id > 0;
$search = trim($_GET['search'] ?? '');
$archived = isset($_GET['archive']);
$error = '';
$product = [];
$photos = [];
if ($editing) {
    $q = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $q->execute([$id]);
    $product = $q->fetch();
    if (!$product) {
        setFlashMessage('error', 'Product not found.');
        redirect(productListUrl());
    }
    $photos = getProductImages($pdo, $id);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['form_action'] ?? '';
    if (in_array($action, ['archive','restore'], true)) {
        $sql = $action === 'archive' ? 'NOW()' : 'NULL';
        $pdo->prepare("UPDATE products SET archived_at = $sql WHERE id = ?")->execute([(int) $_POST['product_id']]);
        setFlashMessage('success', $action === 'archive' ? 'Product archived.' : 'Product restored.');
        redirect(productListUrl());
    }
    try {
        $version = productSnapshot($product, $photos);
        $validAction = $editing
            ? $action === 'save'
            : $action === 'create' || (isset($_GET['new']) && $action === 'save');
        if (!$validAction || ($_POST['version'] ?? '') !== $version) {
            throw new DomainException('Product changed. Reload before editing.');
        }
        $values = [];
        foreach ($fields as $key => [$label,$length]) {
            $values[$key] = trim($_POST[$key] ?? '');
            if (mb_strlen($values[$key]) > $length) {
                throw new DomainException("$label exceeds $length characters.");
            }
        }
        $money = '/^[0-9]{1,8}(?:\.[0-9]{1,2})?$/D';
        $regular = $values['discount_price'];
        $sale = $values['current_price'] = $values['current_price'] === '' ? '0' : $values['current_price'];
        if (!$values['brand'] || !$values['title'] || !ctype_digit($values['stock'])) {
            throw new DomainException('Enter a brand, model and non-negative whole stock quantity.');
        }
        if (!preg_match($money, $regular) || !preg_match($money, $sale) || $regular <= 0 || $sale > $regular) {
            throw new DomainException('Enter a positive regular price. Sale price cannot exceed regular price.');
        }
        $images = productPhotos(productPhotoUrls($product, $photos));
        $values['url'] = array_shift($images);
        $pdo->beginTransaction();
        if ($editing) {
            $q = $pdo->prepare('SELECT * FROM products WHERE id = ? FOR UPDATE');
            $q->execute([$id]);
            $locked = $q->fetch();
            if (!$locked || productSnapshot($locked, getProductImages($pdo, $id)) !== $version) {
                throw new DomainException('Stock or product changed. Reload before editing.');
            }
            $set = implode(' = ?, ', array_keys($values)) . ' = ?';
            $pdo->prepare("UPDATE products SET $set WHERE id = ?")->execute([...array_values($values), $id]);
        } else {
            $columns = implode(', ', array_keys($values));
            $bind = implode(',', array_fill(0,count($values),'?'));
            $pdo->prepare("INSERT INTO products ($columns) VALUES ($bind)")->execute(array_values($values));
            $id = (int) $pdo->lastInsertId();
        }
        // Keep photo records intact when only product metadata changed.
        foreach ($photos as $photo) {
            if (!in_array($photo['url'], $images, true)) {
                $pdo->prepare('DELETE FROM product_images WHERE id = ? AND product_id = ?')->execute([$photo['id'], $id]);
            }
        }
        $byUrl = array_column($photos, 'id', 'url');
        foreach (array_unique($images) as $pos => $url) {
            if (isset($byUrl[$url])) {
                $pdo->prepare('UPDATE product_images SET sort_order = ? WHERE id = ? AND product_id = ?')
                    ->execute([$pos, $byUrl[$url], $id]);
            } else {
                $pdo->prepare('INSERT INTO product_images (product_id, url, sort_order) VALUES (?,?,?)')->execute([$id, $url, $pos]);
            }
        }
        $pdo->commit();
        setFlashMessage('success', "Product #$id saved.");
        redirect($editing ? productListUrl() : 'products.php');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $e instanceof DomainException ? $e->getMessage() : 'Product not saved. Check all fields and try again.';
    }
}

if ($editing && ($_SERVER['HTTP_X_URPHONE_DIALOG'] ?? '') === 'edit') {
    require_once '../includes/icons.php';
    renderProductDialog($fields, $product, $photos, $error);
    exit;
}

$where = $archived ? 'archived_at IS NOT NULL' : 'archived_at IS NULL';
if (isset($_GET['low'])) {
    $where .= ' AND stock < 5';
}
$q = $pdo->prepare("SELECT * FROM products WHERE $where AND (id LIKE ? OR title LIKE ? OR brand LIKE ? OR description LIKE ?) ORDER BY id");
$q->execute(array_fill(0,4,"%$search%"));
$products = $q->fetchAll();
$gallery = [];
foreach ($pdo->query('SELECT product_id,url FROM product_images ORDER BY sort_order,id') as $row) {
    $gallery[$row['product_id']][] = $row['url'];
}
if (($_SERVER['HTTP_X_URPHONE_SEARCH'] ?? '') === 'results') {
    require_once '../includes/icons.php';
    renderProductResults($products, $gallery, $archived);
    exit;
}
include '../includes/header.php';
?>
<main class="page-shell container">
    <div class="row-head">
        <h1 class="page-title"><?= $archived ? 'Archived products' : 'Products' ?> (<span data-search-count><?= count($products) ?></span>)</h1>
        <button type="button" class="primary-btn" commandfor="add-product" command="show-modal" aria-haspopup="dialog">
            <?= icon('Plus',18) ?> Add product
        </button>
    </div>
    <form class="shop-tools" method="get" data-live-search>
        <?php if ($archived): ?><input type="hidden" name="archive" value="1"><?php endif; ?>
        <input type="search" name="search" aria-label="Search products" aria-controls="search-results" placeholder="ID, brand, model or description" value="<?= e($search) ?>">
        <label><input type="checkbox" name="low" <?= isset($_GET['low']) ? 'checked' : '' ?>> Low stock</label>
        <button class="primary-btn">Search</button><a data-clear-search href="<?= $archived ? '?archive=1' : 'products.php' ?>">Clear</a>
        <a href="<?= $archived ? 'products.php' : '?archive=1' ?>"><?= $archived ? 'Current products' : 'Archived products' ?></a>
    </form>
    <p class="search-status" role="status"></p>
    <?php renderProductResults($products, $gallery, $archived); ?>

    <?php
    renderProductDialog($fields, [], [], $editing ? '' : $error);
    if ($editing) {
        renderProductDialog($fields, $product, $photos, $error);
    }
    ?>
</main>
<?php
include '../includes/photo_preview.php';
include '../includes/footer.php';

function renderProductDialog(array $fields, array $product, array $photos, string $error): void
{
    $id = (int) ($product['id'] ?? 0);
    $editing = $id > 0;
    $dialog = $editing ? 'edit-product' : 'add-product';
    $form = $editing ? 'edit-product-form' : 'product-form';
    $values = $product;
    if ($editing && !getWasPrice($product)) {
        $values['discount_price'] = getNowPrice($product);
        $values['current_price'] = '';
    }
    $version = productSnapshot($product, $photos);
    $urls = productPhotoUrls($product, $photos);
    $photoInputs = $urls;
    if ($error) {
        // Keep the submitted version with the draft, never the newer database version.
        $values = $_POST + $values;
        $version = $_POST['version'] ?? $version;
        if (is_array($_POST['image_urls'] ?? null)) {
            $photoInputs = array_values($_POST['image_urls']) + $urls;
        }
    }
    $autoOpen = $editing || $error !== '' || (isset($_GET['new']) && !isset($_GET['edit']));
    ?>
    <dialog id="<?= $dialog ?>" class="product-dialog" aria-labelledby="<?= $dialog ?>-title" <?= $autoOpen ? 'data-open' : '' ?>>
        <div class="row-head">
            <h2 id="<?= $dialog ?>-title"><?= $editing ? "Edit product #$id" : 'Add product' ?></h2>
            <button type="button" class="dialog-close" commandfor="<?= $dialog ?>" command="close" aria-label="Close" title="Close">
                <?= icon('X', 20) ?>
            </button>
        </div>
        <?php if ($error): ?><p class="auth-feedback error" role="alert" data-toast="error"><?= e($error) ?></p><?php endif; ?>
        <form id="<?= $form ?>" method="post" enctype="multipart/form-data" class="edit-phone"
              <?php if ($editing): ?>action="<?= e(productListUrl($id)) ?>"<?php endif; ?>>
            <?= csrfField() ?>
            <input type="hidden" name="version" value="<?= e($version) ?>">
            <input type="hidden" name="form_action" value="<?= $editing ? 'save' : 'create' ?>">
            <?php foreach ($fields as $key => [$label,$length]): ?>
                <label><?= e($label) ?>
                    <?php if ($key === 'description'): ?>
                        <textarea name="description" rows="3" maxlength="<?= $length ?>"><?= e($values[$key] ?? '') ?></textarea>
                    <?php else: ?>
                        <input name="<?= $key ?>" maxlength="<?= $length ?>" value="<?= e($values[$key] ?? '') ?>"
                            <?= $key === 'brand' ? 'autofocus' : '' ?>
                            <?= in_array($key,['stock','brand','title','discount_price']) ? 'required' : '' ?>
                            <?= $key === 'stock' ? 'type="number" min="0"' : (str_contains($key,'price') ? 'type="number" min="0" step="0.01"' : '') ?>>
                    <?php endif; ?>
                </label>
            <?php endforeach; ?>
            <div class="photo-editor">
                <div class="row-head"><h2>Product photos</h2><button type="button" id="<?= $editing ? 'edit-image-btn' : 'add-image-btn' ?>" data-add-image class="action-btn"><?= icon('Plus',16) ?> Add image</button></div>
                <p>First photo is the cover. JPEG, PNG or WebP, up to 5 MB per file. Uploads replace the URL.</p>
                <div data-photo-slots data-gallery>
                <?php foreach (($photoInputs ?: ['']) as $slot => $url): ?>
                    <div class="photo-slot">
                        <?php if (!empty($urls[$slot])): ?>
                            <button type="button" data-preview aria-haspopup="dialog" title="View photo">
                                <img src="<?= e(previewPath($urls[$slot])) ?>" alt="<?= e($product['title']) ?>">
                            </button>
                        <?php endif; ?>
                        <input aria-label="Photo URL" name="image_urls[<?= $slot ?>]" value="<?= e($url) ?>" placeholder="Image URL">
                        <input aria-label="Upload photos" type="file" name="product_photos[<?= $slot ?>][]" accept="image/jpeg,image/png,image/webp" multiple>
                        <label><input type="checkbox" name="remove_photo[<?= $slot ?>]" <?= $error && isset($_POST['remove_photo'][$slot]) ? 'checked' : '' ?>> Remove</label>
                    </div>
                <?php endforeach; ?>
                </div>
            </div>
        </form>
        <div class="dialog-actions">
            <button type="button" class="secondary-btn" commandfor="<?= $dialog ?>" command="close">Cancel</button>
            <button type="submit" form="<?= $form ?>" class="primary-btn"><?= $editing ? 'Update product' : 'Add product' ?></button>
        </div>
    </dialog>
    <?php
}

function renderProductResults(array $products, array $gallery, bool $archived): void
{
    ?>
    <div id="search-results" data-count="<?= count($products) ?>">
        <?php if (!$products): ?><p>No products found.</p><?php endif; ?>
        <?php foreach ($products as $p): ?>
            <div class="stock-row">
                <span>#<?= $p['id'] ?></span>
                <div class="thumbs" data-gallery>
                    <?php foreach ([$p['url'], ...($gallery[$p['id']] ?? [])] as $url): ?>
                        <a data-preview aria-haspopup="dialog" title="View photo" href="<?= e(previewPath($url)) ?>" target="_blank" rel="noopener"><img loading="lazy" alt="<?= e($p['title']) ?>" src="<?= e(previewPath($url)) ?>"></a>
                    <?php endforeach; ?>
                </div>
                <div><strong><?= e($p['title']) ?></strong><p><?= e($p['brand']) ?> &middot; <?= e($p['storage']) ?></p></div>
                <span><?= formatPrice(getNowPrice($p)) ?></span>
                <span class="<?= $p['stock'] < 5 ? 'low' : '' ?>"><?= $p['stock'] < 5 ? icon('CircleAlert',16) : '' ?> Stock: <?= $p['stock'] ?></span>
                <form method="post" class="user-actions">
                    <?= csrfField() ?>
                    <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                    <a href="<?= e(productListUrl($p['id'])) ?>" data-edit-product aria-haspopup="dialog"><?= icon('Pencil',15) ?> Edit</a>
                    <button class="text-btn" name="form_action" value="<?= $archived ? 'restore' : 'archive' ?>" data-confirm="<?= $archived ? 'Restore' : 'Archive' ?> this product?"><?= $archived ? 'Restore' : 'Archive' ?></button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
    <?php
}
