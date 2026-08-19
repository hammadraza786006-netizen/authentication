<?php
/**
 * config/config.php
 *
 * Central place for configuration.
 *
 * WHY THIS FILE EXISTS
 * ---------------------
 * We never want secrets (DB password, JWT secret) hard-coded inside
 * multiple PHP files. Instead:
 *   1. All real secrets live in a ".env" file (which you create by
 *      copying ".env.example" and is NOT committed to git).
 *   2. This file reads ".env" once and exposes the values as PHP
 *      constants that the rest of the app can use.
 *
 * Every other file in this project includes config.php (directly or
 * indirectly) instead of reading secrets itself.
 */

// Prevent this file from being included twice.
if (defined('APP_CONFIG_LOADED')) {
    return;
}
define('APP_CONFIG_LOADED', true);

/**
 * Very small ".env" file parser.
 * Lines look like: KEY=VALUE
 * Lines starting with # are comments and are ignored.
 */
function loadEnvFile(string $path): array
{
    $values = [];

    if (!file_exists($path)) {
        return $values;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($lines as $line) {
        $line = trim($line);

        // Skip comments and blank lines.
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        if (strpos($line, '=') === false) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key   = trim($key);
        $value = trim($value);

        $values[$key] = $value;
    }

    return $values;
}

$envPath = __DIR__ . '/../.env';
$env     = loadEnvFile($envPath);

/**
 * Helper: get a value from .env, or fall back to a default.
 * Also checks real environment variables (getenv) so this still
 * works if you prefer setting env vars via Apache/XAMPP instead
 * of a .env file.
 */
function envValue(array $env, string $key, string $default = ''): string
{
    if (isset($env[$key]) && $env[$key] !== '') {
        return $env[$key];
    }

    $fromServer = getenv($key);
    if ($fromServer !== false && $fromServer !== '') {
        return $fromServer;
    }

    return $default;
}

// ---- Database ----
define('DB_HOST', envValue($env, 'DB_HOST', '127.0.0.1'));
define('DB_NAME', envValue($env, 'DB_NAME', 'auth_rbac'));
define('DB_USER', envValue($env, 'DB_USER', 'root'));
define('DB_PASS', envValue($env, 'DB_PASS', ''));

// ---- JWT ----
define('JWT_SECRET', envValue($env, 'JWT_SECRET', 'INSECURE_DEFAULT_CHANGE_ME'));
define('JWT_ALGO', envValue($env, 'JWT_ALGO', 'HS256'));
define('JWT_EXPIRY_SECONDS', (int) envValue($env, 'JWT_EXPIRY_SECONDS', '3600'));

// ---- Session ----
define('SESSION_LIFETIME_SECONDS', (int) envValue($env, 'SESSION_LIFETIME_SECONDS', '3600'));

// Warn loudly (in the error log, not to the browser) if using the
// insecure default secret, so nobody accidentally ships this.
if (JWT_SECRET === 'INSECURE_DEFAULT_CHANGE_ME') {
    error_log('[WARNING] JWT_SECRET is using the insecure default. Set it in your .env file.');
}
