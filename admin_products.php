<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_admin();

$errors = [];
$action = (string) ($_POST['action'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require_valid($_POST);

    if ($action === 'add' || $action === 'edit') {
        $validated = catalog_validate_product_payload($_POST);
        $errors = $validated['errors'];
        $productId = validate_optional_int_field($_POST, 'product_id', 'Product', $errors, 1);

        if ($action === 'edit' && $productId === null) {
            validation_add_error($errors, 'product_id', 'Choose a product to edit.');
        }

        if (!validation_has_errors($errors)) {
            if ($action === 'add') {
                catalog_create_product($validated['values']);
                flash('success', 'Product added.');
                redirect('admin_products.php');
            }

            $existingProduct = catalog_get_product((int) $productId);
            if ($existingProduct === null) {
                flash('error', 'Product was not found.');
            } else {
                catalog_update_product((int) $productId, $validated['values']);
                flash('success', 'Product updated.');
            }
            redirect('admin_products.php');
        }
    } elseif ($action === 'delete') {
        $productId = validate_id_field($_POST, 'product_id', 'Product', $errors);
        $confirmed = (string) ($_POST['confirm_delete'] ?? '') === '1';

        if (!validation_has_errors($errors)) {
            $result = admin_delete_product((int) $productId, $confirmed);
            flash($result['ok'] ? 'success' : 'error', $result['message']);
            redirect('admin_products.php');
        }
    } else {
        flash('error', 'Unknown product action.');
        redirect('admin_products.php');
    }
}

$categories = catalog_categories();
$products = db_fetch_all(
    'SELECT p.product_id, p.name, p.description, p.price, p.stock_quantity, p.image_url,
            p.category_id, p.created_at, c.name AS category_name,
            (SELECT COUNT(*) FROM order_items oi WHERE oi.product_id = p.product_id) AS order_reference_count
     FROM products p
     LEFT JOIN categories c ON c.category_id = p.category_id
     ORDER BY p.created_at DESC, p.product_id DESC'
);

$editId = (int) ($_GET['edit_id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'edit') {
    $editId = (int) ($_POST['product_id'] ?? 0);
}
$editProduct = $editId > 0 ? catalog_get_product($editId) : null;
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $editId > 0 && $editProduct === null) {
    flash('error', 'Product was not found.');
    redirect('admin_products.php');
}

$formProduct = $editProduct ?? [
    'product_id' => '',
    'name' => '',
    'description' => '',
    'price' => '',
    'stock_quantity' => '0',
    'image_url' => '',
    'category_id' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'add' || $action === 'edit')) {
    $formProduct = array_merge($formProduct, $_POST);
}

render_header('Admin Products');
?>
<section class="page-heading">
    <p class="eyebrow">Admin</p>
    <h1>Products</h1>
    <p>Add, edit, and remove catalog products while preserving historical order records.</p>
</section>

<?php render_errors($errors); ?>

<section class="management-grid">
    <form class="panel form-panel" method="post" action="<?= attr(url('admin_products.php')) ?>">
        <h2><?= $editProduct ? 'Edit Product' : 'Add Product' ?></h2>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $editProduct ? 'edit' : 'add' ?>">
        <input type="hidden" name="product_id" value="<?= attr($formProduct['product_id'] ?? '') ?>">

        <label for="name">Name</label>
        <input id="name" name="name" type="text" value="<?= attr($formProduct['name'] ?? '') ?>" required maxlength="150">
        <?= field_error($errors, 'name') ?>

        <label for="description">Description</label>
        <textarea id="description" name="description" rows="4"><?= e($formProduct['description'] ?? '') ?></textarea>
        <?= field_error($errors, 'description') ?>

        <div class="form-row">
            <div>
                <label for="price">Price</label>
                <input id="price" name="price" type="number" min="0.01" step="0.01" value="<?= attr($formProduct['price'] ?? '') ?>" required>
                <?= field_error($errors, 'price') ?>
            </div>
            <div>
                <label for="stock_quantity">Stock</label>
                <input id="stock_quantity" name="stock_quantity" type="number" min="0" step="1" value="<?= attr($formProduct['stock_quantity'] ?? '0') ?>" required>
                <?= field_error($errors, 'stock_quantity') ?>
            </div>
        </div>

        <label for="image_url">Image URL</label>
        <input id="image_url" name="image_url" type="text" value="<?= attr($formProduct['image_url'] ?? '') ?>" maxlength="255">
        <?= field_error($errors, 'image_url') ?>

        <label for="category_id">Category</label>
        <select id="category_id" name="category_id">
            <option value="">Uncategorized</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= attr($category['category_id']) ?>"<?= selected($formProduct['category_id'] ?? '', $category['category_id']) ?>>
                    <?= e($category['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= field_error($errors, 'category_id') ?>

        <div class="form-actions">
            <button class="button button-primary" type="submit"><?= $editProduct ? 'Save Product' : 'Add Product' ?></button>
            <?php if ($editProduct): ?>
                <a class="button" href="<?= attr(url('admin_products.php')) ?>">Cancel Edit</a>
            <?php endif; ?>
        </div>
    </form>

    <section class="panel table-panel">
        <div class="section-heading">
            <h2>Catalog</h2>
            <span><?= e(count($products)) ?> products</span>
        </div>

        <?php if ($products === []): ?>
            <div class="empty-state">No products are available yet.</div>
        <?php else: ?>
            <div class="responsive-table">
                <table>
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Category</th>
                        <th>Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td><?= e($product['product_id']) ?></td>
                            <td>
                                <strong><?= e($product['name']) ?></strong>
                                <?php if ((int) $product['order_reference_count'] > 0): ?>
                                    <span class="status-badge status-muted">In orders</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e(format_money($product['price'])) ?></td>
                            <td><?= e($product['stock_quantity']) ?></td>
                            <td><?= e($product['category_name'] ?? 'Uncategorized') ?></td>
                            <td class="table-actions">
                                <a class="button button-small" href="<?= attr(url('admin_products.php', ['edit_id' => $product['product_id']])) ?>">Edit</a>
                                <form method="post" action="<?= attr(url('admin_products.php')) ?>" onsubmit="return confirm('Delete this product?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="product_id" value="<?= attr($product['product_id']) ?>">
                                    <input type="hidden" name="confirm_delete" value="1">
                                    <button class="button button-danger button-small" type="submit" <?= (int) $product['order_reference_count'] > 0 ? 'disabled' : '' ?>>Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</section>
<?php render_footer(); ?>
