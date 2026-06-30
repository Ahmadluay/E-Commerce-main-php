<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('contact.php');
}

csrf_require_valid($_POST);
$result = messages_create($_POST);

if ($result['ok']) {
    flash('success', 'Message sent. We will review it soon.');
} else {
    $_SESSION['contact_errors'] = $result['errors'];
    $_SESSION['contact_values'] = $result['values'];
    flash('error', 'Please fix the contact form.');
}

redirect('contact.php');

