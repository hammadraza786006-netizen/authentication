-- database/schema.sql
-- Run this file in phpMyAdmin (XAMPP) or via the mysql CLI to set up the DB.

CREATE DATABASE IF NOT EXISTS php_auth_rbac
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE php_auth_rbac;

CREATE TABLE IF NOT EXISTS users (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100)        NOT NULL,
    email      VARCHAR(150)        NOT NULL UNIQUE,
    password   VARCHAR(255)        NOT NULL,       -- stores password_hash() output, never plain text
    role       ENUM('internal_bd', 'external_client') NOT NULL DEFAULT 'external_client',
    created_at TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB;

-- Optional: a couple of sample users so you can log in immediately.
-- Password for BOTH of these is:  password123
-- (this is a real bcrypt hash, compatible with PHP's password_verify())
INSERT INTO users (name, email, password, role) VALUES
    ('Internal Tester', 'internal@example.com', '$2b$10$q/Pgyi1FSnN/DZo8wVlndun86CiYKT.7VYFBsfPcBiaTf6UsAK7zO', 'internal_bd'),
    ('External Client',  'client@example.com',   '$2b$10$q/Pgyi1FSnN/DZo8wVlndun86CiYKT.7VYFBsfPcBiaTf6UsAK7zO', 'external_client');
