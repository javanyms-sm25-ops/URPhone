<?php
require_once 'includes/db_connect.php';

if (!$pdo) {
    die('Database connection failed');
}

try {
    // Create product_images table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS product_images (
            id INT NOT NULL AUTO_INCREMENT,
            product_id INT NOT NULL,
            url VARCHAR(255) NOT NULL,
            is_primary TINYINT(1) NOT NULL DEFAULT 0,
            sort_order INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_product_images_product_id (product_id),
            KEY idx_product_images_primary (product_id, is_primary),
            CONSTRAINT fk_product_images_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // Create product_reviews table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS product_reviews (
            id INT NOT NULL AUTO_INCREMENT,
            product_id INT NOT NULL,
            user_id INT NOT NULL,
            rating TINYINT NOT NULL CHECK (rating >= 1 AND rating <= 5),
            title VARCHAR(255) DEFAULT NULL,
            review_text TEXT,
            is_verified_purchase TINYINT(1) NOT NULL DEFAULT 0,
            is_approved TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_product_reviews_product_id (product_id),
            KEY idx_product_reviews_user_id (user_id),
            KEY idx_product_reviews_rating (rating),
            KEY idx_product_reviews_approved (is_approved),
            CONSTRAINT fk_product_reviews_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE,
            CONSTRAINT fk_product_reviews_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // Migrate existing product images to new table
    $stmt = $pdo->query("SELECT id, url FROM products WHERE url IS NOT NULL AND url != ''");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($products as $product) {
        $insertStmt = $pdo->prepare("
            INSERT INTO product_images (product_id, url, is_primary, sort_order)
            VALUES (?, ?, 1, 0)
        ");
        $insertStmt->execute([$product['id'], $product['url']]);
    }

    echo "Migration completed successfully!\n";
    echo "Created product_images and product_reviews tables.\n";
    echo "Migrated " . count($products) . " existing product images.\n";

} catch (PDOException $e) {
    die("Migration failed: " . $e->getMessage());
}
?>