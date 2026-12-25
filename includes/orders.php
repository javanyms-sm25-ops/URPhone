<?php
const SHIPPING_FEE_CENTS = 1500;
const PAYMENT_METHODS = ['Cash on Delivery', 'Card Payment', 'Online Banking'];
const PAID_STATUSES = ['Paid', 'Shipped', 'Completed'];
define('PAID_STATUSES_SQL', "'" . implode("','", PAID_STATUSES) . "'");

function isPaid(array $order): bool
{
    return in_array($order['status'], PAID_STATUSES, true);
}

function orderActions(array $order, bool $manage): array
{
    if (!$manage) {
        return $order['status'] === 'Pending' ? ['Cancelled' => 'Cancel order'] : [];
    }
    if ($order['archived_at']) {
        return ['Restore' => 'Restore'];
    }
    return match ($order['status']) {
        'Pending' => ($order['payment_method'] === 'Cash on Delivery'
            ? ['Dispatched' => 'Dispatch COD'] : ['Paid' => 'Confirm payment']) + ['Cancelled' => 'Cancel order'],
        'Dispatched' => ['Completed' => 'Confirm delivery and cash received', 'Cancelled' => 'Returned unpaid'],
        'Paid' => ['Shipped' => 'Mark shipped'],
        'Shipped' => ['Completed' => 'Complete order'],
        'Completed', 'Cancelled' => ['Archive' => 'Archive'],
        default => [],
    };
}

function changeOrder(PDO $pdo, int $id, string $next, bool $manage): void
{
    $pdo->beginTransaction();
    try {
        $fetch = $pdo->prepare('SELECT * FROM orders WHERE id = ? FOR UPDATE');
        $fetch->execute([$id]);
        $order = $fetch->fetch();
        if (!$order || ($manage ? !isAdmin() : $order['user_id'] != $_SESSION['user_id'])
            || !isset(orderActions($order, $manage)[$next])) {
            throw new DomainException('This order action is no longer available.');
        }

        if ($next === 'Cancelled') {
            $items = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ? ORDER BY product_id');
            $items->execute([$id]);
            $restore = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
            foreach ($items as $item) {
                $restore->execute([$item['quantity'], $item['product_id']]);
            }
        }

        if ($next === 'Archive' || $next === 'Restore') {
            $pdo->prepare('UPDATE orders SET archived_at = ? WHERE id = ?')
                ->execute([$next === 'Archive' ? date('Y-m-d H:i:s') : null, $id]);
        } else {
            $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$next, $id]);
        }
        $pdo->prepare('INSERT INTO order_events (order_id,actor_id,status) VALUES (?,?,?)')
            ->execute([$id, $_SESSION['user_id'], $next]);
        $pdo->commit();
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}

function placeOrder(PDO $pdo, array $contact, array $quote, string $key): int
{
    $pdo->beginTransaction();
    try {
        $total = SHIPPING_FEE_CENTS;
        $lines = [];
        $lock = $pdo->prepare('SELECT * FROM products WHERE id = ? AND archived_at IS NULL FOR UPDATE');
        $cart = $_SESSION['cart'];
        ksort($cart, SORT_NUMERIC);
        if (!$cart || count($quote) !== count($cart)) {
            throw new DomainException('Your cart changed. Review the totals and try again.');
        }
        foreach ($cart as $id => $qty) {
            $lock->execute([$id]);
            $product = $lock->fetch();
            if (!$product || $qty < 1 || $qty > $product['stock']) {
                throw new DomainException('Stock changed. Check the quantities in your cart.');
            }
            $cents = (int) round(getNowPrice($product) * 100);
            if ($cents <= 0 || ($quote[$id] ?? null) !== [$qty, $cents, $product['title']]) {
                throw new DomainException('Your cart or prices changed. Review the totals and try again.');
            }
            $lines[] = [$id, $product['title'], $cents / 100, $qty, $cents * $qty / 100];
            $total += $cents * $qty;
        }
        if ($total > 9999999999) {
            throw new DomainException('Order too large. Please split your order.');
        }
        $pdo->prepare("INSERT INTO orders (user_id, customer_name, customer_email, phone, address,
            payment_method, status, shipping_fee, total_amount, checkout_key) VALUES (?,?,?,?,?,?,'Pending',?,?,?)")
            ->execute([$_SESSION['user_id'], ...$contact, SHIPPING_FEE_CENTS / 100, $total / 100, $key]);
        $id = (int) $pdo->lastInsertId();
        $insert = $pdo->prepare('INSERT INTO order_items (order_id,product_id,item_name,unit_price,quantity,line_total) VALUES (?,?,?,?,?,?)');
        $reserve = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
        foreach ($lines as $line) {
            $insert->execute([$id, ...$line]);
            $reserve->execute([$line[3], $line[0]]);
        }
        $pdo->prepare("INSERT INTO order_events (order_id,actor_id,status) VALUES (?,?,'Pending')")
            ->execute([$id, $_SESSION['user_id']]);
        $pdo->commit();
        return $id;
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}
