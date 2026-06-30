<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$errors = $_SESSION['contact_errors'] ?? [];
$values = $_SESSION['contact_values'] ?? [];
unset($_SESSION['contact_errors'], $_SESSION['contact_values']);

$user = current_user();
if ($user && $values === []) {
    $values = ['name' => $user['full_name'], 'email' => $user['email']];
}

render_header('Contact');
?>
<div class="two-column">
    <section class="panel">
        <p class="eyebrow">Contact</p>
        <h1>Message the store</h1>
        <?php render_errors($errors); ?>
        <form class="form-grid" method="post" action="<?= attr(url('contact_process.php')) ?>">
            <?= csrf_field() ?>
            <label>Name<input name="name" value="<?= attr($values['name'] ?? '') ?>" required><?= field_error($errors, 'name') ?></label>
            <label>Email<input type="email" name="email" value="<?= attr($values['email'] ?? '') ?>" required><?= field_error($errors, 'email') ?></label>
            <label>Subject
                <select name="subject" required>
                    <?php foreach (messages_subjects() as $subject): ?>
                        <option value="<?= attr($subject) ?>"<?= selected($values['subject'] ?? '', $subject) ?>><?= e($subject) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'subject') ?>
            </label>
            <label>Message<textarea name="message" required><?= e($values['message'] ?? '') ?></textarea><?= field_error($errors, 'message') ?></label>
            <button class="button-primary" type="submit">Send Message</button>
        </form>
    </section>
    <aside class="summary-card">
        <h2>Store information</h2>
        <p><strong>Address:</strong> 100 Market Street, Demo City</p>
        <p><strong>Phone:</strong> +1-555-0100</p>
        <p><strong>Email:</strong> support@example.com</p>
        <p><strong>Hours:</strong> Sunday to Thursday, 9:00-17:00</p>
    </aside>
</div>
<?php render_footer(); ?>

