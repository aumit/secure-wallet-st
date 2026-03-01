<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * WalletModel
 *
 * Handles all database interactions for the wallets table.
 * All locking / transaction management is handled by WalletService.
 */
class WalletModel extends Model
{
    protected $table      = 'wallets';
    protected $primaryKey = 'id';

    protected $allowedFields = ['user_id', 'balance'];

    protected $returnType = 'array';

    /**
     * Fetch wallet for a given user.
     *
     * @param  int $userId
     * @return array|null
     */
    public function findByUserId(int $userId): ?array
    {
        return $this->where('user_id', $userId)->first();
    }

    /**
     * Fetch wallet with a row-level FOR UPDATE lock.
     * Must be called inside an active DB transaction.
     *
     * @param  int $userId
     * @return array|null
     */
    public function findByUserIdForUpdate(int $userId): ?array
    {
        $db = $this->db;
        $query = $db->query(
            'SELECT * FROM wallets WHERE user_id = ? LIMIT 1 FOR UPDATE',
            [$userId]
        );
        return $query->getRowArray() ?: null;
    }

    /**
     * Update wallet balance by primary key.
     *
     * @param  int   $walletId
     * @param  float $newBalance
     * @return bool
     */
    public function updateBalance(int $walletId, float $newBalance): bool
    {
        return $this->update($walletId, ['balance' => $newBalance]);
    }
}
