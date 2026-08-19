<?php
/**
 * api/protected.php
 *
 * GET /api/protected.php
 * Header: Authorization: Bearer <token>
 *
 * Demonstrates a protected endpoint. authenticateRequest() will:
 *   - send 401 and stop execution if the token is missing/invalid/expired
 *   - otherwise return the decoded user (id, email, role)
 */

require_once __DIR__ . '/../middleware/jwt_middleware.php';

header('Content-Type: application/json');

// Test 5/6/7 happen right here:
$authUser = authenticateRequest(); // 401s and exits automatically on failure

echo json_encode([
    'success' => true,
    'message' => 'You accessed a protected endpoint!',
    'user'    => [
        'id'    => $authUser->id,
        'email' => $authUser->email,
        'role'  => $authUser->role,
    ],
]);
