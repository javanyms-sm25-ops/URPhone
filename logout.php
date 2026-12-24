<?php
session_start();
require_once 'includes/db_connect.php';
require_once 'includes/helpers.php';

if (isset($_SESSION['user_id'])) {
    clearRememberMeToken($pdo, $_SESSION['user_id']);
}

session_unset();
session_destroy();
session_start();
setFlashMessage('success', 'You have logged out.');
redirect('index.php');
