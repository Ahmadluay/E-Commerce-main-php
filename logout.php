<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

logout_user();
auth_start_session();
flash('success', 'You have been logged out.');
redirect('index.php');

