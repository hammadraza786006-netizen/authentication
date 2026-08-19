<?php
// api/internal-data.php
// Example API resource protected via JWT + role middleware.
// Test with: curl -H "Authorization: Bearer <token>" -H "Accept: application/json" http://localhost/auth-rbac/api/internal-data.php

require_once __DIR__ . '/../middleware/role_middleware.php';

$user = requireRole('internal_bd'); // 401 no/invalid token, 403 wrong role

header('Content-Type: application/json');
echo json_encode([
    'message' => 'Internal resource data',
    'user'    => ['id' => $user['id'], 'email' => $user['email'], 'role' => $user['role']],
]);
