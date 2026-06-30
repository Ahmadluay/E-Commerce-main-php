<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$productId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$product = $productId ? catalog_get_product((int) $productId) : null;

if (!$product) {
    http_response_code(404);
}

render_header($product ? $product['name'] : 'Product Not Found');
?>
<?php if (!$product): ?>
    <div class="empty-state panel">
        <h1>Product not found</h1>
        <p>The requested product is unavailable or was removed.</p>
        <a class="button" href="<?= attr(url('products.php')) ?>">Back to Products</a>
    </div>
<?php else: ?>
    <div class="two-column">
        <div class="detail-media">
            <img src="<?= attr(url(product_image($product))) ?>" alt="<?= attr($product['name']) ?>">
        </div>
        <section class="panel">
            <p class="eyebrow"><?= e($product['category_name'] ?? 'Uncategorized') ?></p>
            <h1><?= e($product['name']) ?></h1>
            <p class="price"><?= e(format_money($product['price'])) ?></p>
            <p><?= nl2br(e($product['description'] ?? '')) ?></p>
            <?php if ((int) $product['stock_quantity'] > 0): ?>
                <p class="stock"><?= e($product['stock_quantity']) ?> in stock</p>
                <form class="form-grid" method="post" action="<?= attr(url('add_to_cart.php')) ?>" data-cart-form data-guest="<?= is_logged_in() ? '0' : '1' ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= attr($product['product_id']) ?>">
                    <input type="hidden" name="return_to" value="<?= attr('product_detail.php?id=' . $product['product_id']) ?>">
                    <label>
                        Quantity
                        <input type="number" name="quantity" min="1" max="<?= attr($product['stock_quantity']) ?>" value="1" data-quantity-input>
                    </label>
                    <button class="button-primary" type="submit">Add to Cart</button>
                </form>
            <?php else: ?>
                <p class="stock stock-empty">Out of stock</p>
            <?php endif; ?>
            <p><a href="<?= attr(url('products.php')) ?>">Back to Products</a></p>
        </section>
    </div>
<?php endif; ?>
<?php render_footer(); ?>
