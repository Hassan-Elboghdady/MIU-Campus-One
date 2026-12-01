<?php
/**
 * Logout Handler
 *
 * Clears Remember Me token (if present), destroys the session, and returns JSON.
 * Usage: fetch('/includes/logout-handler.php', { method: 'POST' })
 */

require_once __DIR__ . '/../middleware/auth.php';

header('Content-Type: application/json');

// Clear persistent Remember Me cookie and DB token
clearRememberToken();

// Clear session data
$_SESSION = [];

// Delete session cookie
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $p['path'], $p['domain'], $p['secure'], $p['httponly']
    );
}

// Destroy session
session_destroy();

echo json_encode(['success' => true, 'redirect' => '/views/login.php']);
