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

if (!validation_has_errors($errors) && cart_remove_item((int) $user['user_id'], (int) $cartId)) {
    flash('success', 'Item removed from cart.');
} else {
    flash('error', 'Cart item could not be removed.');
}

redirect('cart.php');

