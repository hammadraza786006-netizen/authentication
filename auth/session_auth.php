<?php
/**
 * auth/session_auth.php
 *
 * All the reusable functions for SESSION-based authentication.
 * Any page that needs login/logout/protected-page logic should
 * require_once this file.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

/**
 * Starts the PHP session with a few safer-than-default cookie settings.
 * Safe to call multiple times - it only starts a session if one
 * isn't already running.
 */
function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME_SECONDS,
        'path'     => '/',
        'httponly' => true,   // JavaScript cannot read the cookie (helps against XSS)
        'samesite' => 'Lax',  // basic CSRF protection for cookies
        // 'secure' => true,   // uncomment when serving over HTTPS
    ]);

    session_start();
}

/**
 * Registers a new user.
 * Returns [true, null] on success or [false, "error message"] on failure.
 *
 * @return array{0: bool, 1: ?string}
 */
function registerUser(PDO $pdo, string $name, string $email, string $password, string $role): array
{
    $name  = trim($name);
    $email = strtolower(trim($email));

    if ($name === '' || $email === '' || $password === '') {
        return [false, 'All fields are required.'];
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return [false, 'Please enter a valid email address.'];
    }

    if (strlen($password) < 6) {
        return [false, 'Password must be at least 6 characters long.'];
    }

    if (!in_array($role, ['internal_bd', 'external_client'], true)) {
        return [false, 'Invalid role selected.'];
    }

    // Check whether the email is already registered.
    $check = $pdo->prepare('SELECT id FROM users WHERE email = :email');
    $check->execute(['email' => $email]);
    if ($check->fetch()) {
        return [false, 'That email is already registered.'];
    }

    // NEVER store the raw password - always hash it.
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    $insert = $pdo->prepare(
        'INSERT INTO users (name, email, password, role) VALUES (:name, :email, :password, :role)'
    );
    $insert->execute([
        'name'     => $name,
        'email'    => $email,
        'password' => $hashedPassword,
        'role'     => $role,
    ]);

    return [true, null];
}

/**
 * Attempts to log a user in using email + password.
 * On success, stores user info in the session and returns true.
 * On failure, returns false (invalid email or invalid password -
 * we intentionally don't say which, to avoid leaking which emails exist).
 */
function loginUser(PDO $pdo, string $email, string $password): bool
{
    $email = strtolower(trim($email));

    $stmt = $pdo->prepare('SELECT id, name, email, password, role FROM users WHERE email = :email');
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if (!$user) {
        return false; // no such user
    }

    // password_verify() compares the plain password against the bcrypt hash.
    if (!password_verify($password, $user['password'])) {
        return false; // wrong password
    }

    startSecureSession();

    // Regenerate the session ID on login to prevent session fixation attacks.
    session_regenerate_id(true);

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['name']    = $user['name'];
    $_SESSION['email']   = $user['email'];
    $_SESSION['role']    = $user['role'];
    $_SESSION['login_time'] = time();

    return true;
}

/**
 * Logs the current user out by clearing and destroying the session.
 */
function logoutUser(): void
{
    startSecureSession();

    $_SESSION = [];

    // Also remove the session cookie itself.
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}

/**
 * Returns true if a user is currently logged in via session.
 */
function isLoggedIn(): bool
{
    startSecureSession();
    return isset($_SESSION['user_id']);
}

/**
 * Returns the currently logged-in user's data (fresh from the DB),
 * or null if nobody is logged in.
 */
function getCurrentUser(PDO $pdo): ?array
{
    if (!isLoggedIn()) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT id, name, email, role, created_at FROM users WHERE id = :id');
    $stmt->execute(['id' => $_SESSION['user_id']]);
    $user = $stmt->fetch();

    return $user ?: null;
}

/**
 * Call this at the top of any page that must be protected.
 * If the user is not logged in, they are redirected to login.php
 * and the current script stops executing.
 */
function requireLogin(string $loginPage = 'login.php'): void
{
    if (!isLoggedIn()) {
        header('Location: ' . $loginPage);
        exit;
    }
}

/**
 * Optional helper: restrict a page to specific roles.
 * Example: requireRole(['internal_bd']);
 */
function requireRole(array $allowedRoles): void
{
    requireLogin();

    if (!in_array($_SESSION['role'], $allowedRoles, true)) {
        http_response_code(403);
        die('403 Forbidden - you do not have permission to view this page.');
    }
}
