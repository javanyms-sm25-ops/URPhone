<?php
require_once 'includes/db_connect.php';

if ($pdo === null) {
    die("Database connection failed.\n");
}

$sql = file_get_contents('sql/database.sql');

try {
    $pdo->exec($sql);
    echo "Database schema imported successfully.\n";
} catch (Exception $e) {
    echo "Error importing schema: " . $e->getMessage() . "\n";
}
?>