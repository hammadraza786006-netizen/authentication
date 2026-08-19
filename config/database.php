<?php
/**
 * config/database.php
 *
 * Provides one function, getDbConnection(), that returns a PDO
 * instance connected to MySQL. Using PDO (instead of mysqli or raw
 * queries) lets us use prepared statements everywhere, which is
 * what protects us from SQL injection.
 */

require_once __DIR__ . '/config.php';

function getDbConnection(): PDO
{
    static $pdo = null;

    // Reuse the same connection instead of opening a new one every call.
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';

    $options = [
        // Throw exceptions on error instead of failing silently.
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        // Return rows as associative arrays by default.
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        // Use real prepared statements (not emulated) for extra safety.
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        // Never leak DB credentials or internal errors to the browser.
        error_log('Database connection failed: ' . $e->getMessage());
        http_response_code(500);
        die('Database connection failed. Check server logs / your .env settings.');
    }

    return $pdo;
}
