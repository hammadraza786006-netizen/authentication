<?php
// includes/jwt.php
// Minimal, dependency-free HS256 JWT encode/decode for demo/API testing.
// For production use a maintained library (firebase/php-jwt) via composer.

define('JWT_SECRET', 'change_this_to_a_long_random_secret_key');

function base64UrlEncode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64UrlDecode($data) {
    $remainder = strlen($data) % 4;
    if ($remainder) {
        $data .= str_repeat('=', 4 - $remainder);
    }
    return base64_decode(strtr($data, '-_', '+/'));
}

function jwtEncode(array $payload) {
    $header = ['typ' => 'JWT', 'alg' => 'HS256'];
    $segments = [
        base64UrlEncode(json_encode($header)),
        base64UrlEncode(json_encode($payload)),
    ];
    $signature = hash_hmac('sha256', implode('.', $segments), JWT_SECRET, true);
    $segments[] = base64UrlEncode($signature);
    return implode('.', $segments);
}

/**
 * Returns decoded payload array on success, or false on invalid/expired/tampered token.
 */
function jwtDecode(string $token) {
    $parts = explode('.', $token);
    if (count($parts) !== 3) return false;

    [$headerB64, $payloadB64, $sigB64] = $parts;

    $expectedSig = hash_hmac('sha256', $headerB64 . '.' . $payloadB64, JWT_SECRET, true);
    $actualSig   = base64UrlDecode($sigB64);

    if (!hash_equals($expectedSig, $actualSig)) {
        return false; // signature invalid -> do NOT trust this token
    }

    $payload = json_decode(base64UrlDecode($payloadB64), true);
    if (!$payload) return false;

    if (isset($payload['exp']) && time() > $payload['exp']) {
        return false; // expired
    }

    return $payload;
}
