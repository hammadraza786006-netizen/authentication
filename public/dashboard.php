<?php
require_once __DIR__ . '/../auth/session_auth.php';

startSecureSession();

// Test 3: this line is what blocks logged-out users from viewing the page.
requireLogin('login.php');

$pdo  = getDbConnection();
$user = getCurrentUser($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="container">
    <h1>Dashboard</h1>
    <p class="subtitle">Protected page - session authentication</p>

    <div class="userbox">
        <p><strong><?= htmlspecialchars($user['name']) ?></strong></p>
        <p><?= htmlspecialchars($user['email']) ?></p>
        <p><span class="badge"><?= htmlspecialchars($user['role']) ?></span></p>
        <p style="color:#667085;font-size:12px;">Member since <?= htmlspecialchars($user['created_at']) ?></p>
    </div>

    <p style="font-size:13px;color:#667085;">
        This page is only reachable because <code>requireLogin()</code>
        checked <code>$_SESSION['user_id']</code>. Try opening this URL
        in a private/incognito window - you'll be redirected to login.php.
    </p>

    <form method="GET" action="logout.php">
        <button type="submit">Log out</button>
    </form>
</div>
</body>
</html>
