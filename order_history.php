<?php
require_once 'includes/app.php';
if (!isLoggedIn()) {
    $_SESSION['next'] = 'order_history.php';
    redirect('login.php');
}
$manage = false;
require 'includes/order_list.php';
