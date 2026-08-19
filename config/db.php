<?php
// config/db.php
// PDO connection to the auth_rbac database.

define('DB_HOST', 'localhost');
define('DB_NAME', 'auth_rbac');   // change to `auth-rbac` (with backticks below) if you insist on the hyphenated name
define('DB_USER', 'root');
define('DB_PASS', '');            // default XAMPP root password is empty

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    die("Database connection failed: " . $e->getMessage());
}
