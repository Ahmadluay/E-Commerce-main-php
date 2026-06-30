<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$user = require_customer();
$orderId = filter_var($_GET['order_id'] ?? null, FILTER_VALIDATE_INT);
$order = $orderId ? orders_get_for_user((int) $user['user_id'], (int) $orderId) : null;
$items = $order ? orders_items((int) $orderId) : [];

if ($order === null) {
    http_response_code(404);
}

render_header($order ? 'Order Confirmation' : 'Order Not Found');
?>
<?php if ($order === null): ?>
    <section class="empty-state panel">
        <h1>Order not found</h1>
        <p>The order does not exist or is not available for your account.</p>
        <a class="button-primary" href="<?= attr(url('cart.php')) ?>">Back to cart</a>
    </section>
<?php else: ?>
    <section class="panel detail-panel">
        <div class="page-heading">
            <div>
                <p class="eyebrow">Order placed</p>
                <h1>Thank you for your order.</h1>
                <p>Confirmation #<?= e($order['order_id']) ?> is saved to your account. Refreshing this page will not create another order.</p>
            </div>
        </div>
        <dl class="summary-list">
            <div>
                <dt>Status</dt>
                <dd><span class="status-badge status-<?= attr($order['status']) ?>"><?= e(ucfirst((string) $order['status'])) ?></span></dd>
            </div>
            <div>
                <dt>Order date</dt>
                <dd><?= e($order['order_date']) ?></dd>
            </div>
            <div>
                <dt>Total</dt>
                <dd><?= e(format_money($order['total_amount'])) ?></dd>
            </div>
            <div>
                <dt>Shipping</dt>
                <dd><?= nl2br(e($order['shipping_address'])) ?></dd>
            </div>
        </dl>
    </section>

    <section class="panel table-panel">
        <div class="section-heading">
            <h2>Purchased items</h2>
            <a class="button" href="<?= attr(url('products.php')) ?>">Continue shopping</a>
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
                        <td><a href="<?= attr(url('product_detail.php', ['id' => $item['product_id']])) ?>"><?= e($item['product_name']) ?></a></td>
                        <td><?= e(format_money($item['unit_price'])) ?></td>
                        <td><?= e($item['quantity']) ?></td>
                        <td><?= e(format_money((float) $item['unit_price'] * (int) $item['quantity'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>
<?php render_footer(); ?>
