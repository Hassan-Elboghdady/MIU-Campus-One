<?php
require_once __DIR__ . '/middleware/auth.php';
$user = getCurrentUser();
header('Location: ' . ($user ? getRoleHome($user['role']) : '/views/index.php'));
exit;
