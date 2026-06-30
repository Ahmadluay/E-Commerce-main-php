<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$user = require_customer();
$orders = orders_for_user((int) $user['user_id']);

render_header('Order History');
?>
<div class="page-heading">
    <div>
        <p class="eyebrow">Orders</p>
        <h1>Order history</h1>
    </div>
</div>
<?php if ($orders === []): ?>
    <div class="empty-state panel">No orders have been placed yet.</div>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>ID</th><th>Date</th><th>Total</th><th>Status</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td>#<?= e($order['order_id']) ?></td>
                        <td><?= e($order['order_date']) ?></td>
                        <td><?= e(format_money($order['total_amount'])) ?></td>
                        <td><span class="status-badge status-<?= attr($order['status']) ?>"><?= e(ucfirst($order['status'])) ?></span></td>
                        <td><a class="button" href="<?= attr(url('order_detail.php', ['order_id' => $order['order_id']])) ?>">Details</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php render_footer(); ?>
