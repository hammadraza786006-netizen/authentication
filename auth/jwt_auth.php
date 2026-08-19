<?php
/**
 * auth/jwt_auth.php
 *
 * Wraps the firebase/php-jwt library so the rest of the app only
 * ever calls generateJwt() / validateJwt() and never touches the
 * library (or the secret) directly.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\SignatureInvalidException;

/**
 * Creates a signed JWT for the given user.
 */
function generateJwt(array $user): string
{
    $issuedAt  = time();
    $expiresAt = $issuedAt + JWT_EXPIRY_SECONDS;

    $payload = [
        'iat'  => $issuedAt,          // issued-at time
        'exp'  => $expiresAt,         // expiration time
        'sub'  => $user['id'],        // "subject" - the user id
        'data' => [
            'id'    => $user['id'],
            'email' => $user['email'],
            'role'  => $user['role'],
        ],
    ];

    return JWT::encode($payload, JWT_SECRET, JWT_ALGO);
}

/**
 * Validates a JWT string.
 *
 * @return array{0: bool, 1: ?object, 2: ?string} [isValid, decodedPayload, errorMessage]
 */
function validateJwt(string $token): array
{
    try {
        $decoded = JWT::decode($token, new Key(JWT_SECRET, JWT_ALGO));
        return [true, $decoded, null];
    } catch (ExpiredException $e) {
        return [false, null, 'Token has expired.'];
    } catch (SignatureInvalidException $e) {
        return [false, null, 'Token signature is invalid.'];
    } catch (\Throwable $e) {
        // Covers malformed tokens, wrong algorithm, etc.
        return [false, null, 'Token is invalid: ' . $e->getMessage()];
    }
}
