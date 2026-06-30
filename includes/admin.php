<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/catalog.php';
require_once __DIR__ . '/messages.php';

function admin_dashboard_counts(): array
{
    $products = db_fetch('SELECT COUNT(*) AS total FROM products');
    $orders = db_fetch('SELECT COUNT(*) AS total FROM orders');
    $users = db_fetch('SELECT COUNT(*) AS total FROM users');

    return [
        'products' => (int) ($products['total'] ?? 0),
        'orders' => (int) ($orders['total'] ?? 0),
        'users' => (int) ($users['total'] ?? 0),
        'unread_messages' => messages_unread_count(),
    ];
}

function admin_users(): array
{
    return db_fetch_all(
        'SELECT u.user_id, u.full_name, u.email, u.phone, u.address, u.role, u.created_at,
                COUNT(o.order_id) AS order_count
         FROM users u
         LEFT JOIN orders o ON o.user_id = u.user_id
         GROUP BY u.user_id, u.full_name, u.email, u.phone, u.address, u.role, u.created_at
         ORDER BY u.created_at DESC, u.user_id DESC'
    );
}

function admin_change_user_role(int $targetUserId, string $newRole): array
{
    $guard = auth_can_change_user_role($targetUserId, $newRole);

    if (!$guard['allowed']) {
        return ['ok' => false, 'message' => $guard['message']];
    }

    $updated = db_execute(
        'UPDATE users SET role = :role WHERE user_id = :user_id',
        ['role' => $newRole, 'user_id' => $targetUserId]
    );

    return $updated > 0
        ? ['ok' => true, 'message' => 'User role updated.']
        : ['ok' => false, 'message' => 'User was not found.'];
}

function admin_delete_user(int $targetUserId, int $currentAdminId): array
{
    $guard = auth_can_delete_user($targetUserId, $currentAdminId);

    if (!$guard['allowed']) {
        return ['ok' => false, 'message' => $guard['message']];
    }

    $deleted = db_execute('DELETE FROM users WHERE user_id = :user_id', ['user_id' => $targetUserId]);

    return $deleted > 0
        ? ['ok' => true, 'message' => 'User deleted.']
        : ['ok' => false, 'message' => 'User was not found.'];
}

function admin_delete_product(int $productId, bool $confirmed): array
{
    $product = catalog_get_product($productId);

    if ($product === null) {
        return ['ok' => false, 'message' => 'Product was not found.'];
    }

    if (!$confirmed) {
        return ['ok' => false, 'message' => 'Product deletion requires confirmation.'];
    }

    if (catalog_product_has_order_items($productId)) {
        return ['ok' => false, 'message' => 'Products referenced by past orders cannot be deleted.'];
    }

    db_transaction(function () use ($productId): void {
        db_execute('DELETE FROM cart_items WHERE product_id = :product_id', ['product_id' => $productId]);
        db_execute('DELETE FROM products WHERE product_id = :product_id', ['product_id' => $productId]);
    });

    return ['ok' => true, 'message' => 'Product deleted.'];
}
