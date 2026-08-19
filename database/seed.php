<?php
// database/seed.php
// Run ONCE in your browser: http://localhost/auth-rbac/database/seed.php
// Creates the two test users with properly bcrypt-hashed passwords.
// Delete this file (or block it) after seeding on anything beyond localhost.

require_once __DIR__ . '/../config/db.php';

$users = [
    ['email' => 'internal@example.com', 'password' => 'password123', 'role' => 'internal_bd'],
    ['email' => 'client@example.com',   'password' => 'password123', 'role' => 'external_client'],
];

$stmt = $pdo->prepare(
    'INSERT INTO users (email, password_hash, role) VALUES (?, ?, ?)
     ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), role = VALUES(role)'
);

foreach ($users as $u) {
    $hash = password_hash($u['password'], PASSWORD_BCRYPT);
    $stmt->execute([$u['email'], $hash, $u['role']]);
    echo "Seeded {$u['email']} ({$u['role']})<br>";
}

echo "<p>Done. Log in at <a href='/auth-rbac/auth/login.php'>/auth-rbac/auth/login.php</a></p>";
