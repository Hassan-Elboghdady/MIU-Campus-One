<?php
/**
 * Logout Handler — Clears Remember Me token, destroys session, returns JSON.
 */

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../controllers/BaseController.php';

clearRememberToken();
$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 42000,
        'path'     => $p['path'] ?: '/',
        'domain'   => $p['domain'] ?? '',
        'secure'   => isHttpsRequest() || !empty($p['secure']),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

session_destroy();

BaseController::emit([
    'status' => 200,
    'body'   => ['success' => true, 'redirect' => '/views/login.php'],
]);
