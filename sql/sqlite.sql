-- @package     Callcentre Management
-- @author      Alwyn C. Joubert
-- @title       IT operations manager
-- @copyright   Copyright (c) 2024
-- @license     Proprietary License
-- Initial schema for a NEW EMPTY database only. Do not run against existing applications.
-- Shield 1.5.0 and Settings 2.4.0; upstream schemas retain their MIT licenses.
PRAGMA foreign_keys = ON;
BEGIN TRANSACTION;
CREATE TABLE `users` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `username` VARCHAR(30) NULL UNIQUE,
  `status` VARCHAR(255) NULL,
  `status_message` VARCHAR(255) NULL,
  `active` SMALLINT NOT NULL DEFAULT 0,
  `last_active` DATETIME NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `deleted_at` DATETIME NULL
);

CREATE TABLE `auth_identities` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `user_id` INTEGER NOT NULL,
  `type` VARCHAR(255) NOT NULL,
  `name` VARCHAR(255) NULL,
  `secret` VARCHAR(255) NOT NULL,
  `secret2` VARCHAR(255) NULL,
  `expires` DATETIME NULL,
  `extra` TEXT NULL,
  `force_reset` SMALLINT NOT NULL DEFAULT 0,
  `last_used_at` DATETIME NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  UNIQUE (`type`, `secret`)
);

CREATE TABLE `auth_logins` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `ip_address` VARCHAR(255) NOT NULL,
  `user_agent` VARCHAR(255) NULL,
  `id_type` VARCHAR(255) NOT NULL,
  `identifier` VARCHAR(255) NOT NULL,
  `user_id` INT NULL,
  `date` DATETIME NOT NULL,
  `success` SMALLINT NOT NULL
);

CREATE TABLE `auth_token_logins` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `ip_address` VARCHAR(255) NOT NULL,
  `user_agent` VARCHAR(255) NULL,
  `id_type` VARCHAR(255) NOT NULL,
  `identifier` VARCHAR(255) NOT NULL,
  `user_id` INT NULL,
  `date` DATETIME NOT NULL,
  `success` SMALLINT NOT NULL
);

CREATE TABLE `auth_remember_tokens` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `selector` VARCHAR(255) NOT NULL UNIQUE,
  `hashedValidator` VARCHAR(255) NOT NULL,
  `user_id` INTEGER NOT NULL,
  `expires` DATETIME NOT NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
);

CREATE TABLE `auth_groups_users` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `user_id` INTEGER NOT NULL,
  `group` VARCHAR(255) NOT NULL,
  `created_at` DATETIME NOT NULL,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
);

CREATE TABLE `auth_permissions_users` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `user_id` INTEGER NOT NULL,
  `permission` VARCHAR(255) NOT NULL,
  `created_at` DATETIME NOT NULL,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
);

CREATE TABLE `settings` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `class` VARCHAR(255) NOT NULL,
  `key` VARCHAR(255) NOT NULL,
  `value` TEXT NULL,
  `type` VARCHAR(31) NOT NULL DEFAULT 'string',
  `context` VARCHAR(255) NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL
);

CREATE TABLE `hub_audit` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `user_id` INT NULL,
  `integration` VARCHAR(24) NOT NULL,
  `action` VARCHAR(24) NOT NULL,
  `status` VARCHAR(24) NOT NULL,
  `created_at` DATETIME NOT NULL
);

CREATE INDEX `auth_logins_identity` ON `auth_logins` (`id_type`, `identifier`);
CREATE INDEX `auth_logins_user` ON `auth_logins` (`user_id`);
CREATE INDEX `auth_token_logins_identity` ON `auth_token_logins` (`id_type`, `identifier`);
CREATE INDEX `auth_token_logins_user` ON `auth_token_logins` (`user_id`);
CREATE INDEX `hub_audit_created` ON `hub_audit` (`created_at`);
COMMIT;

-- // Colossians 3:23 - Whatever you do, work at it with all your heart.
