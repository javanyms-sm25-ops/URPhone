<?php
// Escape output to prevent HTML injection and improve security.
function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Format price value into Malaysian Ringgit display.
function formatPrice($value)
{
    return 'RM' . number_format((float)$value, 2);
}

function getNowPrice(array $product): float
{
    $discountPrice = (float)($product['discount_price'] ?? 0);
    $currentPrice = (float)($product['current_price'] ?? 0);

    if ($currentPrice > 0) {
        return $currentPrice;
    }

    return $discountPrice;
}

function getWasPrice(array $product): float
{
    $discountPrice = (float)($product['discount_price'] ?? 0);
    $currentPrice = (float)($product['current_price'] ?? 0);

    if ($currentPrice > 0 && $currentPrice < $discountPrice) {
        return $discountPrice;
    }

    return 0;
}

function discountPercent($currentPrice, $discountPrice)
{
    $currentPrice = (float)$currentPrice;
    $discountPrice = (float)$discountPrice;

    if ($currentPrice <= 0 || $discountPrice <= 0 || $discountPrice >= $currentPrice) {
        return 0;
    }

    return (int) round((($currentPrice - $discountPrice) / $currentPrice) * 100);
}

function redirect($url)
{
    header('Location: ' . $url);
    exit();
}

function old($key, $default = '')
{
    return e($_POST[$key] ?? $default);
}

function showError($errors, $key)
{
    if (isset($errors[$key])) {
        return '<div class="auth-feedback error">' . e($errors[$key]) . '</div>';
    }

    return '';
}

function setFlashMessage($type, $message)
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function getFlashMessage()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['flash_message'])) {
        return null;
    }

    $message = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);

    return $message;
}

function generateRememberMeToken()
{
    return bin2hex(random_bytes(32));
}

function setRememberMeCookie($token)
{
    setcookie('remember_me', $token, [
        'expires' => time() + 60 * 60 * 24 * 30,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function deleteRememberMeCookie()
{
    if (isset($_COOKIE['remember_me'])) {
        setcookie('remember_me', '', [
            'expires' => time() - 3600,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        unset($_COOKIE['remember_me']);
    }
}

function setRememberMeToken($pdo, $userId)
{
    if ($pdo === null) {
        return;
    }

    $token = generateRememberMeToken();
    $hashedToken = hash('sha256', $token);

    $statement = $pdo->prepare('UPDATE users SET remember_token = ? WHERE id = ?');
    $statement->execute([$hashedToken, $userId]);

    setRememberMeCookie($token);
}

function clearRememberMeToken($pdo, $userId = null)
{
    if ($pdo === null) {
        deleteRememberMeCookie();
        return;
    }

    if ($userId !== null) {
        $statement = $pdo->prepare('UPDATE users SET remember_token = NULL WHERE id = ?');
        $statement->execute([$userId]);
    } elseif (!empty($_COOKIE['remember_me'])) {
        $hashedToken = hash('sha256', $_COOKIE['remember_me']);
        $statement = $pdo->prepare('UPDATE users SET remember_token = NULL WHERE remember_token = ?');
        $statement->execute([$hashedToken]);
    }

    deleteRememberMeCookie();
}

function getUserByRememberToken($pdo, $token)
{
    if ($pdo === null || empty($token)) {
        return null;
    }

    $statement = $pdo->prepare('SELECT * FROM users WHERE remember_token = ? LIMIT 1');
    $statement->execute([hash('sha256', $token)]);

    return $statement->fetch();
}

function loginUserById($pdo, $userId)
{
    if ($pdo === null) {
        return null;
    }

    $statement = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $statement->execute([$userId]);
    $user = $statement->fetch();

    if ($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'];
    }

    return $user;
}

function loadRememberedUser($pdo)
{
    if ($pdo === null || isLoggedIn()) {
        return;
    }

    if (empty($_COOKIE['remember_me'])) {
        return;
    }

    $user = getUserByRememberToken($pdo, $_COOKIE['remember_me']);
    if ($user && (int) $user['is_active'] === 1) {
        loginUserById($pdo, $user['id']);
    } else {
        deleteRememberMeCookie();
    }
}

function isValidPassword($password)
{
    // Check length (8-16 characters)
    $length = strlen($password);
    if ($length < 8 || $length > 16) {
        return false;
    }

    // Check character types using Regular Expressions
    $hasLetter = preg_match('/[a-zA-Z]/', $password);
    $hasDigit  = preg_match('/\d/', $password);
    $hasSymbol = preg_match('/[^a-zA-Z\d]/', $password); // Matches anything not a letter or digit

    // Calculate how many different types are used
    $typesCount = $hasLetter + $hasDigit + $hasSymbol;

    // Return true if at least 2 types are combined
    return $typesCount >= 2;
}

function isLoggedIn()
{
    return isset($_SESSION['user_id']);
}

function isAdmin()
{
    return isset($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'superadmin'], true);
}

function isSuperAdmin()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'superadmin';
}

function cartItemCount()
{
    $count = 0;

    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        return 0;
    }

    foreach ($_SESSION['cart'] as $quantity) {
        $count += (int) $quantity;
    }

    return $count;
}

function getCartItems($pdo)
{
    $products = getCatalogProducts($pdo);
    $cart = $_SESSION['cart'] ?? [];

    $items = [];
    $grandTotal = 0;

    foreach ($cart as $productId => $quantity) {
        foreach ($products as $product) {
            if ((int) $product['id'] === (int) $productId) {
                $price = getNowPrice($product);
                $subtotal = $price * (int) $quantity;

                $items[] = [
                    'product' => $product,
                    'quantity' => (int) $quantity,
                    'subtotal' => $subtotal
                ];

                $grandTotal += $subtotal;
                break;
            }
        }
    }

    return [
        'items' => $items,
        'grand_total' => $grandTotal
    ];
}

function addToCart($productId, $quantity)
{
    $productId = (int) $productId;
    $quantity = (int) $quantity;

    if ($productId <= 0 || $quantity <= 0) {
        return;
    }

    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    if (!isset($_SESSION['cart'][$productId])) {
        $_SESSION['cart'][$productId] = 0;
    }

    $_SESSION['cart'][$productId] += $quantity;
}

function updateCartItem($productId, $quantity)
{
    $productId = (int) $productId;
    $quantity = (int) $quantity;

    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    if ($quantity <= 0) {
        unset($_SESSION['cart'][$productId]);
        return;
    }

    $_SESSION['cart'][$productId] = $quantity;
}

function clearCart()
{
    $_SESSION['cart'] = [];
}

function uploadImage($fileInputName, $folderPath, $prefix)
{
    if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] !== UPLOAD_ERR_OK) {
        return '';
    }

    $file = $_FILES[$fileInputName];
    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];

    if (!in_array($file['type'], $allowedTypes)) {
        return '';
    }

    if (!is_dir($folderPath)) {
        mkdir($folderPath, 0777, true);
    }

    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $fileName = $prefix . '_' . time() . '_' . rand(1000, 9999) . '.' . strtolower($extension);
    $targetPath = rtrim($folderPath, '/\\') . DIRECTORY_SEPARATOR . $fileName;

    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return $fileName;
    }

    return '';
}

