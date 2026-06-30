<?php
declare(strict_types=1);

if (!function_exists('config_env')) {
    function config_env(string $key, string $default): string
    {
        $value = getenv($key);

        return $value === false || $value === '' ? $default : $value;
    }
}

if (!defined('APP_ENV')) {
    define('APP_ENV', config_env('APP_ENV', 'development'));
}

if (!defined('APP_DEBUG')) {
    define('APP_DEBUG', filter_var(config_env('APP_DEBUG', APP_ENV === 'development' ? '1' : '0'), FILTER_VALIDATE_BOOL));
}

error_reporting(APP_DEBUG ? E_ALL : E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_STRICT);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');

date_default_timezone_set(config_env('APP_TIMEZONE', 'UTC'));

if (!defined('APP_NAME')) {
    define('APP_NAME', config_env('APP_NAME', 'ElectroMarket'));
}

if (!defined('BASE_URL')) {
    define('BASE_URL', rtrim(config_env('BASE_URL', ''), '/'));
}

if (!defined('DB_HOST')) {
    define('DB_HOST', config_env('DB_HOST', '127.0.0.1'));
}

if (!defined('DB_PORT')) {
    define('DB_PORT', (int) config_env('DB_PORT', '3306'));
}

if (!defined('DB_NAME')) {
    define('DB_NAME', config_env('DB_NAME', 'ecommerce_db'));
}

if (!defined('DB_DATABASE')) {
    define('DB_DATABASE', DB_NAME);
}

if (!defined('DB_USER')) {
    define('DB_USER', config_env('DB_USER', 'root'));
}

if (!defined('DB_USERNAME')) {
    define('DB_USERNAME', DB_USER);
}

if (!defined('DB_PASS')) {
    define('DB_PASS', config_env('DB_PASS', ''));
}

if (!defined('DB_PASSWORD')) {
    define('DB_PASSWORD', DB_PASS);
}

if (!defined('DB_CHARSET')) {
    define('DB_CHARSET', config_env('DB_CHARSET', 'utf8mb4'));
}

if (!defined('DB_DSN')) {
    define('DB_DSN', sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET));
}

if (!defined('SESSION_NAME')) {
    define('SESSION_NAME', config_env('SESSION_NAME', 'ecommerce_session'));
}

if (!defined('SESSION_COOKIE_SECURE')) {
    define('SESSION_COOKIE_SECURE', filter_var(config_env('SESSION_COOKIE_SECURE', '0'), FILTER_VALIDATE_BOOL));
}

if (!defined('SESSION_COOKIE_SAMESITE')) {
    define('SESSION_COOKIE_SAMESITE', config_env('SESSION_COOKIE_SAMESITE', 'Lax'));
}

if (!defined('TAX_RATE')) {
    define('TAX_RATE', (float) config_env('TAX_RATE', '0'));
}

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_httponly', '1');
