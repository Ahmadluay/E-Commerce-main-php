<?php
declare(strict_types=1);

function validation_value(array $source, string $field): string
{
    $value = $source[$field] ?? '';

    if (is_array($value)) {
        return '';
    }

    return trim((string) $value);
}

function validation_add_error(array &$errors, string $field, string $message): void
{
    $errors[$field][] = $message;
}

function validation_has_errors(array $errors): bool
{
    return $errors !== [];
}

function validate_required_string(
    array $source,
    string $field,
    string $label,
    array &$errors,
    int $minLength = 1,
    int $maxLength = 255
): string {
    $value = validation_value($source, $field);
    $length = strlen($value);

    if ($value === '') {
        validation_add_error($errors, $field, $label . ' is required.');

        return $value;
    }

    if ($length < $minLength) {
        validation_add_error($errors, $field, $label . ' must be at least ' . $minLength . ' characters.');
    }

    if ($length > $maxLength) {
        validation_add_error($errors, $field, $label . ' must be no more than ' . $maxLength . ' characters.');
    }

    return $value;
}

function validate_optional_string(
    array $source,
    string $field,
    string $label,
    array &$errors,
    int $maxLength = 255
): string {
    $value = validation_value($source, $field);

    if ($value !== '' && strlen($value) > $maxLength) {
        validation_add_error($errors, $field, $label . ' must be no more than ' . $maxLength . ' characters.');
    }

    return $value;
}

function validate_email_field(array $source, string $field, string $label, array &$errors): string
{
    $email = validate_required_string($source, $field, $label, $errors, 3, 100);

    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        validation_add_error($errors, $field, $label . ' must be a valid email address.');
    }

    return strtolower($email);
}

function validate_money_field(
    array $source,
    string $field,
    string $label,
    array &$errors,
    float $min = 0.01,
    float $max = 99999999.99
): ?float {
    $raw = validation_value($source, $field);

    if ($raw === '') {
        validation_add_error($errors, $field, $label . ' is required.');

        return null;
    }

    if (!is_numeric($raw)) {
        validation_add_error($errors, $field, $label . ' must be a valid number.');

        return null;
    }

    $value = round((float) $raw, 2);

    if ($value < $min || $value > $max) {
        validation_add_error($errors, $field, $label . ' must be between ' . number_format($min, 2) . ' and ' . number_format($max, 2) . '.');
    }

    return $value;
}

function validate_int_field(
    array $source,
    string $field,
    string $label,
    array &$errors,
    int $min = 0,
    ?int $max = null
): ?int {
    $raw = validation_value($source, $field);

    if ($raw === '') {
        validation_add_error($errors, $field, $label . ' is required.');

        return null;
    }

    $value = filter_var($raw, FILTER_VALIDATE_INT);

    if ($value === false) {
        validation_add_error($errors, $field, $label . ' must be a whole number.');

        return null;
    }

    if ($value < $min || ($max !== null && $value > $max)) {
        $message = $max === null
            ? $label . ' must be at least ' . $min . '.'
            : $label . ' must be between ' . $min . ' and ' . $max . '.';
        validation_add_error($errors, $field, $message);
    }

    return (int) $value;
}

function validate_optional_int_field(
    array $source,
    string $field,
    string $label,
    array &$errors,
    int $min = 0,
    ?int $max = null
): ?int {
    if (validation_value($source, $field) === '') {
        return null;
    }

    return validate_int_field($source, $field, $label, $errors, $min, $max);
}

function validate_id_field(array $source, string $field, string $label, array &$errors): ?int
{
    return validate_int_field($source, $field, $label, $errors, 1);
}

function validate_enum_field(
    array $source,
    string $field,
    string $label,
    array &$errors,
    array $allowedValues,
    bool $required = true
): ?string {
    $value = validation_value($source, $field);

    if ($value === '') {
        if ($required) {
            validation_add_error($errors, $field, $label . ' is required.');
        }

        return null;
    }

    if (!in_array($value, $allowedValues, true)) {
        validation_add_error($errors, $field, $label . ' is not valid.');

        return null;
    }

    return $value;
}

function validate_password_pair(array $source, array &$errors, int $minLength = 8): string
{
    $password = (string) ($source['password'] ?? '');
    $confirmation = (string) ($source['confirm_password'] ?? '');

    if ($password === '') {
        validation_add_error($errors, 'password', 'Password is required.');
    } elseif (strlen($password) < $minLength) {
        validation_add_error($errors, 'password', 'Password must be at least ' . $minLength . ' characters.');
    }

    if ($confirmation === '') {
        validation_add_error($errors, 'confirm_password', 'Password confirmation is required.');
    } elseif ($password !== $confirmation) {
        validation_add_error($errors, 'confirm_password', 'Passwords must match.');
    }

    return $password;
}

function request_value(string $key, mixed $default = ''): mixed
{
    return $_POST[$key] ?? $_GET[$key] ?? $default;
}

function validate_required(string $value, string $field, array &$errors): void
{
    if (trim($value) === '') {
        $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' is required.';
    }
}

function validate_length(string $value, string $field, int $min, int $max, array &$errors): void
{
    $length = strlen(trim($value));
    if ($length < $min || $length > $max) {
        $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . " must be between {$min} and {$max} characters.";
    }
}

function validate_email_value(string $email, string $field, array &$errors): void
{
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[$field] = 'Enter a valid email address.';
    }
}

function validate_int_value(mixed $value, string $field, int $min, ?int $max, array &$errors): ?int
{
    $source = [$field => $value];
    return validate_int_field($source, $field, ucfirst(str_replace('_', ' ', $field)), $errors, $min, $max);
}

function validate_money_value(mixed $value, string $field, array &$errors): ?float
{
    $source = [$field => $value];
    return validate_money_field($source, $field, ucfirst(str_replace('_', ' ', $field)), $errors);
}

function validate_enum_value(string $value, string $field, array $allowed, array &$errors): string
{
    $source = [$field => $value];
    $validated = validate_enum_field($source, $field, ucfirst(str_replace('_', ' ', $field)), $errors, $allowed);

    return $validated ?? '';
}

function old(string $key, mixed $default = ''): string
{
    validation_start_session();

    return (string) ($_SESSION['old'][$key] ?? $_POST[$key] ?? $default);
}

function set_old(array $values): void
{
    validation_start_session();
    $_SESSION['old'] = $values;
}

function clear_old(): void
{
    validation_start_session();
    unset($_SESSION['old']);
}

function validation_start_session(): void
{
    if (function_exists('auth_start_session')) {
        auth_start_session();
        return;
    }

    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}
