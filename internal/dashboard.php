<?php
require_once __DIR__ . '/../middleware/role_middleware.php';

$user = requireRole('internal_bd'); // 401 if not logged in, 403 if wrong role
?>
<!DOCTYPE html>
<html>
<head><title>Internal Dashboard</title></head>
<body>
    <h1>Welcome, Internal BD Team</h1>
    <p>Role: Internal BD Team</p>
    <p>You have access to internal resources.</p>
    <p>Logged in as: <?= htmlspecialchars($user['email']) ?></p>
    <p><a href="/auth-rbac/auth/logout.php">Logout</a></p>
</body>
</html>
