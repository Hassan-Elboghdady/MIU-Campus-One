<?php
/**
 * Menus API Handler — Self-Referencing Role-Based Dynamic Menu Endpoint
 *
 * GET:    Returns role-filtered hierarchical menu tree (`children` nested via parent_id)
 * POST:   [Admin] Create a menu item (supports self-referencing parent_id)
 * PUT:    [Admin] Update a menu item
 * DELETE: [Admin] Delete a menu item
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../controllers/ControllerFactory.php';

header('Content-Type: application/json');

$pdo        = Database::get();
/** @var MenuController $controller */
$controller = ControllerFactory::make('menu', $pdo);
$method     = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $user   = requireApiAuth();
    $mode   = trim((string) ($_GET['mode'] ?? 'tree'));
    $role   = trim((string) ($_GET['role'] ?? ''));
    $loc    = trim((string) ($_GET['location'] ?? 'header'));

    if ($mode === 'all') {
        requireApiRole(['admin']);
        $res = $controller->listAll($role !== '' ? $role : null);
        BaseController::emit($res);
        exit;
    }

    $targetRole = ($role !== '' && ($user['role'] ?? '') === 'admin') ? $role : ($user['role'] ?? 'student');
    $res        = $controller->getForRole($targetRole, $loc);
    BaseController::emit($res);
    exit;
}

if ($method === 'POST') {
    requireApiRole(['admin']);
    $input = BaseController::readJsonOrPost();
    BaseController::emit($controller->store($input));
    exit;
}

if ($method === 'PUT' || $method === 'PATCH') {
    requireApiRole(['admin']);
    $input = BaseController::readJsonOrPost();
    $id    = (int) ($input['id'] ?? $_GET['id'] ?? 0);
    if ($id <= 0) {
        BaseController::emit(['status' => 400, 'body' => ['success' => false, 'error' => 'Menu ID is required.']]);
        exit;
    }
    BaseController::emit($controller->update($id, $input));
    exit;
}

if ($method === 'DELETE') {
    requireApiRole(['admin']);
    $input = BaseController::readJsonOrPost();
    $id    = (int) ($_GET['id'] ?? $input['id'] ?? 0);
    if ($id <= 0) {
        BaseController::emit(['status' => 400, 'body' => ['success' => false, 'error' => 'Menu ID is required.']]);
        exit;
    }
    BaseController::emit($controller->destroy($id));
    exit;
}

BaseController::emit($controller->methodNotAllowed());
