<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/escape.php';

if (!defined('CSRF_SESSION_KEY')) {
    define('CSRF_SESSION_KEY', '_csrf_tokens');
}

function csrf_token(string $form = 'default'): string
{
    auth_start_session();

    if (!isset($_SESSION[CSRF_SESSION_KEY]) || !is_array($_SESSION[CSRF_SESSION_KEY])) {
        $_SESSION[CSRF_SESSION_KEY] = [];
    }

    if (empty($_SESSION[CSRF_SESSION_KEY][$form])) {
        $_SESSION[CSRF_SESSION_KEY][$form] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION[CSRF_SESSION_KEY][$form];
}

function csrf_field(string $form = 'default'): string
{
    return '<input type="hidden" name="csrf_token" value="' . e_attr(csrf_token($form)) . '">';
}

function csrf_verify(?string $token, string $form = 'default'): bool
{
    auth_start_session();
    $expected = $_SESSION[CSRF_SESSION_KEY][$form] ?? null;

    return is_string($expected) && is_string($token) && hash_equals($expected, $token);
}

function verify_csrf_token(?string $token, string $form = 'default'): bool
{
    return csrf_verify($token, $form);
}

function csrf_verify_request(string $form = 'default'): bool
{
    return csrf_verify(isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null, $form);
}

function csrf_require_valid(array $source, string $form = 'default'): void
{
    if (csrf_verify(isset($source['csrf_token']) ? (string) $source['csrf_token'] : null, $form)) {
        return;
    }

    http_response_code(419);
    exit('Invalid form token. Please go back and try again.');
}
