<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$user = require_customer();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require_valid($_POST);
    $fullName = validate_required_string($_POST, 'full_name', 'Full name', $errors, 2, 100);
    $phone = validate_optional_string($_POST, 'phone', 'Phone', $errors, 20);
    $address = validate_optional_string($_POST, 'address', 'Address', $errors, 1000);

    if (!validation_has_errors($errors)) {
        db_execute(
            'UPDATE users SET full_name = :full_name, phone = :phone, address = :address WHERE user_id = :user_id',
            [
                'full_name' => $fullName,
                'phone' => $phone !== '' ? $phone : null,
                'address' => $address !== '' ? $address : null,
                'user_id' => (int) $user['user_id'],
            ]
        );
        flash('success', 'Profile updated.');
        redirect('profile.php');
    }
}

$user = auth_find_user_by_id((int) $user['user_id']);
$recentOrders = array_slice(orders_for_user((int) $user['user_id']), 0, 5);

render_header('Profile');
?>
<div class="two-column">
    <section class="panel">
        <p class="eyebrow">Profile</p>
        <h1>Your details</h1>
        <?php render_errors($errors); ?>
        <form class="form-grid" method="post" action="<?= attr(url('profile.php')) ?>">
            <?= csrf_field() ?>
            <label>Full name<input name="full_name" value="<?= attr($_POST['full_name'] ?? $user['full_name']) ?>" required><?= field_error($errors, 'full_name') ?></label>
            <label>Email<input value="<?= attr($user['email']) ?>" disabled></label>
            <label>Phone<input name="phone" value="<?= attr($_POST['phone'] ?? $user['phone']) ?>"><?= field_error($errors, 'phone') ?></label>
            <label>Address<textarea name="address"><?= e($_POST['address'] ?? $user['address']) ?></textarea><?= field_error($errors, 'address') ?></label>
            <button class="button-primary" type="submit">Save Profile</button>
        </form>
    </section>
    <aside class="summary-card">
        <h2>Recent orders</h2>
        <?php if ($recentOrders === []): ?>
            <p>No orders yet.</p>
        <?php else: ?>
            <?php foreach ($recentOrders as $order): ?>
                <p><a href="<?= attr(url('order_detail.php', ['order_id' => $order['order_id']])) ?>">Order #<?= e($order['order_id']) ?></a> - <?= e(format_money($order['total_amount'])) ?></p>
            <?php endforeach; ?>
        <?php endif; ?>
        <a class="button" href="<?= attr(url('order_history.php')) ?>">View Order History</a>
        <a class="button button-danger" href="<?= attr(url('logout.php')) ?>">Logout</a>
    </aside>
</div>
<?php render_footer(); ?>

