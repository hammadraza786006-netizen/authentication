<?php
/**
 * api/register.php
 *
 * POST /api/register.php
 * Body (JSON):
 *   { "name": "Jane Doe", "email": "jane@example.com",
 *     "password": "password123", "role": "external_client" }
 *
 * Optional endpoint - lets API/JWT clients create an account without
 * using the HTML form in public/register.php. Uses the same
 * registerUser() function as the session flow, so validation and
 * password hashing rules are identical everywhere.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/session_auth.php'; // for registerUser()

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed. Use POST.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON body.']);
    exit;
}

$pdo = getDbConnection();

[$ok, $message] = registerUser(
    $pdo,
    $input['name'] ?? '',
    $input['email'] ?? '',
    $input['password'] ?? '',
    $input['role'] ?? 'external_client'
);

if (!$ok) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $message]);
    exit;
}

http_response_code(201);
echo json_encode(['success' => true, 'message' => 'User registered successfully.']);
