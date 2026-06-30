<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$user = require_customer();
$items = cart_get_items((int) $user['user_id']);

if ($items === [] && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    flash('warning', 'Your cart is empty.');
    redirect('cart.php');
}

$totals = $items === [] ? ['subtotal' => 0, 'tax' => 0, 'total' => 0] : cart_calculate_totals($items);
$shippingAddress = trim((string) ($user['address'] ?? ''));
$errors = [];
$checkoutToken = $_SERVER['REQUEST_METHOD'] === 'POST' ? null : orders_create_checkout_token((int) $user['user_id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require_valid($_POST);
    $submittedToken = (string) ($_POST['checkout_token'] ?? '');

    if ($shippingAddress === '') {
        validation_add_error($errors, 'address', 'Add a shipping address to your profile before checkout.');
    }

    if ($submittedToken === '') {
        validation_add_error($errors, 'checkout', 'Checkout session expired. Please review your cart again.');
    }

    if (!validation_has_errors($errors)) {
        $result = orders_place_from_cart((int) $user['user_id'], $submittedToken);

        if ($result['ok']) {
            flash('success', !empty($result['idempotent']) ? 'Order confirmation reopened.' : 'Order placed successfully.');
            redirect('order_confirmation.php?order_id=' . rawurlencode((string) $result['order_id']));
        }

        validation_add_error($errors, 'checkout', (string) $result['message']);
    }

    $items = cart_get_items((int) $user['user_id']);
    if ($items === []) {
        flash('warning', 'Your cart is empty.');
        redirect('cart.php');
    }

    $totals = cart_calculate_totals($items);
    $checkoutToken = orders_create_checkout_token((int) $user['user_id']);
}

render_header('Checkout');
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">Review</p>
        <h1>Checkout</h1>
        <p>Confirm your shipping address and order total before placing the order.</p>
    </div>
</section>

<?php render_errors($errors); ?>

<div class="management-grid">
    <section class="panel table-panel">
        <div class="section-heading">
            <h2>Order items</h2>
            <a class="button" href="<?= attr(url('cart.php')) ?>">Back to cart</a>
        </div>
        <div class="responsive-table">
            <table>
                <thead>
                <tr>
                    <th>Product</th>
                    <th>Unit price</th>
                    <th>Quantity</th>
                    <th>Line total</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= e($item['name']) ?></td>
                        <td><?= e(format_money($item['price'])) ?></td>
                        <td><?= e($item['quantity']) ?></td>
                        <td><?= e(format_money((float) $item['price'] * (int) $item['quantity'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <aside class="panel detail-panel">
        <h2>Shipping and total</h2>
        <div>
            <h3>Shipping address</h3>
            <?php if ($shippingAddress === ''): ?>
                <div class="alert alert-warning">
                    <p>Add an address to your profile before placing an order.</p>
                    <a href="<?= attr(url('profile.php')) ?>">Update profile</a>
                </div>
            <?php else: ?>
                <p><?= nl2br(e($shippingAddress)) ?></p>
            <?php endif; ?>
        </div>
        <dl class="summary-list">
            <div>
                <dt>Subtotal</dt>
                <dd><?= e(format_money($totals['subtotal'])) ?></dd>
            </div>
            <div>
                <dt>Tax</dt>
                <dd><?= e(format_money($totals['tax'])) ?></dd>
            </div>
            <div>
                <dt>Total</dt>
                <dd><strong><?= e(format_money($totals['total'])) ?></strong></dd>
            </div>
        </dl>
        <form method="post" action="<?= attr(url('checkout.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="checkout_token" value="<?= attr($checkoutToken ?? '') ?>">
            <button class="button-primary" type="submit" <?= $shippingAddress === '' || $checkoutToken === null ? 'disabled' : '' ?>>Place Order</button>
        </form>
    </aside>
</div>
<?php render_footer(); ?>
