<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * TransactionSeeder
 *
 * Seeds representative transaction history for each wallet.
 * The records reflect the starting balances created by WalletSeeder:
 *
 *   Wallet 1 (Alice):  +1000.00, +500.00                  = 1500.00 ✓
 *   Wallet 2 (Bob):    +1000.00, -199.50                  =  800.50 ✓
 *   Wallet 3 (Carol):  +500.00,  -250.00                  =  250.00 ✓
 *   Wallet 4 (Dave):   +5000.00, -1799.25                 = 3200.75 ✓
 *   Wallet 5 (Eve):    (no transactions, balance = 0.00)
 *
 * Depends on: UserSeeder, WalletSeeder.
 *
 * Usage:
 *   php spark db:seed TransactionSeeder   (WalletSeeder must have run first)
 *   php spark db:seed DatabaseSeeder      (runs all seeders in correct order)
 */
class TransactionSeeder extends Seeder
{
    public function run(): void
    {
        // Resolve wallet IDs dynamically, ordered by user to match WalletSeeder order
        $wallets = $this->db
            ->table('wallets')
            ->select('id')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        if (count($wallets) < 4) {
            throw new \RuntimeException(
                'TransactionSeeder requires at least 4 wallets. Run WalletSeeder first.'
            );
        }

        // wallet[0] = Alice (wallet_id 1), wallet[1] = Bob, etc.
        [$w1, $w2, $w3, $w4] = array_column($wallets, 'id');

        $transactions = [
            // Alice — two credits totalling 1500.00
            ['wallet_id' => $w1, 'type' => 'credit', 'amount' => 1000.00],
            ['wallet_id' => $w1, 'type' => 'credit', 'amount' =>  500.00],

            // Bob — credit then debit, net 800.50
            ['wallet_id' => $w2, 'type' => 'credit', 'amount' => 1000.00],
            ['wallet_id' => $w2, 'type' => 'debit',  'amount' =>  199.50],

            // Carol — credit then debit, net 250.00
            ['wallet_id' => $w3, 'type' => 'credit', 'amount' =>  500.00],
            ['wallet_id' => $w3, 'type' => 'debit',  'amount' =>  250.00],

            // Dave — large credit then large debit, net 3200.75
            ['wallet_id' => $w4, 'type' => 'credit', 'amount' => 5000.00],
            ['wallet_id' => $w4, 'type' => 'debit',  'amount' => 1799.25],

            // Eve (wallet 5) intentionally has no transactions — balance stays 0.00
        ];

        $this->db->table('transactions')->insertBatch($transactions);
    }
}