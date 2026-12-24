<?php
// ============= Product Images Functions =============

function getProductImages($pdo, $productId)
{
    if (!$pdo) {
        return [];
    }

    try {
        $statement = $pdo->prepare('
            SELECT * FROM product_images
            WHERE product_id = ?
            ORDER BY is_primary DESC, sort_order ASC, created_at ASC
        ');
        $statement->execute([$productId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

function getProductPrimaryImage($pdo, $productId)
{
    if (!$pdo) {
        return null;
    }

    try {
        $statement = $pdo->prepare('
            SELECT url FROM product_images
            WHERE product_id = ? AND is_primary = 1
            ORDER BY sort_order ASC, created_at ASC
            LIMIT 1
        ');
        $statement->execute([$productId]);
        $result = $statement->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['url'] : null;
    } catch (Exception $e) {
        return null;
    }
}

function addProductImage($pdo, $productId, $imageUrl, $isPrimary = false, $sortOrder = 0)
{
    if (!$pdo) {
        return false;
    }

    try {
        // If setting as primary, remove primary flag from other images
        if ($isPrimary) {
            $pdo->prepare('UPDATE product_images SET is_primary = 0 WHERE product_id = ?')
                ->execute([$productId]);
        }

        $statement = $pdo->prepare('
            INSERT INTO product_images (product_id, url, is_primary, sort_order)
            VALUES (?, ?, ?, ?)
        ');
        return $statement->execute([$productId, $imageUrl, $isPrimary ? 1 : 0, $sortOrder]);
    } catch (Exception $e) {
        return false;
    }
}

function deleteProductImage($pdo, $imageId)
{
    if (!$pdo) {
        return false;
    }

    try {
        $statement = $pdo->prepare('DELETE FROM product_images WHERE id = ?');
        return $statement->execute([$imageId]);
    } catch (Exception $e) {
        return false;
    }
}

// ============= Product Reviews Functions =============

function getProductReviews($pdo, $productId, $limit = null, $approvedOnly = true)
{
    if (!$pdo) {
        return [];
    }

    try {
        $sql = '
            SELECT r.*, u.full_name as user_name
            FROM product_reviews r
            JOIN users u ON r.user_id = u.id
            WHERE r.product_id = ?
        ';

        if ($approvedOnly) {
            $sql .= ' AND r.is_approved = 1';
        }

        $sql .= ' ORDER BY r.created_at DESC';

        if ($limit) {
            $sql .= ' LIMIT ' . (int)$limit;
        }

        $statement = $pdo->prepare($sql);
        $statement->execute([$productId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

function getProductAverageRating($pdo, $productId)
{
    if (!$pdo) {
        return 0;
    }

    try {
        $statement = $pdo->prepare('
            SELECT AVG(rating) as avg_rating
            FROM product_reviews
            WHERE product_id = ? AND is_approved = 1
        ');
        $statement->execute([$productId]);
        $result = $statement->fetch(PDO::FETCH_ASSOC);
        return $result && $result['avg_rating'] ? round((float)$result['avg_rating'], 1) : 0;
    } catch (Exception $e) {
        return 0;
    }
}

function ensureProductReviewsHasOrderColumn($pdo)
{
    try {
        $columnStmt = $pdo->query("SHOW COLUMNS FROM product_reviews LIKE 'order_id'");
        if ($columnStmt->rowCount() === 0) {
            $pdo->exec("ALTER TABLE product_reviews ADD COLUMN order_id INT NULL AFTER user_id");
        }
        return true;
    } catch (Exception $e) {
        return false;
    }
}

function addProductReview($pdo, $productId, $userId, $rating, $title = null, $reviewText = null, $orderId = null)
{
    if (!$pdo || !$productId || !$userId || $rating < 1 || $rating > 5) {
        return false;
    }

    try {
        $useOrder = false;
        if ($orderId !== null && ensureProductReviewsHasOrderColumn($pdo)) {
            $useOrder = true;
        }

        if ($useOrder) {
            $checkStmt = $pdo->prepare('
                SELECT id FROM product_reviews
                WHERE product_id = ? AND user_id = ? AND order_id = ?
                LIMIT 1
            ');
            $checkStmt->execute([$productId, $userId, $orderId]);
        } else {
            $checkStmt = $pdo->prepare('
                SELECT id FROM product_reviews
                WHERE product_id = ? AND user_id = ?
                LIMIT 1
            ');
            $checkStmt->execute([$productId, $userId]);
        }

        if ($checkStmt->fetch()) {
            $statement = $useOrder
                ? $pdo->prepare('
                    UPDATE product_reviews
                    SET rating = ?, title = ?, content = ?, updated_at = NOW()
                    WHERE product_id = ? AND user_id = ? AND order_id = ?
                ')
                : $pdo->prepare('
                    UPDATE product_reviews
                    SET rating = ?, title = ?, content = ?, updated_at = NOW()
                    WHERE product_id = ? AND user_id = ?
                ');

            return $statement->execute($useOrder
                ? [$rating, $title, $reviewText, $productId, $userId, $orderId]
                : [$rating, $title, $reviewText, $productId, $userId]
            );
        } else {
            $statement = $useOrder
                ? $pdo->prepare('
                    INSERT INTO product_reviews (product_id, user_id, order_id, rating, title, content)
                    VALUES (?, ?, ?, ?, ?, ?)
                ')
                : $pdo->prepare('
                    INSERT INTO product_reviews (product_id, user_id, rating, title, content)
                    VALUES (?, ?, ?, ?, ?)
                ');

            return $statement->execute($useOrder
                ? [$productId, $userId, $orderId, $rating, $title, $reviewText]
                : [$productId, $userId, $rating, $title, $reviewText]
            );
        }
    } catch (Exception $e) {
        return false;
    }
}

function getUserReviewForProduct($pdo, $productId, $userId)
{
    if (!$pdo) {
        return null;
    }

    try {
        $statement = $pdo->prepare('
            SELECT * FROM product_reviews
            WHERE product_id = ? AND user_id = ?
            LIMIT 1
        ');
        $statement->execute([$productId, $userId]);
        return $statement->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return null;
    }
}

function getUserReviewForProductOrder($pdo, $productId, $userId, $orderId)
{
    if (!$pdo) {
        return null;
    }

    try {
        $columnStmt = $pdo->query("SHOW COLUMNS FROM product_reviews LIKE 'order_id'");
        if ($columnStmt->rowCount() === 0) {
            return null;
        }

        $statement = $pdo->prepare('
            SELECT * FROM product_reviews
            WHERE product_id = ? AND user_id = ? AND order_id = ?
            LIMIT 1
        ');
        $statement->execute([$productId, $userId, $orderId]);
        return $statement->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return null;
    }
}

function hasPurchasedProduct($pdo, $userId, $productId)
{
    if (!$pdo || !$userId || !$productId) {
        return false;
    }

    try {
        $statement = $pdo->prepare('
            SELECT 1
            FROM orders o
            JOIN order_items i ON o.id = i.order_id
            WHERE o.user_id = ? AND i.product_id = ?
            LIMIT 1
        ');
        $statement->execute([$userId, $productId]);
        return (bool) $statement->fetchColumn();
    } catch (Exception $e) {
        return false;
    }
}