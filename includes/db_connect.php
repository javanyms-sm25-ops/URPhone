<?php
// Database connection settings for the URPhone system.
$host = getenv('URPHONE_DB_HOST') ?: '127.0.0.1';
$port = (int) (getenv('URPHONE_DB_PORT') ?: 3306);
$dbname = getenv('URPHONE_DB_NAME') ?: 'urphone';
$username = getenv('URPHONE_DB_USER') ?: 'root';
$password = (string) getenv('URPHONE_DB_PASSWORD');
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    // Create PDO connection for secure database access.
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (Exception $e) {
    $pdo = null;
}
