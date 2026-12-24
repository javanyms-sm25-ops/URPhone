<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Start session and load all core system files needed by the website.
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/catalog_data.php';
require_once __DIR__ . '/product_features.php';

// Automatically log in user if remember-me data exists.
loadRememberedUser($pdo);

if ($pdo === null && php_sapi_name() !== 'cli') {
    http_response_code(503);
    echo '<!DOCTYPE html>';
    echo '<html lang="en">';
    echo '<head>';
    echo '<meta charset="UTF-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
    echo '<title>Service unavailable</title>';
    echo '<style>body{font-family:Inter,Arial,sans-serif;background:#f8fafc;color:#111827;display:flex;justify-content:center;align-items:center;height:100vh;margin:0;padding:20px;}';
    echo '.message-box{max-width:640px;background:#ffffff;border:1px solid #e5e7eb;border-radius:24px;padding:36px;box-shadow:0 20px 60px rgba(15,23,42,0.08);text-align:center;}';
    echo '.message-box h1{margin:0 0 16px;font-size:2rem;}';
    echo '.message-box p{margin:0 0 24px;color:#475569;line-height:1.7;}';
    echo '.message-box a{display:inline-flex;padding:12px 24px;border-radius:999px;background:#ffffff;color:#111827;border:1px solid #d1d5db;text-decoration:none;font-weight:700;}';
    echo '</style>';
    echo '</head>';
    echo '<body>';
    echo '<div class="message-box">';
    echo '<h1>Database unavailable</h1>';
    echo '<p>MySQL is not currently running or the database connection cannot be established. Start your database service and reload the page to view the site.</p>';
    echo '</div>';
    echo '</body>';
    echo '</html>';
    exit;
}
