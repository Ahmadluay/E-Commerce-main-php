<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/escape.php';

function auth_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => SESSION_COOKIE_SECURE,
        'httponly' => true,
        'samesite' => SESSION_COOKIE_SAMESITE,
    ]);
    session_start();
}

function auth_current_user_id(): ?int
{
    auth_start_session();

    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

function current_user_id(): ?int
{
    return auth_current_user_id();
}

function auth_find_user_by_id(int $userId): ?array
{
    return db_fetch(
        'SELECT user_id, full_name, email, password, phone, address, role, created_at
         FROM users
         WHERE user_id = :user_id',
        ['user_id' => $userId]
    );
}

function auth_find_user_by_email(string $email): ?array
{
    return db_fetch(
        'SELECT user_id, full_name, email, password, phone, address, role, created_at
         FROM users
         WHERE email = :email',
        ['email' => strtolower(trim($email))]
    );
}

function auth_current_user(): ?array
{
    $userId = auth_current_user_id();

    if ($userId === null) {
        return null;
    }

    return auth_find_user_by_id($userId);
}

function auth_is_logged_in(): bool
{
    return auth_current_user_id() !== null;
}

function auth_is_admin(): bool
{
    $user = auth_current_user();

    return $user !== null && $user['role'] === 'admin';
}

function auth_is_customer(): bool
{
    $user = auth_current_user();

    return $user !== null && $user['role'] === 'customer';
}

function is_customer(): bool
{
    return auth_is_customer();
}

function auth_login(array $user): void
{
    auth_start_session();
    session_regenerate_id(true);

    $_SESSION['user_id'] = (int) $user['user_id'];
    $_SESSION['user_name'] = (string) $user['full_name'];
    $_SESSION['user_role'] = (string) $user['role'];
}

function auth_attempt_login(string $email, string $password): ?array
{
    $user = auth_find_user_by_email($email);

    if ($user === null || !password_verify($password, (string) $user['password'])) {
        return null;
    }

    auth_login($user);

    return $user;
}

function auth_logout(): void
{
    auth_start_session();
    $_SESSION = [];
    session_regenerate_id(true);
}

function auth_create_customer(array $data): int
{
    db_execute(
        'INSERT INTO users (full_name, email, password, phone, address, role)
         VALUES (:full_name, :email, :password, :phone, :address, "customer")',
        [
            'full_name' => trim((string) $data['full_name']),
            'email' => strtolower(trim((string) $data['email'])),
            'password' => password_hash((string) $data['password'], PASSWORD_DEFAULT),
            'phone' => trim((string) ($data['phone'] ?? '')) ?: null,
            'address' => trim((string) ($data['address'] ?? '')) ?: null,
        ]
    );

    return db_insert_id();
}

function auth_register_customer(array $data): int
{
    return auth_create_customer($data);
}

function auth_set_flash(string $type, string $message): void
{
    auth_start_session();
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function set_flash(string $type, string $message): void
{
    auth_set_flash($type, $message);
}

function auth_take_flash(): array
{
    auth_start_session();
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return is_array($messages) ? $messages : [];
}

function render_flash_messages(): void
{
    foreach (consume_flash() as $message) {
        $type = preg_replace('/[^a-z0-9_-]/i', '', (string) ($message['type'] ?? 'info')) ?: 'info';
        echo '<div class="alert alert--' . e_attr($type) . '" role="status">';
        echo e($message['message'] ?? '');
        echo '</div>';
    }
}

function auth_current_request_path(): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? 'index.php';

    return str_starts_with($uri, '/') ? $uri : '/' . $uri;
}

function auth_safe_return_to(?string $returnTo, string $fallback = 'index.php'): string
{
    $returnTo = trim((string) $returnTo);

    if ($returnTo === '' || preg_match('/^[a-z][a-z0-9+.-]*:/i', $returnTo) === 1 || str_starts_with($returnTo, '//')) {
        return $fallback;
    }

    return $returnTo;
}

function auth_redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function auth_require_login(string $loginPath = 'login.php'): void
{
    if (auth_is_logged_in()) {
        return;
    }

    auth_redirect($loginPath . '?return_to=' . rawurlencode(auth_current_request_path()));
}

function auth_require_customer(string $loginPath = 'login.php'): void
{
    auth_require_login($loginPath);

    if (!auth_is_customer()) {
        http_response_code(403);
        exit('Customer access required.');
    }
}

function auth_require_admin(string $loginPath = 'login.php'): void
{
    auth_require_login($loginPath);

    if (!auth_is_admin()) {
        http_response_code(403);
        exit('Admin access required.');
    }
}

function auth_user_has_orders(int $userId): bool
{
    $row = db_fetch('SELECT COUNT(*) AS total FROM orders WHERE user_id = :user_id', ['user_id' => $userId]);

    return (int) ($row['total'] ?? 0) > 0;
}

function auth_admin_count(): int
{
    $row = db_fetch('SELECT COUNT(*) AS total FROM users WHERE role = "admin"');

    return (int) ($row['total'] ?? 0);
}

function auth_user_is_admin(int $userId): bool
{
    $row = db_fetch('SELECT role FROM users WHERE user_id = :user_id', ['user_id' => $userId]);

    return $row !== null && $row['role'] === 'admin';
}

function auth_is_final_admin(int $userId): bool
{
    return auth_user_is_admin($userId) && auth_admin_count() <= 1;
}

function auth_can_change_user_role(int $targetUserId, string $newRole): array
{
    if (!in_array($newRole, ['customer', 'admin'], true)) {
        return ['allowed' => false, 'message' => 'Invalid role selected.'];
    }

    if ($newRole !== 'admin' && auth_is_final_admin($targetUserId)) {
        return ['allowed' => false, 'message' => 'At least one admin account must remain.'];
    }

    return ['allowed' => true, 'message' => 'Role change allowed.'];
}

function auth_can_delete_user(int $targetUserId, int $currentAdminId): array
{
    if ($targetUserId === $currentAdminId) {
        return ['allowed' => false, 'message' => 'You cannot delete your own admin account.'];
    }

    if (auth_user_has_orders($targetUserId)) {
        return ['allowed' => false, 'message' => 'Users with orders cannot be deleted.'];
    }

    if (auth_is_final_admin($targetUserId)) {
        return ['allowed' => false, 'message' => 'At least one admin account must remain.'];
    }

    return ['allowed' => true, 'message' => 'User deletion allowed.'];
}

function auth_user_owns_cart_item(int $userId, int $cartId): bool
{
    $row = db_fetch(
        'SELECT cart_id FROM cart_items WHERE cart_id = :cart_id AND user_id = :user_id',
        ['cart_id' => $cartId, 'user_id' => $userId]
    );

    return $row !== null;
}

function auth_user_owns_order(int $userId, int $orderId): bool
{
    $row = db_fetch(
        'SELECT order_id FROM orders WHERE order_id = :order_id AND user_id = :user_id',
        ['order_id' => $orderId, 'user_id' => $userId]
    );

    return $row !== null;
}

function redirect(string $path): never
{
    auth_redirect($path);
}

function flash(string $type, string $message): void
{
    auth_set_flash($type, $message);
}

function consume_flash(): array
{
    return auth_take_flash();
}

function current_user(): ?array
{
    return auth_current_user();
}

function is_logged_in(): bool
{
    return auth_is_logged_in();
}

function is_admin(): bool
{
    return auth_is_admin();
}

function login_user(array $user): void
{
    auth_login($user);
}

function logout_user(): void
{
    auth_logout();
}

function require_login(string $returnTo = ''): array
{
    if (!auth_is_logged_in()) {
        $target = $returnTo !== '' ? $returnTo : auth_current_request_path();
        flash('error', 'Please log in to continue.');
        auth_redirect('login.php?return_to=' . rawurlencode($target));
    }

    return auth_current_user();
}

function require_customer(): array
{
    $user = require_login(auth_current_request_path());
    if ($user['role'] !== 'customer') {
        flash('error', 'Customer access is required.');
        auth_redirect('index.php');
    }

    return $user;
}

function require_admin(): array
{
    $user = require_login(auth_current_request_path());
    if ($user['role'] !== 'admin') {
        flash('error', 'Admin access is required.');
        auth_redirect('index.php');
    }

    return $user;
}

function user_has_orders(int $userId): bool
{
    return auth_user_has_orders($userId);
}

function admin_count(): int
{
    return auth_admin_count();
}

function can_delete_user(int $targetUserId, int $currentUserId, string &$reason): bool
{
    $result = auth_can_delete_user($targetUserId, $currentUserId);
    $reason = (string) $result['message'];

    return (bool) $result['allowed'];
}
