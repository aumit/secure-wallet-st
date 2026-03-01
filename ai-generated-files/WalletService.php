<?php

namespace App\Services;

use App\Models\WalletModel;
use App\Models\TransactionModel;
use Exception;
use RuntimeException;

/**
 * WalletService
 *
 * Contains ALL wallet business logic.
 * Controllers must never perform wallet operations directly.
 *
 * Transaction safety:
 * - All balance mutations use SELECT ... FOR UPDATE to prevent race conditions.
 * - DB transactions ensure atomicity: either both the balance update AND
 *   the transaction record succeed, or neither does.
 * - On any exception, the DB transaction is rolled back.
 */
class WalletService
{
    public function __construct(
        private WalletModel $walletModel,
        private TransactionModel $transactionModel
    ) {}

    /**
     * Return the current balance for a user.
     *
     * @param  int $userId
     * @return float
     * @throws RuntimeException if wallet not found
     */
    public function getBalance(int $userId): float
    {
        $wallet = $this->walletModel->findByUserId($userId);

        if (!$wallet) {
            throw new RuntimeException("Wallet not found for user #{$userId}.", 404);
        }

        return (float) $wallet['balance'];
    }

    /**
     * Credit (add) an amount to a user's wallet.
     *
     * Uses a DB transaction with FOR UPDATE locking so that concurrent
     * requests cannot read a stale balance before both writes complete.
     *
     * @param  int   $userId
     * @param  float $amount  Must be > 0
     * @return array  Updated wallet data
     * @throws RuntimeException
     */
    public function credit(int $userId, float $amount): array
    {
        $this->assertPositiveAmount($amount);

        $db = db_connect();
        $db->transBegin(); // --- BEGIN TRANSACTION ---

        try {
            // Lock the row so no concurrent process can read/write concurrently
            $wallet = $this->walletModel->findByUserIdForUpdate($userId);

            if (!$wallet) {
                throw new RuntimeException("Wallet not found for user #{$userId}.", 404);
            }

            $newBalance = (float) $wallet['balance'] + $amount;

            // Update balance
            $this->walletModel->updateBalance($wallet['id'], $newBalance);

            // Record the transaction
            $this->transactionModel->record($wallet['id'], 'credit', $amount);

            $db->transCommit(); // --- COMMIT ---

            return ['wallet_id' => $wallet['id'], 'balance' => $newBalance];

        } catch (Exception $e) {
            $db->transRollback(); // --- ROLLBACK on any error ---
            throw $e;
        }
    }

    /**
     * Debit (subtract) an amount from a user's wallet.
     *
     * Same transaction + locking pattern as credit().
     * Throws if balance would go negative.
     *
     * @param  int   $userId
     * @param  float $amount  Must be > 0
     * @return array  Updated wallet data
     * @throws RuntimeException
     */
    public function debit(int $userId, float $amount): array
    {
        $this->assertPositiveAmount($amount);

        $db = db_connect();
        $db->transBegin(); // --- BEGIN TRANSACTION ---

        try {
            // Lock the row exclusively for this transaction
            $wallet = $this->walletModel->findByUserIdForUpdate($userId);

            if (!$wallet) {
                throw new RuntimeException("Wallet not found for user #{$userId}.", 404);
            }

            // Prevent negative balance — CRITICAL business rule
            if ((float) $wallet['balance'] < $amount) {
                throw new RuntimeException('Insufficient balance.', 422);
            }

            $newBalance = (float) $wallet['balance'] - $amount;

            // Update balance
            $this->walletModel->updateBalance($wallet['id'], $newBalance);

            // Record the transaction
            $this->transactionModel->record($wallet['id'], 'debit', $amount);

            $db->transCommit(); // --- COMMIT ---

            return ['wallet_id' => $wallet['id'], 'balance' => $newBalance];

        } catch (Exception $e) {
            $db->transRollback(); // --- ROLLBACK on any error ---
            throw $e;
        }
    }

    /**
     * Return paginated transaction history for a user's wallet.
     *
     * @param  int $userId
     * @param  int $page
     * @return array
     * @throws RuntimeException
     */
    public function getTransactions(int $userId, int $page = 1): array
    {
        $wallet = $this->walletModel->findByUserId($userId);

        if (!$wallet) {
            throw new RuntimeException("Wallet not found for user #{$userId}.", 404);
        }

        return $this->transactionModel->getPaginatedByWallet($wallet['id'], $page);
    }

    /**
     * Guard: amount must be a positive, non-zero number.
     *
     * @throws RuntimeException
     */
    private function assertPositiveAmount(float $amount): void
    {
        if ($amount <= 0) {
            throw new RuntimeException('Amount must be greater than zero.', 422);
        }
    }
}
