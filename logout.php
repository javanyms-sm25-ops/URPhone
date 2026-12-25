<?php
require_once 'includes/app.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    clearRememberMeToken($pdo, $_SESSION['user_id'] ?? null);
    $_SESSION = [];
    session_regenerate_id(true);
    setFlashMessage('success', 'You have logged out.');
}
redirect('index.php');
