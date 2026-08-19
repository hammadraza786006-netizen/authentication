<?php
require_once __DIR__ . '/../config/db.php';
session_start();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT id, email, password_hash, role FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // Note: role is NEVER read from $_POST. It only ever comes from the DB row.
    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id']; // only the id is trusted in session; role is re-fetched every request
        $_SESSION['email']   = $user['email'];

        $redirect = $user['role'] === 'internal_bd'
            ? '/auth-rbac/internal/dashboard.php'
            : '/auth-rbac/client/dashboard.php';

        header('Location: ' . $redirect);
        exit;
    }

    $error = 'Invalid email or password.';
}
?>
<!DOCTYPE html>
<html>
<head><title>Login</title></head>
<body>
    <h1>Login</h1>
    <?php if ($error): ?>
        <p style="color:red;"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>
    <form method="POST">
        <label>Email: <input type="email" name="email" required></label><br><br>
        <label>Password: <input type="password" name="password" required></label><br><br>
        <button type="submit">Login</button>
    </form>
    <p>Test users (after running database/seed.php):</p>
    <ul>
        <li>internal@example.com / password123 (internal_bd)</li>
        <li>client@example.com / password123 (external_client)</li>
    </ul>
</body>
</html>
