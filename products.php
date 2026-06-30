<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$errors = [];
$filters = catalog_filters_from_query($_GET, $errors);
$categories = catalog_categories();
$products = validation_has_errors($errors) ? [] : catalog_products($filters);

render_header('Products');
?>
<div class="page-heading">
    <div>
        <p class="eyebrow">Catalog</p>
        <h1>Products</h1>
        <p>Search, filter by category, and sort by price.</p>
    </div>
</div>

<?php render_errors($errors); ?>

<form class="panel filter-bar" method="get" action="<?= attr(url('products.php')) ?>">
    <label>
        Search
        <input type="search" name="q" value="<?= attr($filters['q'] ?? '') ?>" placeholder="Product name">
    </label>
    <label>
        Category
        <select name="category_id">
            <option value="">All categories</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= attr($category['category_id']) ?>"<?= selected($filters['category_id'] ?? '', $category['category_id']) ?>><?= e($category['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>
        Sort
        <select name="sort">
            <option value="">Newest</option>
            <option value="price_asc"<?= selected($filters['sort'] ?? '', 'price_asc') ?>>Price: Low to High</option>
            <option value="price_desc"<?= selected($filters['sort'] ?? '', 'price_desc') ?>>Price: High to Low</option>
        </select>
    </label>
    <button class="button-primary" type="submit">Apply</button>
</form>

<?php if ($products === []): ?>
    <div class="empty-state panel">No matching products found.</div>
<?php else: ?>
    <div class="grid product-grid">
        <?php foreach ($products as $product): ?>
            <?php render_product_card($product); ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php render_footer(); ?>