function uploadImageFromFile($tmpName, $originalName, $folderPath, $prefix)
{
    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
    $fileType = mime_content_type($tmpName);

    if (!in_array($fileType, $allowedTypes)) {
        return '';
    }

    if (!is_dir($folderPath)) {
        mkdir($folderPath, 0777, true);
    }

    $extension = pathinfo($originalName, PATHINFO_EXTENSION);
    $fileName = $prefix . '_' . time() . '_' . rand(1000, 9999) . '.' . strtolower($extension);
    $targetPath = rtrim($folderPath, '/\\') . DIRECTORY_SEPARATOR . $fileName;

    if (move_uploaded_file($tmpName, $targetPath)) {
        return $fileName;
    }

    return '';
}



function formatDateTimeValue($value)
{
    if ((string) $value === '') {
        return '';
    }

    $timestamp = strtotime($value);
    if ($timestamp === false) {
        return (string) $value;
    }

    return date('d M Y, h:i A', $timestamp);
}

function generatePaymentReference($orderId, $createdAt = '')
{
    $orderId = (int) $orderId;
    $datePart = '';

    if ($createdAt !== '') {
        $timestamp = strtotime($createdAt);
        if ($timestamp !== false) {
            $datePart = date('ymd', $timestamp);
        }
    }

    if ($datePart === '') {
        $datePart = date('ymd');
    }

    return 'PAY-' . $datePart . '-' . str_pad((string) $orderId, 4, '0', STR_PAD_LEFT);
}

function getStoreProfile()
{
    return [
        'name' => 'URPhone Sdn. Bhd.',
        'business_registration' => '202601234567',
        'tax_id' => 'TIN-MY-URPHONE-001',
        'sst_registration' => 'SST-RJ-2026-8899',
        'address_lines' => [
            'Lot 1, Jalan Smartphone',
            '88300 Kota Kinabalu, Sabah',
            'Malaysia',
        ],
        'email' => 'support@urphone.com',
        'phone' => '+603-56211355',
        'website' => 'www.urphone.com',
    ];
}

function getOrderStatusForPayment($paymentMethod)
{
    if ($paymentMethod === 'Cash on Delivery') {
        return 'Pending';
    }

    return 'Paid';
}

function generateInvoiceNumber($orderId, $createdAt = '')
{
    $orderId = (int) $orderId;
    $datePart = '';

    if ($createdAt !== '') {
        $timestamp = strtotime($createdAt);
        if ($timestamp !== false) {
            $datePart = date('Ymd', $timestamp);
        }
    }

    if ($datePart === '') {
        $datePart = date('Ymd');
    }

    return 'INV-' . $datePart . '-' . str_pad((string) $orderId, 4, '0', STR_PAD_LEFT);
}
