<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$user = require_customer();
$orderId = filter_var($_GET['order_id'] ?? null, FILTER_VALIDATE_INT);
$order = $orderId ? orders_get_for_user((int) $user['user_id'], (int) $orderId) : null;
$items = $order ? orders_items((int) $order['order_id']) : [];

render_header('Order Detail');
?>
<?php if (!$order): ?>
    <div class="empty-state panel">Order not found.</div>
<?php else: ?>
    <section class="panel">
        <p class="eyebrow">Order Detail</p>
        <h1>Order #<?= e($order['order_id']) ?></h1>
        <dl class="summary-list">
            <div><dt>Date</dt><dd><?= e($order['order_date']) ?></dd></div>
            <div><dt>Status</dt><dd><span class="status-badge status-<?= attr($order['status']) ?>"><?= e(ucfirst($order['status'])) ?></span></dd></div>
            <div><dt>Total</dt><dd><?= e(format_money($order['total_amount'])) ?></dd></div>
            <div><dt>Shipping</dt><dd><?= nl2br(e($order['shipping_address'])) ?></dd></div>
        </dl>
    </section>
    <div class="table-wrap">
        <?php if ($items === []): ?>
            <div class="empty-state panel">No line items were found for this order.</div>
        <?php else: ?>
            <table>
                <thead><tr><th>Product</th><th>Quantity</th><th>Unit Price</th><th>Line Total</th></tr></thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td><?= e($item['product_name']) ?></td>
                            <td><?= e($item['quantity']) ?></td>
                            <td><?= e(format_money($item['unit_price'])) ?></td>
                            <td><?= e(format_money((float) $item['unit_price'] * (int) $item['quantity'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
<?php endif; ?>
<?php render_footer(); ?>
