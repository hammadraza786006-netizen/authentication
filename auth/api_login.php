<?php
// auth/api_login.php
// POST { "email": "...", "password": "..." } -> { "token": "<JWT>" }
// Use this to get a token for testing the JWT/API path (Test 5 in the spec).

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/jwt.php';

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$email    = trim($input['email'] ?? '');
$password = $input['password'] ?? '';

$stmt = $pdo->prepare('SELECT id, email, password_hash, role FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid credentials']);
    exit;
}

// Role is embedded for convenience, but role_middleware.php still re-checks
// against the database on every protected request — the token's role claim
// is never trusted on its own for access decisions.
$token = jwtEncode([
    'sub'  => $user['id'],
    'email'=> $user['email'],
    'role' => $user['role'],
    'iat'  => time(),
    'exp'  => time() + 3600, // 1 hour
]);

echo json_encode(['token' => $token, 'role' => $user['role']]);
