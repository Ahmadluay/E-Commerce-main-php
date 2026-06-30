<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$admin = require_admin();
$errors = [];
$roles = ['customer', 'admin'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require_valid($_POST);
    $action = (string) ($_POST['action'] ?? '');
    $targetUserId = validate_id_field($_POST, 'user_id', 'User', $errors);

    if (!validation_has_errors($errors)) {
        if ($action === 'change_role') {
            $newRole = validate_enum_field($_POST, 'role', 'Role', $errors, $roles);
            if (!validation_has_errors($errors)) {
                $targetUser = auth_find_user_by_id((int) $targetUserId);
                if ($targetUser === null) {
                    flash('error', 'User was not found.');
                } elseif ($targetUser['role'] === $newRole) {
                    flash('success', 'User role updated.');
                } else {
                    $result = admin_change_user_role((int) $targetUserId, (string) $newRole);
                    flash($result['ok'] ? 'success' : 'error', $result['message']);
                }
                redirect('admin_users.php');
            }
        } elseif ($action === 'delete') {
            $result = admin_delete_user((int) $targetUserId, (int) $admin['user_id']);
            flash($result['ok'] ? 'success' : 'error', $result['message']);
            redirect('admin_users.php');
        } else {
            flash('error', 'Unknown user action.');
            redirect('admin_users.php');
        }
    }
}

$users = admin_users();

render_header('Admin Users');
?>
<section class="page-heading">
    <p class="eyebrow">Admin</p>
    <h1>Users</h1>
    <p>Manage customer and admin roles while protecting order history and admin continuity.</p>
</section>

<?php render_errors($errors); ?>

<section class="panel table-panel">
    <div class="section-heading">
        <h2>All Users</h2>
        <span><?= e(count($users)) ?> users</span>
    </div>

    <?php if ($users === []): ?>
        <div class="empty-state">No users are available yet.</div>
    <?php else: ?>
        <div class="responsive-table">
            <table>
                <thead>
                <tr>
                    <th>ID</th>
                    <th>User</th>
                    <th>Role</th>
                    <th>Orders</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $user): ?>
                    <?php
                    $isSelf = (int) $user['user_id'] === (int) $admin['user_id'];
                    $hasOrders = (int) $user['order_count'] > 0;
                    ?>
                    <tr>
                        <td><?= e($user['user_id']) ?></td>
                        <td>
                            <strong><?= e($user['full_name']) ?></strong>
                            <span class="table-subtext"><?= e($user['email']) ?></span>
                        </td>
                        <td>
                            <form class="inline-form" method="post" action="<?= attr(url('admin_users.php')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="change_role">
                                <input type="hidden" name="user_id" value="<?= attr($user['user_id']) ?>">
                                <select name="role" aria-label="Role for <?= attr($user['full_name']) ?>">
                                    <?php foreach ($roles as $role): ?>
                                        <option value="<?= attr($role) ?>"<?= selected($user['role'], $role) ?>><?= e(ucfirst($role)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="button button-small" type="submit">Save</button>
                            </form>
                        </td>
                        <td><?= e($user['order_count']) ?></td>
                        <td><?= e($user['created_at']) ?></td>
                        <td class="table-actions">
                            <?php if ($isSelf): ?>
                                <span class="status-badge status-muted">Current admin</span>
                            <?php endif; ?>
                            <?php if ($hasOrders): ?>
                                <span class="status-badge status-muted">Has orders</span>
                            <?php endif; ?>
                            <form method="post" action="<?= attr(url('admin_users.php')) ?>" onsubmit="return confirm('Delete this user?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="user_id" value="<?= attr($user['user_id']) ?>">
                                <button class="button button-danger button-small" type="submit" <?= $isSelf || $hasOrders ? 'disabled' : '' ?>>Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php render_footer(); ?>
