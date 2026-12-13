<?php
/**
 * Change Requests Handler — Thin HTTP entrypoint delegating to TaskController
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../controllers/ControllerFactory.php';

header('Content-Type: application/json');

$user   = requireApiRole(['staff', 'technician', 'manager', 'admin']);
$pdo    = Database::get();
/** @var TaskController $ctrl */
$ctrl   = ControllerFactory::make('task', $pdo);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    switch ($method) {
        case 'GET':
            BaseController::emit($ctrl->listChangeRequests($_GET, $user));
            break;
        case 'POST':
            BaseController::emit($ctrl->createChangeRequest($user, BaseController::readJsonOrPost()));
            break;
        case 'PUT':
        case 'PATCH':
            BaseController::emit($ctrl->respondChangeRequest($user, BaseController::readJsonOrPost()));
            break;
        default:
            BaseController::emit($ctrl->methodNotAllowed());
    }
} catch (TaskNotFoundException $e) {
    BaseController::emit(['status' => 404, 'body' => ['success' => false, 'error' => $e->getMessage()]]);
} catch (TaskValidationException $e) {
    BaseController::emit(['status' => 422, 'body' => ['success' => false, 'error' => $e->getMessage()]]);
} catch (Throwable $e) {
    BaseController::emit(['status' => 500, 'body' => ['success' => false, 'error' => 'A server error occurred while processing the request.']]);
}
