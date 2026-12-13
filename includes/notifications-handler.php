<?php
/**
 * Notifications Handler — Thin HTTP entrypoint delegating to TaskController
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../controllers/ControllerFactory.php';

header('Content-Type: application/json');

$user   = requireApiAuth();
$pdo    = Database::get();
/** @var TaskController $ctrl */
$ctrl   = ControllerFactory::make('task', $pdo);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    switch ($method) {
        case 'GET':
            BaseController::emit($ctrl->listNotifications((int) $user['id'], isset($_GET['limit']) ? (string) $_GET['limit'] : null));
            break;

        case 'PATCH':
        case 'PUT':
        case 'POST':
            BaseController::emit($ctrl->markNotificationsRead((int) $user['id'], BaseController::readJsonOrPost()));
            break;

        default:
            BaseController::emit($ctrl->methodNotAllowed());
    }
} catch (Throwable $e) {
    BaseController::emit(['status' => 500, 'body' => ['success' => false, 'error' => 'Could not process notifications.']]);
}
