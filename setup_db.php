<?php
// CLI only. Opening a URL must never install or reset the shop.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/includes/db_connect.php';

if (!preg_match('/^[A-Za-z0-9_]+$/D', $dbname)) {
    throw new RuntimeException('Invalid database name.');
}
$pdo = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", $username, $password, $options);
$sql = file_get_contents(__DIR__ . '/sql/database.sql');
[$schema, $seed] = explode('-- Demo rows', $sql, 2);
$pdo->exec(str_replace(['EXISTS urphone ', 'USE urphone;'], ["EXISTS `$dbname` ", "USE `$dbname`;"], $schema));

// Upgrade earlier installs without overwriting data or dropping columns.
foreach ([
    'users' => ['remember_until' => 'DATETIME NULL', 'reset_hash' => 'CHAR(64) NULL',
        'reset_until' => 'DATETIME NULL', 'session_version' => 'INT NOT NULL DEFAULT 0', 'archived_at' => 'DATETIME NULL',
        // Only the superadmin occupies the unique slot. Other roles can repeat.
        'superadmin_slot' => "TINYINT GENERATED ALWAYS AS (CASE WHEN role = 'superadmin' THEN 1 ELSE NULL END) VIRTUAL UNIQUE"],
    'products' => ['archived_at' => 'DATETIME NULL', 'color' => 'VARCHAR(100)', 'storage' => 'VARCHAR(50)',
        'ram' => 'VARCHAR(50)', 'display_size' => 'VARCHAR(100)', 'processor' => 'VARCHAR(255)',
        'rear_camera' => 'VARCHAR(255)', 'front_camera' => 'VARCHAR(255)', 'battery' => 'VARCHAR(100)',
        'operating_system' => 'VARCHAR(100)', 'connectivity' => 'VARCHAR(100)'],
    'orders' => ['checkout_key' => 'CHAR(64) NULL UNIQUE', 'archived_at' => 'DATETIME NULL',
        'shipping_fee' => 'DECIMAL(10,2) NOT NULL DEFAULT 0'],
    'product_reviews' => ['order_id' => 'INT NULL', 'content' => 'TEXT NULL'],
] as $table => $definitions) {
    $existing = $pdo->query("SHOW COLUMNS FROM $table")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($definitions as $column => $definition) {
        if (!in_array($column, $existing, true)) {
            $pdo->exec("ALTER TABLE $table ADD COLUMN $column $definition");
        }
    }
    if ($table === 'product_reviews' && in_array('review_text', $existing, true) && !in_array('content', $existing, true)) {
        $pdo->exec('UPDATE product_reviews SET content = review_text WHERE content IS NULL');
    }
}
if (!$pdo->query('SELECT EXISTS(SELECT 1 FROM users) OR EXISTS(SELECT 1 FROM products) OR EXISTS(SELECT 1 FROM orders)')->fetchColumn()) {
    $pdo->exec('-- Demo rows' . $seed);
}
echo "URPhone ready in $dbname. Existing records preserved.\n";
