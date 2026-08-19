<?php
/**
 * middleware/jwt_middleware.php
 *
 * "Middleware" here just means: a function you call at the top of
 * any API endpoint that must require a valid JWT. It does all of
 * the following:
 *   1. Reads the Authorization header
 *   2. Looks for "Bearer <token>"
 *   3. Extracts + validates the token (signature + expiration)
 *   4. On success, returns the decoded user data
 *   5. On failure, immediately sends 401 and stops execution
 */

require_once __DIR__ . '/../auth/jwt_auth.php';

/**
 * Reads the Authorization header from the incoming request.
 * Handles the fact that some servers (notably Apache/PHP-FPM setups)
 * don't populate $_SERVER['HTTP_AUTHORIZATION'] by default.
 */
function getAuthorizationHeader(): ?string
{
    $headers = null;

    if (isset($_SERVER['Authorization'])) {
        $headers = trim($_SERVER['Authorization']);
    } elseif (isset($_SERVER['HTTP_AUTHORIZATION'])) {
        $headers = trim($_SERVER['HTTP_AUTHORIZATION']);
    } elseif (function_exists('apache_request_headers')) {
        $requestHeaders = apache_request_headers();
        // Normalize header keys to be case-insensitive.
        $requestHeaders = array_combine(
            array_map('ucwords', array_keys($requestHeaders)),
            array_values($requestHeaders)
        );
        if (isset($requestHeaders['Authorization'])) {
            $headers = trim($requestHeaders['Authorization']);
        }
    }

    return $headers;
}

/**
 * Extracts the raw token string from a "Bearer <token>" header value.
 */
function extractBearerToken(?string $headerValue): ?string
{
    if ($headerValue === null) {
        return null;
    }

    if (preg_match('/Bearer\s+(\S+)/i', $headerValue, $matches)) {
        return $matches[1];
    }

    return null;
}

/**
 * Sends a JSON 401 response and stops the script.
 */
function respondUnauthorized(string $message): void
{
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'error'   => $message,
    ]);
    exit;
}

/**
 * The main middleware function.
 * Call this at the top of any protected API file:
 *
 *     $authUser = authenticateRequest();
 *
 * If the token is missing/invalid/expired, this function sends a
 * 401 response and exits - the rest of your script never runs.
 * If valid, it returns the decoded "data" object (id, email, role).
 */
function authenticateRequest(): object
{
    $header = getAuthorizationHeader();
    $token  = extractBearerToken($header);

    if ($token === null) {
        respondUnauthorized('Missing bearer token. Include "Authorization: Bearer <token>" header.');
    }

    [$isValid, $decoded, $error] = validateJwt($token);

    if (!$isValid) {
        respondUnauthorized($error ?? 'Invalid token.');
    }

    // $decoded->data holds {id, email, role} - see auth/jwt_auth.php
    return $decoded->data;
}
