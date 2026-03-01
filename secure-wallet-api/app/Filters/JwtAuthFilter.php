<?php

namespace App\Filters;

use App\Libraries\JwtService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Exception;

/**
 * JwtAuthFilter
 *
 * Middleware that protects routes requiring authentication.
 * Extracts Bearer token from Authorization header, validates it,
 * and stores the decoded payload in the request for downstream use.
 */
class JwtAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $authHeader = $request->getHeaderLine('Authorization');

        // Expect "Bearer <token>"
        if (empty($authHeader) || !str_starts_with($authHeader, 'Bearer ')) {
            return self::unauthorised('Missing or malformed Authorization header.');
        }

        $token = substr($authHeader, 7);

        try {
            $jwtService = new JwtService();
            $decoded    = $jwtService->validateToken($token);

            // Attach decoded payload to request globals so controllers can access it
            $request->user = $decoded;

        } catch (Exception $e) {
            return self::unauthorised('Invalid or expired token: ' . $e->getMessage());
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Nothing to do after the response
    }

    /**
     * Return a 401 JSON response immediately.
     */
    private static function unauthorised(string $message): ResponseInterface
    {
        $response = response();
        $response->setStatusCode(401);
        $response->setContentType('application/json');
        $response->setBody(json_encode([
            'success' => false,
            'message' => $message,
        ]));
        return $response;
    }
}
