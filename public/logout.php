<?php
require_once __DIR__ . '/../auth/session_auth.php';

logoutUser();

header('Location: login.php');
exit;
