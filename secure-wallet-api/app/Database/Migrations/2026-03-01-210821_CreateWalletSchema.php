<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class CreateWalletSchema extends Migration
{
    public function up()
    {
        // 1. Create the 'users' table
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 10,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'name' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => false,
            ],
            'email' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => false,
            ],
            // Stores bcrypt hash — always 60 chars, 255 gives future headroom
            'password' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => false,
            ],
            'created_at' => [
                'type'    => 'TIMESTAMP',
                'null'    => false,
                'default' => new RawSql('CURRENT_TIMESTAMP'),
            ],
        ]);

        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('email', 'uq_users_email');

        $this->forge->createTable('users', true, [
            'ENGINE'         => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
        ]);

        // 2. Create the 'wallets' table
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 10,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'user_id' => [
                'type'     => 'INT',
                'constraint' => 10,
                'unsigned' => true,
                'null'     => false,
            ],
            // DECIMAL(10,2) stores values up to 99,999,999.99 precisely
            'balance' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
                'null'       => false,
                'default'    => '0.00',
            ],
        ]);

        $this->forge->addPrimaryKey('id');

        // One wallet per user — enforced at DB level
        $this->forge->addUniqueKey('user_id', 'uq_wallets_user_id');

        $this->forge->createTable('wallets', true, [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
        ]);

        $this->db->query('
            ALTER TABLE `wallets`
            ADD CONSTRAINT `fk_wallets_user`
                FOREIGN KEY (`user_id`)
                REFERENCES `users`(`id`)
                ON DELETE CASCADE
        ');

        // 3. Create the 'transactions' table
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 10,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'wallet_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => false,
            ],
            // Restricts type to known values at the storage level
            'type' => [
                'type'       => "ENUM('credit','debit')",
                'null'       => false,
            ],
            'amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
                'null'       => false,
            ],
            'created_at' => [
                'type'    => 'TIMESTAMP',
                'null'    => false,
                'default' => new RawSql('CURRENT_TIMESTAMP'),
            ],
        ]);

        $this->forge->addPrimaryKey('id');

        // Regular index (not unique) — many transactions share the same wallet_id
        $this->forge->addKey('wallet_id', false, false, 'idx_transactions_wallet_id');

        $this->forge->createTable('transactions', true, [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
        ]);

        // FK to wallets — cascade deletes orphaned transaction rows
        $this->db->query('
            ALTER TABLE `transactions`
            ADD CONSTRAINT `fk_transactions_wallet`
                FOREIGN KEY (`wallet_id`)
                REFERENCES `wallets`(`id`)
                ON DELETE CASCADE
        ');
    }

    public function down()
    {
        $this->forge->dropTable('users', true);
        $this->forge->dropTable('wallets', true);
        $this->forge->dropTable('transactions', true);
    
    }
}
