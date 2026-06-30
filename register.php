<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect(is_admin() ? 'admin_dashboard.php' : 'index.php');
}

$errors = [];
$values = $_POST;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require_valid($_POST);

    $fullName = validate_required_string($_POST, 'full_name', 'Full name', $errors, 2, 100);
    $email = validate_email_field($_POST, 'email', 'Email', $errors);
    $password = validate_password_pair($_POST, $errors, 8);
    $phone = validate_optional_string($_POST, 'phone', 'Phone', $errors, 20);
    $address = validate_optional_string($_POST, 'address', 'Address', $errors, 1000);

    if ($email !== '' && auth_find_user_by_email($email) !== null) {
        validation_add_error($errors, 'email', 'An account with this email already exists.');
    }

    if (!validation_has_errors($errors)) {
        auth_create_customer([
            'full_name' => $fullName,
            'email' => $email,
            'password' => $password,
            'phone' => $phone,
            'address' => $address,
        ]);
        flash('success', 'Account created. Log in to continue.');
        redirect('login.php');
    }
}

render_header('Register');
?>
<section class="panel">
    <div class="page-heading">
        <div>
            <p class="eyebrow">Account</p>
            <h1>Create account</h1>
        </div>
    </div>
    <?php render_errors($errors); ?>
    <form class="form-grid two" method="post" action="<?= attr(url('register.php')) ?>">
        <?= csrf_field() ?>
        <label>Full name<input name="full_name" value="<?= attr($values['full_name'] ?? '') ?>" required><?= field_error($errors, 'full_name') ?></label>
        <label>Email<input type="email" name="email" value="<?= attr($values['email'] ?? '') ?>" required><?= field_error($errors, 'email') ?></label>
        <label>Password<input type="password" name="password" required><?= field_error($errors, 'password') ?></label>
        <label>Confirm password<input type="password" name="confirm_password" required><?= field_error($errors, 'confirm_password') ?></label>
        <label>Phone<input name="phone" value="<?= attr($values['phone'] ?? '') ?>"><?= field_error($errors, 'phone') ?></label>
        <label>Address<textarea name="address"><?= e($values['address'] ?? '') ?></textarea><?= field_error($errors, 'address') ?></label>
        <button class="button-primary" type="submit">Register</button>
    </form>
</section>
<?php render_footer(); ?>
