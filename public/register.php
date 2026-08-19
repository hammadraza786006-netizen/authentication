<?php
require_once __DIR__ . '/../auth/session_auth.php';

startSecureSession();

// If already logged in, no need to register again.
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error   = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo = getDbConnection();

    $name            = $_POST['name'] ?? '';
    $email           = $_POST['email'] ?? '';
    $password        = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $role            = $_POST['role'] ?? 'external_client';

    if ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        [$ok, $message] = registerUser($pdo, $name, $email, $password, $role);

        if ($ok) {
            $success = 'Account created successfully. You can now log in.';
        } else {
            $error = $message;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="container">
    <h1>Create an account</h1>
    <p class="subtitle">Session-based registration</p>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="POST" action="register.php">
        <label for="name">Full name</label>
        <input type="text" id="name" name="name" required>

        <label for="email">Email</label>
        <input type="email" id="email" name="email" required>

        <label for="role">Role</label>
        <select id="role" name="role">
            <option value="external_client">External Client</option>
            <option value="internal_bd">Internal BD</option>
        </select>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" required minlength="6">

        <label for="confirm_password">Confirm password</label>
        <input type="password" id="confirm_password" name="confirm_password" required minlength="6">

        <button type="submit">Register</button>
    </form>

    <div class="footer-link">
        Already have an account? <a href="login.php">Log in</a>
    </div>
</div>
</body>
</html>
