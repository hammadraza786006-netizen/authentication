<?php
// middleware/auth_middleware.php
//
// AUTHENTICATION MIDDLEWARE
// Answers: "Who are you?"
// Does NOT decide what you're allowed to do — that's role_middleware.php.
//
// Supports two request styles:
//   1. Normal web/session pages (browser cookie session)      -> redirect to login on failure
//   2. API/JWT requests (Authorization: Bearer <token> header) -> 401 JSON on failure
//
// After a successful call, the authenticated user's id/email/role are
// available in $GLOBALS['auth_user'] = ['id' => ..., 'email' => ..., 'role' => ...]

require_once __DIR__ . '/../includes/jwt.php';
require_once __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Detect whether this request should be treated as an API call
 * (JSON/Bearer-token) rather than a normal browser page.
 */
function isApiRequest(): bool {
    $headers = getallheaders() ?: [];
    if (isset($headers['Authorization']) || isset($headers['authorization'])) {
        return true;
    }
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    return str_contains($accept, 'application/json');
}

function getBearerToken(): ?string {
    $headers = getallheaders() ?: [];
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    if (preg_match('/Bearer\s+(\S+)/i', $authHeader, $matches)) {
        return $matches[1];
    }
    return null;
}

function denyUnauthenticated() {
    if (isApiRequest()) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Unauthorized', 'message' => 'You must be authenticated to access this resource.']);
        exit;
    }
    header('Location: /auth-rbac/auth/login.php');
    exit;
}

/**
 * requireAuth()
 * Step 1 of the pipeline: confirms identity ONLY.
 * Populates $GLOBALS['auth_user'] with fresh, server-side data.
 */
function requireAuth(): array {
    global $pdo;

    // --- API / JWT path -------------------------------------------------
    if (isApiRequest()) {
        $token = getBearerToken();
        if (!$token) {
            denyUnauthenticated();
        }
        $payload = jwtDecode($token);
        if (!$payload || empty($payload['sub'])) {
            denyUnauthenticated();
        }

        // Re-fetch the role from the DATABASE rather than trusting the
        // token's claims blindly for anything sensitive long-lived tokens
        // might drift on (kept here for defense-in-depth).
        $stmt = $pdo->prepare('SELECT id, email, role FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$payload['sub']]);
        $user = $stmt->fetch();

        if (!$user) {
            denyUnauthenticated();
        }

        $GLOBALS['auth_user'] = $user;
        return $user;
    }

    // --- Session / browser path -----------------------------------------
    if (empty($_SESSION['user_id'])) {
        denyUnauthenticated();
    }

    // Always re-fetch role from DB — never trust a stale/forged session value.
    $stmt = $pdo->prepare('SELECT id, email, role FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user) {
        denyUnauthenticated();
    }

    $GLOBALS['auth_user'] = $user;
    return $user;
}
