<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/cart.php';

function orders_statuses(): array
{
    return ['pending', 'paid', 'shipped', 'delivered', 'cancelled'];
}

function orders_cart_signature(int $userId, array $items): string
{
    $parts = [];

    foreach ($items as $item) {
        $parts[] = implode(':', [
            (int) $item['product_id'],
            (int) $item['quantity'],
            number_format((float) $item['price'], 2, '.', ''),
        ]);
    }

    sort($parts);

    return hash('sha256', $userId . '|' . implode('|', $parts));
}

function orders_create_checkout_token(int $userId): ?string
{
    auth_start_session();
    $items = cart_get_items($userId);

    if ($items === []) {
        return null;
    }

    $token = bin2hex(random_bytes(32));
    $_SESSION['checkout_tokens'][$token] = [
        'user_id' => $userId,
        'signature' => orders_cart_signature($userId, $items),
        'created_at' => time(),
        'order_id' => null,
    ];

    return $token;
}

function orders_place_from_cart(int $userId, string $checkoutToken): array
{
    auth_start_session();
    $tokenState = $_SESSION['checkout_tokens'][$checkoutToken] ?? null;

    if (!is_array($tokenState) || (int) ($tokenState['user_id'] ?? 0) !== $userId) {
        return ['ok' => false, 'message' => 'Checkout session expired. Please review your cart again.'];
    }

    if (!empty($tokenState['order_id'])) {
        return ['ok' => true, 'order_id' => (int) $tokenState['order_id'], 'idempotent' => true];
    }

    try {
        $orderId = db_transaction(function () use ($userId, $checkoutToken, $tokenState): int {
            $items = cart_get_items($userId, true);

            if ($items === []) {
                throw new RuntimeException('Checkout cannot continue with an empty cart.');
            }

            if (orders_cart_signature($userId, $items) !== $tokenState['signature']) {
                throw new RuntimeException('Cart changed. Please review checkout again.');
            }

            foreach ($items as $item) {
                $stockError = cart_quantity_error((int) $item['quantity'], (int) $item['stock_quantity']);

                if ($stockError !== null) {
                    throw new RuntimeException($item['name'] . ': ' . $stockError);
                }
            }

            $user = auth_find_user_by_id($userId);
            $shippingAddress = trim((string) ($user['address'] ?? ''));

            if ($shippingAddress === '') {
                throw new RuntimeException('Shipping address is required before checkout.');
            }

            $totals = cart_calculate_totals($items);

            db_execute(
                'INSERT INTO orders (user_id, total_amount, status, shipping_address)
                 VALUES (:user_id, :total_amount, "pending", :shipping_address)',
                [
                    'user_id' => $userId,
                    'total_amount' => $totals['total'],
                    'shipping_address' => $shippingAddress,
                ]
            );
            $orderId = db_insert_id();

            foreach ($items as $item) {
                db_execute(
                    'INSERT INTO order_items (order_id, product_id, quantity, unit_price)
                     VALUES (:order_id, :product_id, :quantity, :unit_price)',
                    [
                        'order_id' => $orderId,
                        'product_id' => (int) $item['product_id'],
                        'quantity' => (int) $item['quantity'],
                        'unit_price' => (float) $item['price'],
                    ]
                );

                $updated = db_execute(
                    'UPDATE products
                     SET stock_quantity = stock_quantity - :quantity
                     WHERE product_id = :product_id AND stock_quantity >= :quantity',
                    ['quantity' => (int) $item['quantity'], 'product_id' => (int) $item['product_id']]
                );

                if ($updated !== 1) {
                    throw new RuntimeException($item['name'] . ' is no longer available in the requested quantity.');
                }
            }

            cart_clear($userId);
            $_SESSION['checkout_tokens'][$checkoutToken]['order_id'] = $orderId;

            return $orderId;
        });
    } catch (RuntimeException $exception) {
        return ['ok' => false, 'message' => $exception->getMessage()];
    }

    return ['ok' => true, 'order_id' => $orderId, 'idempotent' => false];
}

