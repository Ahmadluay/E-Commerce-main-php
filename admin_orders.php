<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_admin();

$errors = [];
$statuses = orders_statuses();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require_valid($_POST);
    $orderId = validate_id_field($_POST, 'order_id', 'Order', $errors);
    $status = validate_enum_field($_POST, 'status', 'Status', $errors, $statuses);

    if (!validation_has_errors($errors)) {
        $existingOrder = orders_admin_get((int) $orderId);
        if ($existingOrder === null) {
            flash('error', 'Order was not found.');
        } elseif ($existingOrder['status'] === $status) {
            flash('success', 'Order status updated.');
        } else {
            $result = orders_update_status((int) $orderId, (string) $status);
            flash($result['ok'] ? 'success' : 'error', $result['message']);
        }
        redirect('admin_orders.php?order_id=' . (int) $orderId);
    }
}

$orders = orders_admin_list();
$detailId = (int) ($_GET['order_id'] ?? 0);
$detailOrder = $detailId > 0 ? orders_admin_get($detailId) : null;
$detailItems = $detailOrder ? orders_items($detailId) : [];

if ($detailId > 0 && $detailOrder === null) {
    flash('error', 'Order detail was not found.');
    redirect('admin_orders.php');
}

render_header('Admin Orders');
?>
<section class="page-heading">
    <p class="eyebrow">Admin</p>
    <h1>Orders</h1>
    <p>Review customer orders, inspect line items, and update fulfillment status.</p>
</section>

<?php render_errors($errors); ?>

<?php if ($detailOrder): ?>
    <section class="panel detail-panel">
        <div class="section-heading">
            <h2>Order #<?= e($detailOrder['order_id']) ?></h2>
            <a class="button button-small" href="<?= attr(url('admin_orders.php')) ?>">Close Detail</a>
        </div>
        <dl class="summary-list">
            <div><dt>Customer</dt><dd><?= e($detailOrder['customer_name']) ?> (<?= e($detailOrder['customer_email']) ?>)</dd></div>
            <div><dt>Date</dt><dd><?= e($detailOrder['order_date']) ?></dd></div>
            <div><dt>Status</dt><dd><span class="status-badge status-<?= attr($detailOrder['status']) ?>"><?= e(ucfirst($detailOrder['status'])) ?></span></dd></div>
            <div><dt>Total</dt><dd><?= e(format_money($detailOrder['total_amount'])) ?></dd></div>
            <div><dt>Shipping</dt><dd><?= nl2br(e($detailOrder['shipping_address'])) ?></dd></div>
        </dl>

        <?php if ($detailItems === []): ?>
            <div class="empty-state">No line items were found for this order.</div>
        <?php else: ?>
            <div class="responsive-table">
                <table>
                    <thead>
                    <tr>
                        <th>Product</th>
                        <th>Quantity</th>
                        <th>Unit Price</th>
                        <th>Line Total</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($detailItems as $item): ?>
                        <tr>
                            <td><?= e($item['product_name'] ?? 'Deleted product') ?></td>
                            <td><?= e($item['quantity']) ?></td>
                            <td><?= e(format_money($item['unit_price'])) ?></td>
                            <td><?= e(format_money((float) $item['unit_price'] * (int) $item['quantity'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<section class="panel table-panel">
    <div class="section-heading">
        <h2>All Orders</h2>
        <span><?= e(count($orders)) ?> orders</span>
    </div>

    <?php if ($orders === []): ?>
        <div class="empty-state">No orders are available yet.</div>
    <?php else: ?>
        <div class="responsive-table">
            <table>
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td>#<?= e($order['order_id']) ?></td>
                        <td>
                            <strong><?= e($order['customer_name']) ?></strong>
                            <span class="table-subtext"><?= e($order['customer_email']) ?></span>
                        </td>
                        <td><?= e($order['order_date']) ?></td>
                        <td><?= e(format_money($order['total_amount'])) ?></td>
                        <td>
                            <form class="inline-form" method="post" action="<?= attr(url('admin_orders.php')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="order_id" value="<?= attr($order['order_id']) ?>">
                                <select name="status" aria-label="Status for order <?= attr($order['order_id']) ?>">
                                    <?php foreach ($statuses as $status): ?>
                                        <option value="<?= attr($status) ?>"<?= selected($order['status'], $status) ?>><?= e(ucfirst($status)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="button button-small" type="submit">Update</button>
                            </form>
                        </td>
                        <td><a class="button button-small" href="<?= attr(url('admin_orders.php', ['order_id' => $order['order_id']])) ?>">View</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php render_footer(); ?>
