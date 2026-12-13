<?php
/**
 * Change Password Handler — Thin HTTP entrypoint delegating to ProfileController
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../controllers/ControllerFactory.php';

header('Content-Type: application/json');

$user = requireApiAuth();
$pdo  = Database::get();
/** @var ProfileController $controller */
$controller = ControllerFactory::make('profile', $pdo);

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    BaseController::emit($controller->methodNotAllowed());
    exit;
}

BaseController::emit($controller->changePassword((int) $user['id'], $_POST));
