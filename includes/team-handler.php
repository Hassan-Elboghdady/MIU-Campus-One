<?php
/**
 * Team Handler — Thin HTTP entrypoint delegating to TaskController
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
            BaseController::emit($ctrl->listTeam($_GET));
            break;

        case 'PATCH':
        case 'PUT':
            $input  = BaseController::readJsonOrPost();
            $techId = (int) ($input['id'] ?? $_GET['id'] ?? 0);
            BaseController::emit($ctrl->updateTeamMember($techId, $user, $input));
            break;

        default:
            BaseController::emit($ctrl->methodNotAllowed());
    }
} catch (TaskNotFoundException $e) {
    BaseController::emit(['status' => 404, 'body' => ['success' => false, 'error' => $e->getMessage()]]);
} catch (TaskForbiddenException $e) {
    BaseController::emit(['status' => 403, 'body' => ['success' => false, 'error' => $e->getMessage()]]);
} catch (TaskValidationException $e) {
    BaseController::emit(['status' => 422, 'body' => ['success' => false, 'error' => $e->getMessage()]]);
} catch (Throwable $e) {
    BaseController::emit(['status' => 500, 'body' => ['success' => false, 'error' => 'Could not load or update maintenance team.']]);
}
