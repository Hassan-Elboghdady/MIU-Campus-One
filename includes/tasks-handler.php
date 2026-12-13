<?php
/**
 * Tasks Handler — Thin HTTP entrypoint delegating to TaskController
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

function readTaskInput(): array {
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($contentType, 'application/json') !== false) {
        return json_decode(file_get_contents('php://input'), true) ?? [];
    }
    return BaseController::readJsonOrPost();
}

try {
    switch ($method) {
        case 'GET':
            BaseController::emit($ctrl->handleGet($_GET, $user));
            break;
        case 'POST':
            BaseController::emit($ctrl->handlePost(readTaskInput(), $user));
            break;
        case 'PATCH':
        case 'PUT':
            BaseController::emit($ctrl->updateTask($user, readTaskInput(), $_GET['id'] ?? null));
            break;
        case 'DELETE':
            $input   = readTaskInput();
            $idParam = trim((string) ($_GET['id'] ?? $input['id'] ?? ''));
            BaseController::emit($ctrl->deleteTask($idParam, $user));
            break;
        default:
            BaseController::emit($ctrl->methodNotAllowed());
    }
} catch (TaskNotFoundException $e) {
    BaseController::emit(['status' => 404, 'body' => ['success' => false, 'error' => $e->getMessage()]]);
} catch (TaskForbiddenException $e) {
    BaseController::emit(['status' => 403, 'body' => ['success' => false, 'error' => $e->getMessage()]]);
} catch (TaskConflictException $e) {
    BaseController::emit(['status' => 409, 'body' => ['success' => false, 'error' => $e->getMessage()]]);
} catch (TaskValidationException $e) {
    BaseController::emit(['status' => 422, 'body' => ['success' => false, 'error' => $e->getMessage()]]);
} catch (Throwable $e) {
    BaseController::emit(['status' => 500, 'body' => ['success' => false, 'error' => 'A server error occurred while processing the task.']]);
}
