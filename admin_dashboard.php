<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_admin();

$counts = admin_dashboard_counts();

render_header('Admin Dashboard');
?>
<section class="page-heading">
    <p class="eyebrow">Admin</p>
    <h1>Dashboard</h1>
    <p>Store totals are loaded from the database and update as products, orders, users, and messages change.</p>
</section>

<section class="stats-grid" aria-label="Store summary">
    <article class="stat-card">
        <span class="stat-label">Products</span>
        <strong><?= e($counts['products']) ?></strong>
        <a href="<?= attr(url('admin_products.php')) ?>">Manage catalog</a>
    </article>
    <article class="stat-card">
        <span class="stat-label">Orders</span>
        <strong><?= e($counts['orders']) ?></strong>
        <a href="<?= attr(url('admin_orders.php')) ?>">Review orders</a>
    </article>
    <article class="stat-card">
        <span class="stat-label">Users</span>
        <strong><?= e($counts['users']) ?></strong>
        <a href="<?= attr(url('admin_users.php')) ?>">Manage users</a>
    </article>
    <article class="stat-card">
        <span class="stat-label">Unread Messages</span>
        <strong><?= e($counts['unread_messages']) ?></strong>
        <a href="<?= attr(url('admin_messages.php')) ?>">Open inbox</a>
    </article>
</section>

<section class="admin-actions">
    <h2>Quick Links</h2>
    <div class="action-grid">
        <a class="button button-primary" href="<?= attr(url('admin_products.php')) ?>">Add or Edit Products</a>
        <a class="button" href="<?= attr(url('admin_orders.php')) ?>">Update Order Status</a>
        <a class="button" href="<?= attr(url('admin_users.php')) ?>">Review User Roles</a>
        <a class="button" href="<?= attr(url('admin_messages.php')) ?>">Read Contact Messages</a>
    </div>
</section>
<?php render_footer(); ?>
