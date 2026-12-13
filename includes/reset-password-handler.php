<?php
/**
 * Reset Password Handler — Thin HTTP entrypoint delegating to AuthController
 */

require_once __DIR__ . '/../utils/https.php';
enforceHttpsAndSecurityHeaders();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/ControllerFactory.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => isHttpsRequest(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

header('Content-Type: application/json');

$pdo = Database::get();
/** @var AuthController $controller */
$controller = ControllerFactory::make('auth', $pdo);

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    BaseController::emit($controller->methodNotAllowed());
    exit;
}

$res = $controller->resetPassword($_POST, (string) ($_SESSION['reset_email'] ?? ''));
if ($res['status'] === 200) {
    unset($_SESSION['reset_email']);
}

BaseController::emit($res);
