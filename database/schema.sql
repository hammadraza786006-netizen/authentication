-- ============================================
-- auth_rbac database schema
-- ============================================
-- NOTE: MySQL identifiers with a hyphen (auth-rbac) require backticks
-- everywhere they're used and cause issues with some tools/frameworks,
-- so this schema uses the underscore form `auth_rbac`. If you truly need
-- the literal hyphenated name, run:
--   CREATE DATABASE `auth-rbac`;
-- and use `auth-rbac` (with backticks) in config/db.php's DB_NAME instead.

CREATE DATABASE IF NOT EXISTS auth_rbac CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE auth_rbac;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('internal_bd', 'external_client') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Test users are NOT inserted here because passwords must be hashed with
-- PHP's password_hash() at insert time. Run database/seed.php once in
-- your browser (see README) to create:
--   internal@example.com / password123   (role: internal_bd)
--   client@example.com   / password123   (role: external_client)
