<?php
// middleware/role_middleware.php
//
// ROLE (AUTHORIZATION) MIDDLEWARE
// Answers: "What are you allowed to access?"
//
// Always runs AFTER auth_middleware.php. Never trusts a role coming from
// the browser (form field, URL param, cookie, request body) — the role
// used here is whatever requireAuth() just loaded fresh from the database
// (or, in JWT mode, validated + re-checked against the database).

require_once __DIR__ . '/auth_middleware.php';

function denyForbidden() {
    if (isApiRequest()) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Forbidden', 'message' => 'You do not have permission to access this resource.']);
        exit;
    }
    http_response_code(403);
    echo "<h1>403 Forbidden</h1><p>You are authenticated, but your role does not allow access to this page.</p>";
    exit;
}

/**
 * requireRole('internal_bd') / requireRole('external_client')
 *
 * 1. Runs requireAuth() first (401 if not logged in / no valid token).
 * 2. Compares the SERVER-SIDE role to the required role.
 * 3. 403s if it doesn't match.
 *
 * Accepts a string or an array of allowed roles.
 */
function requireRole($allowedRoles): array {
    $user = requireAuth(); // Step 1: WHO are you? (401 on failure)

    $allowedRoles = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];

    // Step 2: WHAT are you allowed to access? (403 on failure)
    if (!in_array($user['role'], $allowedRoles, true)) {
        denyForbidden();
    }

    return $user;
}
