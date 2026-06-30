<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$featured = catalog_featured_products(6);

render_header('Home');
?>
<section class="hero">
    <div>
        <p class="eyebrow">Database-backed PHP/MySQL storefront</p>
        <h1>Shop practical products for daily life.</h1>
        <p>Browse featured products, search the catalog, and move from cart to checkout with a persisted customer account.</p>
    </div>
    <div class="hero-panel">
        <form class="search-row" method="get" action="<?= attr(url('products.php')) ?>">
            <label>
                Search products
                <input type="search" name="q" placeholder="Headphones, mug, backpack">
            </label>
            <button class="button-primary" type="submit">Search</button>
        </form>
        <a class="button" href="<?= attr(url('products.php')) ?>">View All Products</a>
    </div>
</section>

<div class="section-header">
    <div>
        <p class="eyebrow">Featured</p>
        <h2>Latest products</h2>
    </div>
    <a class="button" href="<?= attr(url('products.php')) ?>">Browse catalog</a>
</div>

<?php if ($featured === []): ?>
    <div class="empty-state panel">No products are available yet.</div>
<?php else: ?>
    <div class="grid product-grid">
        <?php foreach ($featured as $product): ?>
            <?php render_product_card($product); ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php render_footer(); ?>

