<?php
/**
 * api/login.php
 *
 * POST /api/login.php
 * Body (JSON):
 *   { "email": "internal@example.com", "password": "password123" }
 *
 * Response (JSON) on success:
 *   { "success": true, "token": "..." }
 *
 * Response (JSON) on failure:
 *   { "success": false, "error": "..." }  (HTTP 401)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/jwt_auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed. Use POST.']);
    exit;
}

// Read the raw JSON body.
$rawBody = file_get_contents('php://input');
$input   = json_decode($rawBody, true);

if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON body.']);
    exit;
}

$email    = isset($input['email']) ? strtolower(trim($input['email'])) : '';
$password = $input['password'] ?? '';

if ($email === '' || $password === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Email and password are required.']);
    exit;
}

$pdo = getDbConnection();

$stmt = $pdo->prepare('SELECT id, name, email, password, role FROM users WHERE email = :email');
$stmt->execute(['email' => $email]);
$user = $stmt->fetch();

// Same failure message whether the email doesn't exist or the
// password is wrong - avoids revealing which emails are registered.
if (!$user || !password_verify($password, $user['password'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Invalid email or password.']);
    exit;
}

$token = generateJwt($user);

echo json_encode([
    'success' => true,
    'token'   => $token,
]);
