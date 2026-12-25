<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/includes/helpers.php';
require dirname(__DIR__) . '/includes/orders.php';

function check($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$phone = ['current_price' => '0.00', 'discount_price' => '499.00'];
check(getNowPrice($phone) === 499.0 && !getWasPrice($phone), 'Regular-only price');
$phone['current_price'] = '399.00';
check(getNowPrice($phone) === 399.0 && getWasPrice($phone) === 499.0, 'Sale price');
check(discountPercent(getWasPrice($phone), getNowPrice($phone)) === 20, 'Sale percentage');
check(SHIPPING_FEE_CENTS === 1500, 'Standard delivery');
foreach (PAYMENT_METHODS as $method) {
    $order = ['payment_method' => $method, 'status' => 'Pending', 'archived_at' => null];
    check(!isPaid($order), 'Payment must not be assumed');
    check(array_keys(orderActions($order,false)) === ['Cancelled'], 'Owner may only cancel');
    $cod = $method === 'Cash on Delivery';
    $path = $cod ? ['Dispatched','Completed'] : ['Paid','Shipped','Completed'];
    foreach ($path as $next) {
        check(isset(orderActions($order,true)[$next]), 'Expected next action ' . $next);
        $order['status'] = $next;
        check(!orderActions($order,false), 'No member cancellation after processing');
        check(isPaid($order) === ($next !== 'Dispatched'), 'Payment eligibility');
    }
    foreach (['Completed','Cancelled'] as $terminal) {
        $order['status'] = $terminal;
        check(array_keys(orderActions($order,true)) === ['Archive'], 'No repeat processing');
        check(!orderActions($order,false), 'No repeat cancellation');
    }
    $order['archived_at'] = '2026-01-01';
    check(array_keys(orderActions($order,true)) === ['Restore'], 'Restore terminal order');
}
echo "URPhone rule checks passed.\n";
