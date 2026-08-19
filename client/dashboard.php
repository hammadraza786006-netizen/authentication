<?php
require_once __DIR__ . '/../middleware/role_middleware.php';

$user = requireRole('external_client'); // 401 if not logged in, 403 if wrong role
?>
<!DOCTYPE html>
<html>
<head><title>Client Dashboard</title></head>
<body>
    <h1>Welcome, External Client</h1>
    <p>Role: External Client</p>
    <p>You have access to client resources.</p>
    <p>Logged in as: <?= htmlspecialchars($user['email']) ?></p>
    <p><a href="/auth-rbac/auth/logout.php">Logout</a></p>
</body>
</html>
