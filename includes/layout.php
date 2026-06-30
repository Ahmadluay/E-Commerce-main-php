<?php
declare(strict_types=1);

function page_title(string $title): string
{
    return $title === '' ? APP_NAME : $title . ' | ' . APP_NAME;
}

function render_header(string $title = ''): void
{
    $user = current_user();
    $cartCount = $user && $user['role'] === 'customer' ? cart_count((int) $user['user_id']) : 0;
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e(page_title($title)) ?></title>
        <link rel="stylesheet" href="<?= attr(url('assets/css/styles.css')) ?>">
        <script src="<?= attr(url('assets/js/app.js')) ?>" defer></script>
        <script src="<?= attr(url('assets/js/guest-cart.js')) ?>" defer></script>
    </head>
    <body>
    <?php if (!empty($_SESSION['clear_guest_cart'])): unset($_SESSION['clear_guest_cart']); ?>
        <span data-clear-guest-cart hidden></span>
    <?php endif; ?>
    <header class="site-header">
        <a class="brand" href="<?= attr(url('index.php')) ?>"><?= e(APP_NAME) ?></a>
        <button class="nav-toggle" type="button" data-nav-toggle="site-nav" aria-expanded="false" aria-label="Toggle navigation">Menu</button>
        <nav id="site-nav" class="site-nav" aria-label="Primary navigation">
            <a href="<?= attr(url('index.php')) ?>">Home</a>
            <a href="<?= attr(url('products.php')) ?>">Products</a>
            <a href="<?= attr(url('contact.php')) ?>">Contact</a>
            <?php if ($user && $user['role'] === 'admin'): ?>
                <a href="<?= attr(url('admin_dashboard.php')) ?>">Admin</a>
                <a href="<?= attr(url('logout.php')) ?>">Logout</a>
            <?php elseif ($user): ?>
                <a href="<?= attr(url('cart.php')) ?>">Cart<?= $cartCount > 0 ? ' (' . e($cartCount) . ')' : '' ?></a>
                <a href="<?= attr(url('profile.php')) ?>">Profile</a>
                <a href="<?= attr(url('order_history.php')) ?>">Orders</a>
                <a href="<?= attr(url('logout.php')) ?>">Logout</a>
            <?php else: ?>
                <a href="<?= attr(url('cart.php')) ?>" data-guest-cart-count>Cart</a>
                <a href="<?= attr(url('login.php')) ?>">Login</a>
                <a class="nav-cta" href="<?= attr(url('register.php')) ?>">Register</a>
            <?php endif; ?>
        </nav>
    </header>
    <main class="page-shell">
        <?php render_flash(); ?>
    <?php
}

function render_footer(): void
{
    ?>
    </main>
    <footer class="site-footer">
        <p>&copy; <?= e(date('Y')) ?> <?= e(APP_NAME) ?><br> BY: Ahmad Alhajjar.</p>
    </footer>
    </body>
    </html>
    <?php
}

function render_flash(): void
{
    foreach (consume_flash() as $message) {
        $type = $message['type'] ?? 'info';
        ?>
        <div class="alert alert-<?= attr($type) ?>" data-alert>
            <span><?= e($message['message'] ?? '') ?></span>
            <button type="button" data-dismiss-alert aria-label="Dismiss alert">&times;</button>
        </div>
        <?php
    }
}

function render_errors(array $errors): void
{
    if ($errors === []) {
        return;
    }
    $messages = [];
    foreach ($errors as $error) {
        if (is_array($error)) {
            foreach ($error as $nested) {
                $messages[] = (string) $nested;
            }
        } else {
            $messages[] = (string) $error;
        }
    }
    ?>
    <div class="alert alert-error">
        <strong>Fix the highlighted fields.</strong>
        <ul>
            <?php foreach ($messages as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php
}

function field_error(array $errors, string $field): string
{
    if (!isset($errors[$field])) {
        return '';
    }

    $message = is_array($errors[$field]) ? reset($errors[$field]) : $errors[$field];

    return '<p class="field-error">' . e($message) . '</p>';
}

function product_image(array $product): string
{
    $src = clean_string($product['image_url'] ?? '');
    if ($src === '') {
        $src = 'assets/img/placeholder.svg';
    }

    return $src;
}

function render_product_card(array $product): void
{
    $stock = (int) $product['stock_quantity'];
    ?>
    <article class="product-card">
        <a class="product-media" href="<?= attr(url('product_detail.php', ['id' => $product['product_id']])) ?>">
            <img src="<?= attr(url(product_image($product))) ?>" alt="<?= attr($product['name']) ?>">
        </a>
        <div class="product-card-body">
            <p class="eyebrow"><?= e($product['category_name'] ?? 'Uncategorized') ?></p>
            <h3><a href="<?= attr(url('product_detail.php', ['id' => $product['product_id']])) ?>"><?= e($product['name']) ?></a></h3>
            <p class="price"><?= e(format_money($product['price'])) ?></p>
            <?php if ($stock > 0): ?>
                <form method="post" action="<?= attr(url('add_to_cart.php')) ?>" data-cart-form data-guest="<?= is_logged_in() ? '0' : '1' ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= attr($product['product_id']) ?>">
                    <input type="hidden" name="quantity" value="1">
                    <input type="hidden" name="return_to" data-current-url-field value="">
                    <button class="button button-primary" type="submit">Add to Cart</button>
                </form>
            <?php else: ?>
                <p class="stock stock-empty">Out of stock</p>
            <?php endif; ?>
        </div>
    </article>
    <?php
}
