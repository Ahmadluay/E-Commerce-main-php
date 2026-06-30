<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$user = current_user();
$isCustomer = $user !== null && $user['role'] === 'customer';
$items = $isCustomer ? cart_get_items((int) $user['user_id']) : [];
$totals = $isCustomer ? cart_calculate_totals($items) : ['subtotal' => 0, 'tax' => 0, 'total' => 0];
$guestProducts = [];

if (!$isCustomer) {
    foreach (catalog_products() as $product) {
        $guestProducts[(string) $product['product_id']] = [
            'name' => (string) $product['name'],
            'price' => format_money($product['price']),
            'price_value' => (float) $product['price'],
            'image_url' => url(product_image($product)),
            'stock_quantity' => (int) $product['stock_quantity'],
        ];
    }
}

render_header('Cart');
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">Checkout</p>
        <h1>Your cart</h1>
        <p>Review quantities, remove items, and continue to checkout.</p>
    </div>
</section>

<?php if (!$isCustomer): ?>
    <section
        class="panel cart-guest-panel"
        data-guest-cart-page
        data-products="<?= attr(json_encode($guestProducts, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)) ?>"
    >
        <div class="section-heading">
            <h2>Guest cart</h2>
            <a class="button" href="<?= attr(url('products.php')) ?>">Continue shopping</a>
        </div>
        <div class="cart-list" data-guest-cart-list></div>
        <dl class="summary-list" data-guest-cart-summary hidden>
            <div>
                <dt>Subtotal</dt>
                <dd data-guest-cart-subtotal>$0.00</dd>
            </div>
            <div>
                <dt>Tax</dt>
                <dd data-guest-cart-tax>$0.00</dd>
            </div>
            <div>
                <dt>Total</dt>
                <dd data-guest-cart-total>$0.00</dd>
            </div>
        </dl>
        <div class="form-actions">
            <a class="button-primary" href="<?= attr(url('login.php', ['return_to' => 'cart.php'])) ?>">Log in to checkout</a>
        </div>
    </section>
<?php elseif ($items === []): ?>
    <section class="empty-state panel">
        <h2>Your cart is empty</h2>
        <p>Add products from the catalog to start an order.</p>
        <a class="button-primary" href="<?= attr(url('products.php')) ?>">Browse products</a>
    </section>
<?php else: ?>
    <section class="panel table-panel">
        <div class="section-heading">
            <h2>Cart items</h2>
            <a class="button" href="<?= attr(url('products.php')) ?>">Continue shopping</a>
        </div>
        <div class="responsive-table">
            <table>
                <thead>
                <tr>
                    <th>Product</th>
                    <th>Price</th>
                    <th>Quantity</th>
                    <th>Line total</th>
                    <th>Action</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td>
                            <strong><a href="<?= attr(url('product_detail.php', ['id' => $item['product_id']])) ?>"><?= e($item['name']) ?></a></strong>
                            <p class="table-subtext"><?= e($item['category_name'] ?? 'Uncategorized') ?></p>
                        </td>
                        <td><?= e(format_money($item['price'])) ?></td>
                        <td>
                            <form class="inline-form" method="post" action="<?= attr(url('update_cart.php')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="cart_id" value="<?= attr($item['cart_id']) ?>">
                                <input type="number" name="quantity" min="1" max="<?= attr($item['stock_quantity']) ?>" value="<?= attr($item['quantity']) ?>" data-quantity-input aria-label="Quantity for <?= attr($item['name']) ?>">
                                <button class="button-small" type="submit">Update</button>
                            </form>
                        </td>
                        <td><?= e(format_money((float) $item['price'] * (int) $item['quantity'])) ?></td>
                        <td>
                            <form method="post" action="<?= attr(url('remove_from_cart.php')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="cart_id" value="<?= attr($item['cart_id']) ?>">
                                <button class="button button-danger button-small" type="submit" data-confirm="Remove this item from your cart?">Remove</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <dl class="summary-list">
            <div>
                <dt>Subtotal</dt>
                <dd><?= e(format_money($totals['subtotal'])) ?></dd>
            </div>
            <div>
                <dt>Tax</dt>
                <dd><?= e(format_money($totals['tax'])) ?></dd>
            </div>
            <div>
                <dt>Total</dt>
                <dd><strong><?= e(format_money($totals['total'])) ?></strong></dd>
            </div>
        </dl>
        <div class="form-actions">
            <a class="button-primary" href="<?= attr(url('checkout.php')) ?>">Checkout</a>
        </div>
    </section>
<?php endif; ?>
<?php render_footer(); ?>
