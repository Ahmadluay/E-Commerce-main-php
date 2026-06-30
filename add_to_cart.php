<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('products.php');
}

csrf_require_valid($_POST);
$user = require_customer();
$errors = [];
$productId = validate_id_field($_POST, 'product_id', 'Product', $errors);
$quantity = validate_int_field($_POST, 'quantity', 'Quantity', $errors, 1);
$returnTo = auth_safe_return_to($_POST['return_to'] ?? 'cart.php', 'cart.php');

if (!validation_has_errors($errors)) {
    $result = cart_add_item((int) $user['user_id'], (int) $productId, (int) $quantity);
    flash($result['ok'] ? 'success' : 'error', $result['message']);
} else {
    flash('error', 'Choose a valid product quantity.');
}

redirect($returnTo);

