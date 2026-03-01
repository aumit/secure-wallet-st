<?php

namespace App\Controllers\API;

use App\Controllers\BaseController;
use App\Services\WalletService;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;

/**
 * WalletController
 *
 * HTTP façade for wallet operations.
 * All business logic is delegated to WalletService.
 * Protected by JwtAuthFilter — see app/Config/Filters.php.
 */
class WalletController extends BaseController
{
    public function __construct(private WalletService $walletService) {}

    // -------------------------------------------------------------------------
    // GET /api/wallet/{userId}
    // -------------------------------------------------------------------------

    /**
     * Return the balance for the specified user's wallet.
     */
    public function balance(int $userId): ResponseInterface
    {
        try {
            $balance = $this->walletService->getBalance($userId);

            return $this->respond([
                'success' => true,
                'data'    => ['user_id' => $userId, 'balance' => $balance],
                'message' => '',
            ]);
        } catch (RuntimeException $e) {
            return $this->errorResponse($e);
        }
    }

    // -------------------------------------------------------------------------
    // POST /api/wallet/credit
    // -------------------------------------------------------------------------

    /**
     * Credit (add) an amount to the user's wallet.
     *
     * Body: { "userId": int, "amount": float }
     */
    public function credit(): ResponseInterface
    {
        $data = $this->request->getJSON(true);

        if ($error = $this->validateWalletInput($data)) {
            return $error;
        }

        try {
            $result = $this->walletService->credit((int) $data['userId'], (float) $data['amount']);

            return $this->respond([
                'success' => true,
                'data'    => $result,
                'message' => 'Credit successful.',
            ]);
        } catch (RuntimeException $e) {
            return $this->errorResponse($e);
        }
    }

    // -------------------------------------------------------------------------
    // POST /api/wallet/debit
    // -------------------------------------------------------------------------

    /**
     * Debit (subtract) an amount from the user's wallet.
     *
     * Body: { "userId": int, "amount": float }
     */
    public function debit(): ResponseInterface
    {
        $data = $this->request->getJSON(true);

        if ($error = $this->validateWalletInput($data)) {
            return $error;
        }

        try {
            $result = $this->walletService->debit((int) $data['userId'], (float) $data['amount']);

            return $this->respond([
                'success' => true,
                'data'    => $result,
                'message' => 'Debit successful.',
            ]);
        } catch (RuntimeException $e) {
            return $this->errorResponse($e);
        }
    }

    // -------------------------------------------------------------------------
    // GET /api/wallet/{userId}/transactions?page=1
    // -------------------------------------------------------------------------

    /**
     * Return paginated transaction history for a user's wallet.
     */
    public function transactions(int $userId): ResponseInterface
    {
        $page = max(1, (int) $this->request->getGet('page'));

        try {
            $result = $this->walletService->getTransactions($userId, $page);

            return $this->respond([
                'success' => true,
                'data'    => $result['data'],
                'pager'   => $result['pager'],
                'message' => '',
            ]);
        } catch (RuntimeException $e) {
            return $this->errorResponse($e);
        }
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Validate incoming wallet credit/debit body.
     * Returns a ResponseInterface on failure, null on success.
     */
    private function validateWalletInput(?array $data): ?ResponseInterface
    {
        if (empty($data['userId']) || !is_numeric($data['userId']) || (int) $data['userId'] <= 0) {
            return $this->respond([
                'success' => false,
                'message' => 'userId must be a positive integer.',
            ], 422);
        }

        if (!isset($data['amount']) || !is_numeric($data['amount']) || (float) $data['amount'] <= 0) {
            return $this->respond([
                'success' => false,
                'message' => 'amount must be a positive number.',
            ], 422);
        }

        return null;
    }

    /**
     * Map a RuntimeException to an appropriate HTTP error response.
     */
    private function errorResponse(RuntimeException $e): ResponseInterface
    {
        $statusMap = [404 => 404, 422 => 422];
        $status    = $statusMap[$e->getCode()] ?? 500;

        return $this->respond([
            'success' => false,
            'message' => $e->getMessage(),
        ], $status);
    }
}
