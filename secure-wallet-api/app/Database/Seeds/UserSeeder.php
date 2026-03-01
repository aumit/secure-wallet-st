<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * UserSeeder
 *
 * Inserts sample users with bcrypt-hashed passwords.
 * All passwords are 'password123'.
 *
 * Usage:
 *   php spark db:seed UserSeeder
 *
 * Note: This seeder is designed to be run ONCE on a fresh database.
 * Running it again will fail on the unique email constraint — use
 *   php spark migrate:fresh --seed
 * to wipe and re-seed cleanly.
 */
class UserSeeder extends Seeder
{
    /**
     * Bcrypt hash of 'password123' (cost factor 10).
     * Pre-computed to avoid running password_hash() per row at seed time.
     */
    private const PASSWORD_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    public function run(): void
    {
        $users = [
            [
                'name'     => 'Alice Johnson',
                'email'    => 'alice@example.com',
                'password' => self::PASSWORD_HASH,
            ],
            [
                'name'     => 'Bob Smith',
                'email'    => 'bob@example.com',
                'password' => self::PASSWORD_HASH,
            ],
            [
                'name'     => 'Carol White',
                'email'    => 'carol@example.com',
                'password' => self::PASSWORD_HASH,
            ],
            [
                'name'     => 'Dave Brown',
                'email'    => 'dave@example.com',
                'password' => self::PASSWORD_HASH,
            ],
            [
                'name'     => 'Eve Davis',
                'email'    => 'eve@example.com',
                'password' => self::PASSWORD_HASH,
            ],
        ];

        // insertBatch is more efficient than individual inserts
        $this->db->table('users')->insertBatch($users);
    }
}