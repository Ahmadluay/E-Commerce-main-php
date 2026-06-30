<?php
declare(strict_types=1);

function e_text(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function e(mixed $value): string
{
    return e_text($value);
}

function e_attr(mixed $value): string
{
    return e_text($value);
}

function attr(mixed $value): string
{
    return e_attr($value);
}

function e_url(mixed $value): string
{
    $url = trim((string) ($value ?? ''));

    if ($url === '' || preg_match('/^\s*javascript:/i', $url) === 1) {
        return '#';
    }

    return e_attr($url);
}

function url(string $path, array $query = []): string
{
    if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $path) === 1 || str_starts_with($path, '//')) {
        return $path;
    }

    $base = defined('BASE_URL') ? (string) BASE_URL : '';
    $path = ltrim($path, '/');
    $target = ($base !== '' ? $base . '/' : '') . $path;

    if ($query !== []) {
        $target .= (str_contains($target, '?') ? '&' : '?') . http_build_query($query);
    }

    return $target;
}

function e_selected(mixed $actual, mixed $expected): string
{
    return (string) $actual === (string) $expected ? ' selected' : '';
}

function selected(mixed $actual, mixed $expected): string
{
    return e_selected($actual, $expected);
}

function e_checked(mixed $actual, mixed $expected = true): string
{
    return (string) $actual === (string) $expected ? ' checked' : '';
}

function checked(mixed $actual, mixed $expected = true): string
{
    return e_checked($actual, $expected);
}

function e_money(mixed $value): string
{
    return '$' . number_format((float) $value, 2);
}

function format_money(mixed $value): string
{
    return e_money($value);
}

function clean_string(mixed $value): string
{
    return trim((string) ($value ?? ''));
}
