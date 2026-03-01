<?php

namespace App\Controllers\API;

use App\Controllers\BaseController;
use App\Libraries\JwtService;
use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * AuthController
 *
 * Handles user authentication.
 * HTTP layer only — no password hashing logic lives here.
 */
class AuthController extends BaseController
{
    public function __construct(
        private UserModel $userModel,
        private JwtService $jwtService
    ) {}

    /**
     * POST /api/login
     *
     * Validates credentials, verifies hashed password, returns JWT.
     */
    public function login(): ResponseInterface
    {
        // --- Input validation ---
        $rules = [
            'email'    => 'required|valid_email|max_length[255]',
            'password' => 'required|min_length[6]|max_length[255]',
        ];

        if (!$this->validate($rules)) {
            return $this->failValidation($this->validator->getErrors());
        }

        $email    = $this->request->getJsonVar('email');
        $password = $this->request->getJsonVar('password');

        // --- Lookup user ---
        $user = $this->userModel->findByEmail($email);

        if (!$user || !password_verify($password, $user['password'])) {
            return $this->respond([
                'success' => false,
                'message' => 'Invalid credentials.',
            ], 401);
        }

        // --- Generate token ---
        $token = $this->jwtService->generateToken($user);

        return $this->respond([
            'success' => true,
            'data'    => [
                'token' => $token,
                'user'  => [
                    'id'    => $user['id'],
                    'name'  => $user['name'],
                    'email' => $user['email'],
                ],
            ],
            'message' => 'Login successful.',
        ]);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function failValidation(array $errors): ResponseInterface
    {
        return $this->respond([
            'success' => false,
            'message' => 'Validation failed.',
            'errors'  => $errors,
        ], 422);
    }
}
