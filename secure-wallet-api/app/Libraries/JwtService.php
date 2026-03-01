<?php

namespace App\Libraries;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Exception;

/**
 * JwtService
 *
 * Handles JWT token generation and validation.
 * Uses RS256 or HS256 depending on configuration.
 */
class JwtService
{
    private string $secret;
    private string $algorithm;
    private int $expiry;

    public function __construct()
    {
        $this->secret    = env('JWT_SECRET', '');
        $this->algorithm = env('JWT_ALGORITHM', 'HS256');
        $this->expiry    = (int) env('JWT_EXPIRY', 3600); // default 1 hour

        if (empty($this->secret)) {
            throw new \RuntimeException('JWT_SECRET is not configured.');
        }
    }

    /**
     * Generate a signed JWT token for the given user.
     *
     * @param  array $user  Associative array with at least 'id' and 'email'
     * @return string       Signed JWT token
     */
    public function generateToken(array $user): string
    {
        $now = time();

        $payload = [
            'sub'   => $user['id'],
            'email' => $user['email'],
            'iat'   => $now,
            'exp'   => $now + $this->expiry,
        ];

        return JWT::encode($payload, $this->secret, $this->algorithm);
    }

    /**
     * Validate and decode a JWT token.
     *
     * @param  string $token
     * @return object  Decoded payload
     * @throws Exception on invalid or expired token
     */
    public function validateToken(string $token): object
    {
        return JWT::decode($token, new Key($this->secret, $this->algorithm));
    }
}
