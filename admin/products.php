<?php
require_once '../includes/app.php';
require_once '../includes/auth.php';

require_admin();

$error = '';
$success = '';
$editProduct = null;
$brand = '';
$title = '';
$currentPrice = '';
$discountPrice = '';
$description = '';
$stock = '0';
$productImages = [];
$color = '';
$storage = '';
$ram = '';
$displaySize = '';
$processor = '';
$rearCamera = '';
$frontCamera = '';
$battery = '';
$operatingSystem = '';
$connectivity = '';

$search = trim($_GET['search'] ?? '');
// Admin page for adding, editing, and managing product records.
if (!$pdo) {
    $error = 'Database is not connected. Import sql/database.sql first.';
}

if ($pdo && isset($_GET['edit'])) {
    $productId = (int) $_GET['edit'];
    $statement = $pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
    $statement->execute([$productId]);
    $editProduct = $statement->fetch();

    if ($editProduct) {
        $brand = $editProduct['brand'];
        $title = $editProduct['title'];
        $currentPrice = $editProduct['current_price'];
        $discountPrice = $editProduct['discount_price'];
        $description = $editProduct['description'];
        $stock = $editProduct['stock'];
        $color = $editProduct['color'] ?? '';
        $storage = $editProduct['storage'] ?? '';
        $ram = $editProduct['ram'] ?? '';
        $displaySize = $editProduct['display_size'] ?? '';
        $processor = $editProduct['processor'] ?? '';
        $rearCamera = $editProduct['rear_camera'] ?? '';
        $frontCamera = $editProduct['front_camera'] ?? '';
        $battery = $editProduct['battery'] ?? '';
        $operatingSystem = $editProduct['operating_system'] ?? '';
        $connectivity = $editProduct['connectivity'] ?? '';

        // Load product images - main image is in products.url, additional images in product_images
        $productImages = [];
        
        $imagesStmt = $pdo->prepare('SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order ASC');
        $imagesStmt->execute([$productId]);
        $productImages = $imagesStmt->fetchAll(PDO::FETCH_ASSOC);

    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    $formAction = $_POST['form_action'] ?? '';
    $productId = (int) ($_POST['product_id'] ?? 0);
    $brand = trim($_POST['brand'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $currentPrice = trim($_POST['current_price'] ?? '0');
    $discountPrice = trim($_POST['discount_price'] ?? '0');
    $description = trim($_POST['description'] ?? '');
    $stock = trim($_POST['stock'] ?? '0');
    $color = trim($_POST['color'] ?? '');
    $storage = trim($_POST['storage'] ?? '');
    $ram = trim($_POST['ram'] ?? '');
    $displaySize = trim($_POST['display_size'] ?? '');
    $processor = trim($_POST['processor'] ?? '');
    $rearCamera = trim($_POST['rear_camera'] ?? '');
    $frontCamera = trim($_POST['front_camera'] ?? '');
    $battery = trim($_POST['battery'] ?? '');
    $operatingSystem = trim($_POST['operating_system'] ?? '');
    $connectivity = trim($_POST['connectivity'] ?? '');
    $imageUrls = $_POST['image_urls'] ?? [];
    $existingImageIds = $_POST['existing_image_ids'] ?? [];
    $deleteImageIds = $_POST['delete_image_ids'] ?? [];

    if ($formAction === 'delete') {
        // Delete product and its images
        $pdo->prepare('DELETE FROM product_images WHERE product_id = ?')->execute([$productId]);
        $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$productId]);
        $success = 'Product deleted successfully.';
        $editProduct = null;
        // Reset form fields...
    } elseif ($formAction === 'add' || $formAction === 'edit') {
        // Handle deletion of selected existing images first
        if (!empty($deleteImageIds)) {
            $deleteIds = explode(',', $deleteImageIds);
            foreach ($deleteIds as $imageId) {
                $imageId = (int) trim($imageId);
                if ($imageId > 0) {
                    deleteProductImage($pdo, $imageId);
                }
            }
        }

        // Handle file uploads
        $uploadedImagesBySlot = [];
        $uploadErrors = [];
        $fileIndex = 0;
        if (isset($_FILES['product_photos'])) {
            foreach ($_FILES['product_photos']['tmp_name'] as $inputIndex => $tmpNames) {
                // Handle multiple files per input (when multiple attribute is used)
                if (is_array($tmpNames)) {
                    foreach ($tmpNames as $subIndex => $tmpName) {
                        $uploadError = $_FILES['product_photos']['error'][$inputIndex][$subIndex];
                        if ($uploadError !== UPLOAD_ERR_OK && $uploadError !== UPLOAD_ERR_NO_FILE) {
                            switch ($uploadError) {
                                case UPLOAD_ERR_INI_SIZE:
                                case UPLOAD_ERR_FORM_SIZE:
                                    $uploadErrors[] = "Image " . ($fileIndex + 1) . " is too large. Maximum file size is " . ini_get('upload_max_filesize') . ".";
                                    break;
                                case UPLOAD_ERR_PARTIAL:
                                    $uploadErrors[] = "Image " . ($fileIndex + 1) . " was only partially uploaded.";
                                    break;
                                case UPLOAD_ERR_NO_TMP_DIR:
                                    $uploadErrors[] = "Image " . ($fileIndex + 1) . " upload failed: temporary directory missing.";
                                    break;
                                case UPLOAD_ERR_CANT_WRITE:
                                    $uploadErrors[] = "Image " . ($fileIndex + 1) . " upload failed: cannot write to disk.";
                                    break;
                                case UPLOAD_ERR_EXTENSION:
                                    $uploadErrors[] = "Image " . ($fileIndex + 1) . " upload failed: file upload stopped by extension.";
                                    break;
                                default:
                                    $uploadErrors[] = "Image " . ($fileIndex + 1) . " upload failed with error code: " . $uploadError . ".";
                                    break;
                            }
                        } elseif (!empty($tmpName) && $uploadError === UPLOAD_ERR_OK) {
                            $uploadedFile = uploadImageFromFile(
                                $tmpName,
                                $_FILES['product_photos']['name'][$inputIndex][$subIndex],
                                __DIR__ . '/../assets/uploads/products',
                                'product'
                            );

                            if ($uploadedFile !== '') {
                                $uploadedImagesBySlot[$inputIndex][] = 'assets/uploads/products/' . $uploadedFile;
                            } else {
                                $uploadErrors[] = "Image " . ($fileIndex + 1) . " upload failed: invalid file type or upload error. Only JPEG, PNG, and WebP images are allowed.";
                            }
                        }
                        $fileIndex++;
                    }
                } else {
                    // Handle single file per input
                    $uploadError = $_FILES['product_photos']['error'][$inputIndex];
                    if ($uploadError !== UPLOAD_ERR_OK && $uploadError !== UPLOAD_ERR_NO_FILE) {
                        switch ($uploadError) {
                            case UPLOAD_ERR_INI_SIZE:
                            case UPLOAD_ERR_FORM_SIZE:
                                $uploadErrors[] = "Image " . ($fileIndex + 1) . " is too large. Maximum file size is " . ini_get('upload_max_filesize') . ".";
                                break;
                            case UPLOAD_ERR_PARTIAL:
                                $uploadErrors[] = "Image " . ($fileIndex + 1) . " was only partially uploaded.";
                                break;
                            case UPLOAD_ERR_NO_TMP_DIR:
                                $uploadErrors[] = "Image " . ($fileIndex + 1) . " upload failed: temporary directory missing.";
                                break;
                            case UPLOAD_ERR_CANT_WRITE:
                                $uploadErrors[] = "Image " . ($fileIndex + 1) . " upload failed: cannot write to disk.";
                                break;
                            case UPLOAD_ERR_EXTENSION:
                                $uploadErrors[] = "Image " . ($fileIndex + 1) . " upload failed: file upload stopped by extension.";
                                break;
                            default:
                                $uploadErrors[] = "Image " . ($fileIndex + 1) . " upload failed with error code: " . $uploadError . ".";
                                break;
                        }
                    } elseif (!empty($tmpNames) && $uploadError === UPLOAD_ERR_OK) {
                        $uploadedFile = uploadImageFromFile(
                            $tmpNames,
                            $_FILES['product_photos']['name'][$inputIndex],
                            __DIR__ . '/../assets/uploads/products',
                            'product'
                        );

                        if ($uploadedFile !== '') {
                            $uploadedImagesBySlot[$inputIndex][] = 'assets/uploads/products/' . $uploadedFile;
                        } else {
                            $uploadErrors[] = "Image " . ($fileIndex + 1) . " upload failed: invalid file type or upload error. Only JPEG, PNG, and WebP images are allowed.";
                        }
                    }
                    $fileIndex++;
                }
            }
        }

        // If there are upload errors, show them
        if (!empty($uploadErrors)) {
            $error = implode("\n", $uploadErrors);
        } else {
            // Combine URL inputs with uploaded files using the same form slot order
            $finalImages = [];

            foreach ($imageUrls as $index => $url) {
                if (!empty($uploadedImagesBySlot[$index])) {
                    foreach ($uploadedImagesBySlot[$index] as $uploadedImage) {
                        $finalImages[] = $uploadedImage;
                    }
                } else {
                    $finalUrl = trim($url);
                    if (!empty($finalUrl)) {
                        $finalImages[] = $finalUrl;
                    }
                }
            }

            // Add any uploaded images from slots beyond the provided URL inputs
            foreach ($uploadedImagesBySlot as $slotIndex => $images) {
                if (!isset($imageUrls[$slotIndex])) {
                    foreach ($images as $uploadedImage) {
                        $finalImages[] = $uploadedImage;
                    }
                }
            }

            // Reindex final images array so first image becomes main image even if earlier slots were blank
            $finalImages = array_values($finalImages);

            if ($brand === '' || $title === '') {
                $error = 'Brand and title are required.';
            } elseif (empty($finalImages)) {
                $error = 'At least one product image is required.';
            } elseif ($formAction === 'add' && (float) $currentPrice <= 0) {
                $error = 'Current price is required for new products.';
            } else {
                // No validation errors, proceed with database operation
                if ($formAction === 'add') {
                    // Insert product
                    $mainImageUrl = $finalImages[0] ?? ''; // First image is main product image
                    $insertStatement = $pdo->prepare('INSERT INTO products (brand, title, url, current_price, discount_price, description, stock, color, storage, ram, display_size, processor, rear_camera, front_camera, battery, operating_system, connectivity) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                    $insertStatement->execute([$brand, $title, $mainImageUrl, $currentPrice, $discountPrice, $description, $stock, $color, $storage, $ram, $displaySize, $processor, $rearCamera, $frontCamera, $battery, $operatingSystem, $connectivity]);
                    $newProductId = $pdo->lastInsertId();

                    // Insert additional images (skip the first one as it's the main image)
                    for ($i = 1; $i < count($finalImages); $i++) {
                        addProductImage($pdo, $newProductId, $finalImages[$i], 0, $i - 1);
                    }

                    $success = 'Product added successfully.';
                    // Reset form...
                } elseif ($formAction === 'edit') {
                    // Update product
                    $mainImageUrl = $finalImages[0] ?? ''; // First image is main product image
                    $updateStatement = $pdo->prepare('UPDATE products SET brand = ?, title = ?, url = ?, current_price = ?, discount_price = ?, description = ?, stock = ?, color = ?, storage = ?, ram = ?, display_size = ?, processor = ?, rear_camera = ?, front_camera = ?, battery = ?, operating_system = ?, connectivity = ? WHERE id = ?');
                    $updateStatement->execute([$brand, $title, $mainImageUrl, $currentPrice, $discountPrice, $description, $stock, $color, $storage, $ram, $displaySize, $processor, $rearCamera, $frontCamera, $battery, $operatingSystem, $connectivity, $productId]);

                    // Delete existing images and re-insert additional images (skip the first one as it's the main image)
                    $pdo->prepare('DELETE FROM product_images WHERE product_id = ?')->execute([$productId]);
                    for ($i = 1; $i < count($finalImages); $i++) {
                        addProductImage($pdo, $productId, $finalImages[$i], 0, $i - 1);
                    }

                    $success = 'Product updated successfully.';
                }
            }
        }
    }
}

$products = [];

if ($pdo) {
    $query = 'SELECT * FROM products';
    $params = [];

    if ($search !== '') {
        $query .= ' WHERE brand LIKE ? OR title LIKE ? OR description LIKE ?';
        $params = ["%$search%", "%$search%", "%$search%"];
    }

    $query .= ' ORDER BY id ASC';
    $listStatement = $pdo->prepare($query);
    $listStatement->execute($params);
    $products = $listStatement->fetchAll();
}

$pageTitle = 'Admin Products | URPhone';
$bodyClass = 'catalog-body';
$basePath = '../';
$navLinks = [
    ['href' => 'index.php', 'label' => 'Dashboard'],
    ['href' => 'orders.php', 'label' => 'Orders'],
    ['href' => '../logout.php', 'label' => 'Logout'],
];

include '../includes/header.php';
?>

<main class="page-shell container two-column-layout admin-layout">
    <section class="panel-card">
        <p class="eyebrow">Admin product form</p>
        <h1 class="page-title"><?php echo $editProduct ? 'Edit product' : 'Add product'; ?></h1>

        <?php if ($error !== ''): ?>
            <div class="auth-feedback error"><?php echo nl2br(e($error)); ?></div>
        <?php endif; ?>
        <?php if ($success !== ''): ?>
            <div class="auth-feedback success"><?php echo e($success); ?></div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" class="form-stack">
            <input type="hidden" name="form_action" value="<?php echo $editProduct ? 'edit' : 'add'; ?>">
            <input type="hidden" name="product_id" value="<?php echo (int) ($editProduct['id'] ?? 0); ?>">
            <input type="hidden" name="delete_image_ids" id="delete_image_ids" value="">

            <div class="form-field">
                <label for="brand">Brand</label>
                <input type="text" id="brand" name="brand" value="<?php echo e($brand); ?>">
            </div>

            <div class="form-field">
                <label for="title">Title</label>
                <input type="text" id="title" name="title" value="<?php echo e($title); ?>">
            </div>

            <div class="form-field">
                <label for="current_price">Current price</label>
                <input type="text" id="current_price" name="current_price" value="<?php echo e($currentPrice); ?>">
            </div>

            <div class="form-field">
                <label for="discount_price">Discount price</label>
                <input type="text" id="discount_price" name="discount_price" value="<?php echo e($discountPrice); ?>">
            </div>

            <div class="form-field">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="4"><?php echo e($description); ?></textarea>
            </div>

            <div class="form-field">
                <label for="stock">Stock</label>
                <input type="number" id="stock" name="stock" value="<?php echo e($stock); ?>">
            </div>

            <div class="form-field">
                <label>Product Images</label>
                <p class="form-help-text">Supported formats: JPEG, PNG, WebP. Maximum file size: <?php echo ini_get('upload_max_filesize'); ?>. First image will be the main product image. Uploaded files take precedence over URLs. You can select multiple files at once or add more image slots.</p>
                <div class="image-upload-section">
                    <div class="image-upload-grid">
                        <!-- Main product image -->
                        <div class="image-upload-card main-image-card">
                            <div class="image-upload-item">
                                <div class="image-upload-top">
                                    <div class="image-upload-fields">
                                        <div class="upload-field">
                                            <label>Main Image URL</label>
                                            <input type="text" name="image_urls[]" value="<?php echo e($editProduct['url'] ?? ''); ?>" placeholder="Main product image URL" class="image-url-input" required>
                                        </div>

                                        <div class="upload-field">
                                            <label>Upload files (multiple allowed)</label>
                                            <input type="file" name="product_photos[]" accept="image/*" multiple class="image-file-input">
                                        </div>
                                    </div>

                                    <?php if (!empty($editProduct['url'])): ?>
                                        <img src="<?php echo e($editProduct['url']); ?>" alt="Main product image" class="image-preview">
                                    <?php endif; ?>
                                </div>

                                <div class="image-upload-actions">
                                    <span class="main-image-label">Main Product Image</span>
                                </div>
                            </div>
                        </div>

                        <!-- Additional product images -->
                        <?php foreach ($productImages as $index => $image): ?>
                            <div class="image-upload-card">
                                <div class="image-upload-item">
                                    <div class="image-upload-top">
                                        <div class="image-upload-fields">
                                            <input type="hidden" name="existing_image_ids[]" value="<?php echo (int) $image['id']; ?>">
                                            <div class="upload-field">
                                                <label>Image URL</label>
                                            <input type="text" name="image_urls[]" value="<?php echo e($image['url']); ?>" placeholder="Image URL" class="image-url-input">
                                            </div>

                                            <div class="upload-field">
                                                <label>Upload file</label>
                                                <input type="file" name="product_photos[]" accept="image/*" multiple class="image-file-input">
                                            </div>
                                        </div>

                                        <?php if (!empty($image['url'])): ?>
                                            <img src="<?php echo e($image['url']); ?>" alt="Existing image" class="image-preview">
                                        <?php endif; ?>
                                    </div>

                                    <div class="image-upload-actions">
                                        <label class="delete-image-select">
                                            <input type="checkbox" class="delete-image-checkbox">
                                            Delete this photo
                                        </label>
                                        <button type="button" class="remove-image-btn">Remove</button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="image-upload-actions-row">
                        <button type="button" id="delete-selected-images" class="danger-text">Delete selected photos</button>
                        <button type="button" id="add-image-btn" class="secondary-btn">Add Another Image</button>
                    </div>
                    <p class="help-text">You can add multiple images by URL or upload files. Check the boxes and click delete to remove selected existing photos.</p>
                </div>
            </div>

            <div class="form-field">
                <label for="color">Color</label>
                <input type="text" id="color" name="color" value="<?php echo e($color); ?>">
            </div>

            <div class="form-field">
                <label for="storage">Storage</label>
                <input type="text" id="storage" name="storage" value="<?php echo e($storage); ?>">
            </div>

            <div class="form-field">
                <label for="ram">RAM</label>
                <input type="text" id="ram" name="ram" value="<?php echo e($ram); ?>">
            </div>

            <div class="form-field">
                <label for="display_size">Display</label>
                <input type="text" id="display_size" name="display_size" value="<?php echo e($displaySize); ?>">
            </div>

            <div class="form-field">
                <label for="processor">Processor</label>
                <input type="text" id="processor" name="processor" value="<?php echo e($processor); ?>">
            </div>

            <div class="form-field">
                <label for="rear_camera">Rear camera</label>
                <input type="text" id="rear_camera" name="rear_camera" value="<?php echo e($rearCamera); ?>">
            </div>

            <div class="form-field">
                <label for="front_camera">Front camera</label>
                <input type="text" id="front_camera" name="front_camera" value="<?php echo e($frontCamera); ?>">
            </div>

            <div class="form-field">
                <label for="battery">Battery</label>
                <input type="text" id="battery" name="battery" value="<?php echo e($battery); ?>">
            </div>

            <div class="form-field">
                <label for="operating_system">Operating system</label>
                <input type="text" id="operating_system" name="operating_system" value="<?php echo e($operatingSystem); ?>">
            </div>

            <div class="form-field">
                <label for="connectivity">Connectivity</label>
                <input type="text" id="connectivity" name="connectivity" value="<?php echo e($connectivity); ?>">
            </div>

            <button type="submit" class="primary-btn action-button"><?php echo $editProduct ? 'Update product' : 'Add product'; ?></button>
        </form>
    </section>

    <section class="panel-card wide-card">
        <p class="eyebrow">Product listing</p>
        <h2 class="page-title small-title">All products</h2>

        <form method="get" class="search-form">
            <div class="search-controls">
                <input type="text" class="search-input" name="search" placeholder="Search by brand, title or description" value="<?php echo e($search); ?>">
                <div class="search-actions">
                    <button type="submit" class="action-button search-button">Search</button>
                    <?php if ($search !== ''): ?>
                        <a href="products.php" class="text-btn clear-button">Clear</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>

        <div class="simple-table-wrap">
            <table class="simple-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Brand</th>
                        <th>Title</th>
                        <th>Price</th>
                        <th>Storage</th>
                        <th>Stock</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                        <tr class="<?php echo ((int)$product['stock'] < 5) ? 'low-stock' : ''; ?>">
                            <td><?php echo (int) $product['id']; ?></td>
                            <td><?php echo e($product['brand']); ?></td>
                            <td><?php echo e($product['title']); ?></td>
                            <td><?php echo formatPrice(getNowPrice($product)); ?></td>
                            <td><?php echo e($product['storage'] ?? '-'); ?></td>
                            <td><?php echo (int) $product['stock']; ?><?php if ((int)$product['stock'] < 5): ?> <span class="low-stock-alert">⚠️ Low</span><?php endif; ?></td>
                            <td>
                                <a class="text-btn" href="products.php?edit=<?php echo (int) $product['id']; ?>">Edit</a>
                                <form method="post" class="inline-form">
                                    <input type="hidden" name="form_action" value="delete">
                                    <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
                                    <button type="submit" class="text-btn danger-text">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<script>
$(document).ready(function() {
    var $imageUploadGrid = $('.image-upload-grid');
    var $addImageBtn = $('#add-image-btn');

    $addImageBtn.on('click', function() {
        var $imageCard = $('<div>').addClass('image-upload-card').html(`
            <div class="image-upload-item">
                <div class="image-upload-top">
                    <div class="image-upload-fields">
                        <div class="upload-field">
                            <label>Image URL</label>
                            <input type="text" name="image_urls[]" placeholder="Image URL" class="image-url-input">
                        </div>
                        <div class="upload-field">
                            <label>Upload file</label>
                            <input type="file" name="product_photos[]" accept="image/*" multiple class="image-file-input">
                        </div>
                    </div>
                </div>
                <div class="image-upload-actions">
                    <button type="button" class="remove-image-btn">Remove</button>
                </div>
            </div>
        `);

        $imageUploadGrid.append($imageCard);
        updateRemoveButtons();
    });

    $imageUploadGrid.on('click', '.remove-image-btn', function() {
        $(this).closest('.image-upload-card').remove();
        updateRemoveButtons();
    });

    $('#delete-selected-images').on('click', function() {
        var deleteIds = [];
        $imageUploadGrid.find('.delete-image-checkbox:checked').each(function() {
            var $card = $(this).closest('.image-upload-card');
            var imageId = $card.find('input[name="existing_image_ids[]"]').val();
            if (imageId) {
                deleteIds.push(imageId);
            }
            $card.remove();
        });
        $('#delete_image_ids').val(deleteIds.join(','));
        updateRemoveButtons();
    });

    function updateRemoveButtons() {
        var $cards = $imageUploadGrid.find('.image-upload-card');
        var $removeButtons = $imageUploadGrid.find('.remove-image-btn');

        $removeButtons.each(function() {
            $(this).css('display', $cards.length > 1 ? 'inline-block' : 'none');
        });
    }

    updateRemoveButtons();
});
</script>

<?php include '../includes/footer.php'; ?>
