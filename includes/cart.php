<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/validation.php';

function cart_tax_rate(): float
{
    return max(0.0, (float) TAX_RATE);
}

function cart_get_items(int $userId, bool $forUpdate = false): array
{
    $sql = 'SELECT ci.cart_id, ci.user_id, ci.product_id, ci.quantity, ci.added_at,
                   p.name, p.price, p.stock_quantity, p.image_url,
                   c.name AS category_name,
                   (ci.quantity * p.price) AS line_subtotal
            FROM cart_items ci
            INNER JOIN products p ON p.product_id = ci.product_id
            LEFT JOIN categories c ON c.category_id = p.category_id
            WHERE ci.user_id = :user_id
            ORDER BY ci.added_at ASC, ci.cart_id ASC';

    if ($forUpdate) {
        $sql .= ' FOR UPDATE';
    }

    return db_fetch_all($sql, ['user_id' => $userId]);
}

function cart_items_for_user(int $userId): array
{
    return cart_get_items($userId);
}

if (!function_exists('cart_count')) {
    function cart_count(int $userId): int
    {
        $row = db_fetch(
            'SELECT COALESCE(SUM(quantity), 0) AS total
             FROM cart_items
             WHERE user_id = :user_id',
            ['user_id' => $userId]
        );

        return (int) ($row['total'] ?? 0);
    }
}

function cart_calculate_totals(array $items): array
{
    $subtotal = 0.0;

    foreach ($items as $item) {
        $subtotal += (float) $item['price'] * (int) $item['quantity'];
    }

    $subtotal = round($subtotal, 2);
    $tax = round($subtotal * cart_tax_rate(), 2);

    return [
        'subtotal' => $subtotal,
        'tax' => $tax,
        'total' => round($subtotal + $tax, 2),
    ];
}

function cart_totals(array $items): array
{
    return cart_calculate_totals($items);
}

function cart_quantity_error(int $quantity, int $stockQuantity): ?string
{
    if ($quantity < 1) {
        return 'Quantity must be at least 1.';
    }

    if ($quantity > $stockQuantity) {
        return 'Quantity cannot exceed available stock.';
    }

    return null;
}

function cart_add_item(int $userId, int $productId, int $quantity): array
{
    if ($quantity < 1) {
        return ['ok' => false, 'message' => 'Quantity must be at least 1.'];
    }

    return db_transaction(function () use ($userId, $productId, $quantity): array {
        $product = db_fetch(
            'SELECT product_id, name, stock_quantity
             FROM products
             WHERE product_id = :product_id
             FOR UPDATE',
            ['product_id' => $productId]
        );

        if ($product === null) {
            return ['ok' => false, 'message' => 'Product was not found.'];
        }

        $existing = db_fetch(
            'SELECT cart_id, quantity
             FROM cart_items
             WHERE user_id = :user_id AND product_id = :product_id
             FOR UPDATE',
            ['user_id' => $userId, 'product_id' => $productId]
        );

        $newQuantity = (int) ($existing['quantity'] ?? 0) + $quantity;
        $quantityError = cart_quantity_error($newQuantity, (int) $product['stock_quantity']);

        if ($quantityError !== null) {
            return ['ok' => false, 'message' => $quantityError];
        }

        if ($existing !== null) {
            db_execute(
                'UPDATE cart_items
                 SET quantity = :quantity
                 WHERE cart_id = :cart_id AND user_id = :user_id',
                ['quantity' => $newQuantity, 'cart_id' => (int) $existing['cart_id'], 'user_id' => $userId]
            );
        } else {
            db_execute(
                'INSERT INTO cart_items (user_id, product_id, quantity)
                 VALUES (:user_id, :product_id, :quantity)',
                ['user_id' => $userId, 'product_id' => $productId, 'quantity' => $newQuantity]
            );
        }

        return ['ok' => true, 'message' => 'Cart updated.', 'quantity' => $newQuantity];
    });
}

