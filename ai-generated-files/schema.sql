-- ============================================================
-- Secure Wallet — Database Schema & Seed Data
-- MySQL 8.0+
-- ============================================================

CREATE DATABASE IF NOT EXISTS `secure_wallet`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `secure_wallet`;

-- ============================================================
-- TABLE: users
-- ============================================================
DROP TABLE IF EXISTS `transactions`;
DROP TABLE IF EXISTS `wallets`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id`         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(100)    NOT NULL,
  `email`      VARCHAR(255)    NOT NULL,
  `password`   VARCHAR(255)    NOT NULL,  -- bcrypt hash
  `created_at` TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: wallets
-- ============================================================
CREATE TABLE `wallets` (
  `id`      INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED   NOT NULL,
  `balance` DECIMAL(10,2)  NOT NULL DEFAULT '0.00',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_wallets_user_id` (`user_id`),   -- one wallet per user
  CONSTRAINT `fk_wallets_user`
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: transactions
-- ============================================================
CREATE TABLE `transactions` (
  `id`         INT UNSIGNED              NOT NULL AUTO_INCREMENT,
  `wallet_id`  INT UNSIGNED              NOT NULL,
  `type`       ENUM('credit','debit')    NOT NULL,
  `amount`     DECIMAL(10,2)             NOT NULL,
  `created_at` TIMESTAMP                 NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_transactions_wallet_id` (`wallet_id`),
  CONSTRAINT `fk_transactions_wallet`
    FOREIGN KEY (`wallet_id`) REFERENCES `wallets`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- SEED DATA — passwords are bcrypt hashes of "password123"
-- ============================================================
INSERT INTO `users` (`name`, `email`, `password`) VALUES
  ('Alice Johnson', 'alice@example.com',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
  ('Bob Smith',     'bob@example.com',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
  ('Carol White',   'carol@example.com',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
  ('Dave Brown',    'dave@example.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
  ('Eve Davis',     'eve@example.com',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

INSERT INTO `wallets` (`user_id`, `balance`) VALUES
  (1, 1500.00),
  (2,  800.50),
  (3,  250.00),
  (4, 3200.75),
  (5,    0.00);

INSERT INTO `transactions` (`wallet_id`, `type`, `amount`) VALUES
  (1, 'credit', 1000.00),
  (1, 'credit',  500.00),
  (2, 'credit', 1000.00),
  (2, 'debit',   199.50),
  (3, 'credit',  500.00),
  (3, 'debit',   250.00),
  (4, 'credit', 5000.00),
  (4, 'debit',  1799.25);
