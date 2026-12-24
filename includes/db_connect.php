<?php
// Database connection settings for the URPhone system.
$host = 'localhost';
$dbname = 'urphone';
$username = 'root';
$password = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";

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