function cart_update_quantity(int $userId, int $cartId, int $quantity): array
{
    return db_transaction(function () use ($userId, $cartId, $quantity): array {
        $item = db_fetch(
            'SELECT ci.cart_id, ci.quantity, p.stock_quantity
             FROM cart_items ci
             INNER JOIN products p ON p.product_id = ci.product_id
             WHERE ci.cart_id = :cart_id AND ci.user_id = :user_id
             FOR UPDATE',
            ['cart_id' => $cartId, 'user_id' => $userId]
        );

        if ($item === null) {
            return ['ok' => false, 'message' => 'Cart item was not found.'];
        }

        $quantityError = cart_quantity_error($quantity, (int) $item['stock_quantity']);

        if ($quantityError !== null) {
            return ['ok' => false, 'message' => $quantityError];
        }

        db_execute(
            'UPDATE cart_items
             SET quantity = :quantity
             WHERE cart_id = :cart_id AND user_id = :user_id',
            ['quantity' => $quantity, 'cart_id' => $cartId, 'user_id' => $userId]
        );

        return ['ok' => true, 'message' => 'Cart quantity updated.'];
    });
}

function cart_update_item(int $userId, int $cartId, int $quantity): void
{
    $result = cart_update_quantity($userId, $cartId, $quantity);

    if (!$result['ok']) {
        throw new RuntimeException($result['message']);
    }
}

function cart_update_product(int $userId, int $productId, int $quantity): void
{
    $item = db_fetch(
        'SELECT cart_id
         FROM cart_items
         WHERE user_id = :user_id AND product_id = :product_id',
        ['user_id' => $userId, 'product_id' => $productId]
    );

    if ($item === null) {
        throw new RuntimeException('Cart item was not found.');
    }

    cart_update_item($userId, (int) $item['cart_id'], $quantity);
}

function cart_remove_item(int $userId, int $cartId): bool
{
    return db_execute(
        'DELETE FROM cart_items WHERE cart_id = :cart_id AND user_id = :user_id',
        ['cart_id' => $cartId, 'user_id' => $userId]
    ) > 0;
}

function cart_remove_product(int $userId, int $productId): bool
{
    return db_execute(
        'DELETE FROM cart_items WHERE user_id = :user_id AND product_id = :product_id',
        ['user_id' => $userId, 'product_id' => $productId]
    ) > 0;
}

function cart_clear(int $userId): void
{
    db_execute('DELETE FROM cart_items WHERE user_id = :user_id', ['user_id' => $userId]);
}

function cart_normalize_guest_items(array $guestItems): array
{
    $normalized = [];

    foreach ($guestItems as $item) {
        if (!is_array($item)) {
            continue;
        }

        $productId = filter_var($item['product_id'] ?? $item['productId'] ?? $item['id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($item['quantity'] ?? $item['qty'] ?? null, FILTER_VALIDATE_INT);

        if ($productId === false || $quantity === false || $productId < 1 || $quantity < 1) {
            continue;
        }

        $normalized[$productId] = ($normalized[$productId] ?? 0) + $quantity;
    }

    return $normalized;
}

function cart_merge_guest_items(int $userId, array $guestItems): array
{
    $items = cart_normalize_guest_items($guestItems);
    $result = ['merged' => 0, 'skipped' => 0, 'capped' => 0];

    if ($items === []) {
        return $result;
    }

    return db_transaction(function () use ($userId, $items, $result): array {
        foreach ($items as $productId => $quantity) {
            $product = db_fetch(
                'SELECT product_id, stock_quantity
                 FROM products
                 WHERE product_id = :product_id
                 FOR UPDATE',
                ['product_id' => (int) $productId]
            );

            if ($product === null || (int) $product['stock_quantity'] < 1) {
                $result['skipped']++;
                continue;
            }

            $existing = db_fetch(
                'SELECT cart_id, quantity
                 FROM cart_items
                 WHERE user_id = :user_id AND product_id = :product_id
                 FOR UPDATE',
                ['user_id' => $userId, 'product_id' => (int) $productId]
            );

            $desiredQuantity = (int) ($existing['quantity'] ?? 0) + (int) $quantity;
            $newQuantity = min($desiredQuantity, (int) $product['stock_quantity']);

            if ($newQuantity < $desiredQuantity) {
                $result['capped']++;
            }

            if ($existing !== null) {
                db_execute(
                    'UPDATE cart_items
                     SET quantity = :quantity
                     WHERE cart_id = :cart_id AND user_id = :user_id',
                    ['quantity' => $newQuantity, 'cart_id' => (int) $existing['cart_id'], 'user_id' => $userId]
                );
            } else {
                db_execute(
                    'INSERT INTO cart_items (user_id, product_id, quantity)
                     VALUES (:user_id, :product_id, :quantity)',
                    ['user_id' => $userId, 'product_id' => (int) $productId, 'quantity' => $newQuantity]
                );
            }

            $result['merged']++;
        }

        return $result;
    });
}
