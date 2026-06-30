<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('cart.php');
}

csrf_require_valid($_POST);
$user = require_customer();
$errors = [];
$cartId = validate_id_field($_POST, 'cart_id', 'Cart item', $errors);
$quantity = validate_int_field($_POST, 'quantity', 'Quantity', $errors, 1);

if (!validation_has_errors($errors)) {
    $result = cart_update_quantity((int) $user['user_id'], (int) $cartId, (int) $quantity);
    flash($result['ok'] ? 'success' : 'error', $result['message']);
} else {
    flash('error', 'Enter a valid cart quantity.');
}

redirect('cart.php');

