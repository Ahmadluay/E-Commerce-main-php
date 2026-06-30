<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$errors = [];
$returnTo = auth_safe_return_to($_POST['return_to'] ?? $_GET['return_to'] ?? 'index.php');

if (is_logged_in()) {
    redirect(is_admin() ? 'admin_dashboard.php' : $returnTo);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require_valid($_POST);
    $email = validate_email_field($_POST, 'email', 'Email', $errors);
    $password = (string) ($_POST['password'] ?? '');
    if ($password === '') {
        validation_add_error($errors, 'password', 'Password is required.');
    }

    if (!validation_has_errors($errors)) {
        $user = auth_attempt_login($email, $password);
        if ($user === null) {
            validation_add_error($errors, 'email', 'Invalid email or password.');
        } else {
            if ($user['role'] === 'customer' && !empty($_POST['guest_cart_payload'])) {
                $guestItems = json_decode((string) $_POST['guest_cart_payload'], true);
                if (is_array($guestItems)) {
                    cart_merge_guest_items((int) $user['user_id'], $guestItems);
                    $_SESSION['clear_guest_cart'] = true;
                }
            }
            flash('success', 'You are logged in.');
            redirect($user['role'] === 'admin' ? 'admin_dashboard.php' : $returnTo);
        }
    }
}

render_header('Login');
?>
<section class="panel">
    <div class="page-heading">
        <div>
            <p class="eyebrow">Account</p>
            <h1>Login</h1>
        </div>
    </div>
    <?php render_errors($errors); ?>
    <form class="form-grid" method="post" action="<?= attr(url('login.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="return_to" value="<?= attr($returnTo) ?>">
        <input type="hidden" name="guest_cart_payload" value="">
        <label>Email<input type="email" name="email" value="<?= attr($_POST['email'] ?? '') ?>" required><?= field_error($errors, 'email') ?></label>
        <label>Password<input type="password" name="password" required><?= field_error($errors, 'password') ?></label>
        <button class="button-primary" type="submit">Login</button>
    </form>
</section>
<?php render_footer(); ?>
