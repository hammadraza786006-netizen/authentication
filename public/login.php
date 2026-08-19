<?php
require_once __DIR__ . '/../auth/session_auth.php';

startSecureSession();

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo = getDbConnection();

    $email    = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter both email and password.';
    } elseif (loginUser($pdo, $email, $password)) {
        header('Location: dashboard.php');
        exit;
    } else {
        // Test 2: wrong password / wrong email -> rejected
        $error = 'Invalid email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="container">
    <h1>Welcome back</h1>
    <p class="subtitle">Session-based login</p>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" required>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>

        <button type="submit">Log in</button>
    </form>

    <div class="footer-link">
        No account yet? <a href="register.php">Register</a>
    </div>

    <p class="subtitle" style="margin-top:20px;">
        Sample login: internal@example.com / password123
    </p>
</div>
</body>
</html>
