<?php
/**
 * Admin Users Handler — Thin HTTP entrypoint delegating to AdminUserController
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../controllers/ControllerFactory.php';

header('Content-Type: application/json');

$user = requireApiRole(['admin']);
$pdo  = Database::get();
/** @var AdminUserController $ctrl */
$ctrl   = ControllerFactory::make('admin-user', $pdo);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'PUT' || $method === 'DELETE') {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
} else {
    $input = $_POST;
}

switch ($method) {
    case 'GET':
        BaseController::emit($ctrl->listUsers($_GET));
        break;
    case 'POST':
        BaseController::emit($ctrl->createUser($input));
        break;
    case 'PUT':
        BaseController::emit($ctrl->updateUser((int) ($input['id'] ?? 0), $input, (int) $user['id']));
        break;
    case 'DELETE':
        BaseController::emit($ctrl->deleteUser((int) ($input['id'] ?? 0), (int) $user['id']));
        break;
    default:
        BaseController::emit($ctrl->methodNotAllowed());
}