function orders_checkout(int $userId, string $submittedToken): int
{
    auth_start_session();

    if (!isset($_SESSION['checkout']) || !is_array($_SESSION['checkout'])) {
        throw new RuntimeException('Checkout session expired.');
    }

    if (!hash_equals((string) ($_SESSION['checkout']['token'] ?? ''), $submittedToken)) {
        throw new RuntimeException('Checkout confirmation is stale.');
    }

    if (!empty($_SESSION['checkout']['order_id'])) {
        return (int) $_SESSION['checkout']['order_id'];
    }

    $orderId = db_transaction(function () use ($userId): int {
        $items = cart_get_items($userId, true);

        if ($items === []) {
            throw new RuntimeException('Checkout cannot continue with an empty cart.');
        }

        foreach ($items as $item) {
            $stockError = cart_quantity_error((int) $item['quantity'], (int) $item['stock_quantity']);

            if ($stockError !== null) {
                throw new RuntimeException($item['name'] . ': ' . $stockError);
            }
        }

        $user = auth_find_user_by_id($userId);
        $shippingAddress = trim((string) ($user['address'] ?? ''));

        if ($shippingAddress === '') {
            throw new RuntimeException('Shipping address is required before checkout.');
        }

        $totals = cart_calculate_totals($items);

        db_execute(
            'INSERT INTO orders (user_id, total_amount, status, shipping_address)
             VALUES (:user_id, :total_amount, "pending", :shipping_address)',
            [
                'user_id' => $userId,
                'total_amount' => $totals['total'],
                'shipping_address' => $shippingAddress,
            ]
        );
        $orderId = db_insert_id();

        foreach ($items as $item) {
            db_execute(
                'INSERT INTO order_items (order_id, product_id, quantity, unit_price)
                 VALUES (:order_id, :product_id, :quantity, :unit_price)',
                [
                    'order_id' => $orderId,
                    'product_id' => (int) $item['product_id'],
                    'quantity' => (int) $item['quantity'],
                    'unit_price' => (float) $item['price'],
                ]
            );

            $updated = db_execute(
                'UPDATE products
                 SET stock_quantity = stock_quantity - :quantity
                 WHERE product_id = :product_id AND stock_quantity >= :quantity',
                ['quantity' => (int) $item['quantity'], 'product_id' => (int) $item['product_id']]
            );

            if ($updated !== 1) {
                throw new RuntimeException($item['name'] . ' is no longer available in the requested quantity.');
            }
        }

        cart_clear($userId);

        return $orderId;
    });

    $_SESSION['checkout']['order_id'] = $orderId;

    return $orderId;
}

function orders_find_for_customer(int $userId, int $orderId): ?array
{
    return orders_get_for_user($userId, $orderId);
}

function orders_for_user(int $userId): array
{
    return db_fetch_all(
        'SELECT order_id, user_id, order_date, total_amount, status, shipping_address
         FROM orders
         WHERE user_id = :user_id
         ORDER BY order_date DESC, order_id DESC',
        ['user_id' => $userId]
    );
}

function orders_get_for_user(int $userId, int $orderId): ?array
{
    return db_fetch(
        'SELECT order_id, user_id, order_date, total_amount, status, shipping_address
         FROM orders
         WHERE order_id = :order_id AND user_id = :user_id',
        ['order_id' => $orderId, 'user_id' => $userId]
    );
}

function orders_items(int $orderId): array
{
    return db_fetch_all(
        'SELECT oi.order_item_id, oi.order_id, oi.product_id, oi.quantity, oi.unit_price,
                p.name AS product_name, p.image_url
         FROM order_items oi
         INNER JOIN products p ON p.product_id = oi.product_id
         WHERE oi.order_id = :order_id
         ORDER BY oi.order_item_id ASC',
        ['order_id' => $orderId]
    );
}

function orders_admin_list(): array
{
    return db_fetch_all(
        'SELECT o.order_id, o.user_id, o.order_date, o.total_amount, o.status,
                u.full_name AS customer_name, u.email AS customer_email
         FROM orders o
         INNER JOIN users u ON u.user_id = o.user_id
         ORDER BY o.order_date DESC, o.order_id DESC'
    );
}

function orders_admin_get(int $orderId): ?array
{
    return db_fetch(
        'SELECT o.order_id, o.user_id, o.order_date, o.total_amount, o.status, o.shipping_address,
                u.full_name AS customer_name, u.email AS customer_email
         FROM orders o
         INNER JOIN users u ON u.user_id = o.user_id
         WHERE o.order_id = :order_id',
        ['order_id' => $orderId]
    );
}

function orders_update_status(int $orderId, string $status): array
{
    if (!in_array($status, orders_statuses(), true)) {
        return ['ok' => false, 'message' => 'Invalid order status.'];
    }

    $updated = db_execute(
        'UPDATE orders SET status = :status WHERE order_id = :order_id',
        ['status' => $status, 'order_id' => $orderId]
    );

    return $updated > 0
        ? ['ok' => true, 'message' => 'Order status updated.']
        : ['ok' => false, 'message' => 'Order was not found.'];
}
