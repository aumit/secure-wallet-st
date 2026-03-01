<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * WalletSeeder
 *
 * Creates one wallet per seeded user, with realistic starting balances.
 *
 * Depends on: UserSeeder (users must exist before wallets can be created).
 *
 * Usage:
 *   php spark db:seed WalletSeeder        (UserSeeder must have run first)
 *   php spark db:seed DatabaseSeeder      (runs all seeders in correct order)
 */
class WalletSeeder extends Seeder
{
    public function run(): void
    {
        // Resolve user IDs dynamically so this seeder stays correct even
        // if the auto_increment sequence differs across environments.
        $userIds = $this->db
            ->table('users')
            ->select('id')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        if (empty($userIds)) {
            // Guard: wallets cannot be inserted without users
            throw new \RuntimeException(
                'WalletSeeder requires users to exist. Run UserSeeder first.'
            );
        }

        // Map users to their starting balances in insertion order
        $startingBalances = [1500.00, 800.50, 250.00, 3200.75, 0.00];

        $wallets = [];
        foreach ($userIds as $index => $row) {
            $wallets[] = [
                'user_id' => $row['id'],
                'balance' => $startingBalances[$index] ?? '0.00',
            ];
        }

        $this->db->table('wallets')->insertBatch($wallets);
    }
}