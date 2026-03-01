<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * DatabaseSeeder
 *
 * Master seeder — calls all individual seeders in the correct
 * dependency order so foreign key constraints are never violated.
 *
 * Order:
 *   1. UserSeeder        — no dependencies
 *   2. WalletSeeder      — depends on users
 *   3. TransactionSeeder — depends on wallets
 *
 * Usage:
 *   php spark db:seed DatabaseSeeder
 *
 * Fresh wipe + re-seed:
 *   php spark migrate:fresh --seed
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(UserSeeder::class);
        $this->call(WalletSeeder::class);
        $this->call(TransactionSeeder::class);
    }
}