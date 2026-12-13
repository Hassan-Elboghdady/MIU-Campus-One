<?php
/**
 * Profile Handler — Thin HTTP entrypoint delegating to ProfileController
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../controllers/ControllerFactory.php';

header('Content-Type: application/json');

$user = requireApiAuth();
$pdo  = Database::get();
/** @var ProfileController $controller */
$controller = ControllerFactory::make('profile', $pdo);
$method     = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    BaseController::emit($controller->show((int) $user['id']));
    exit;
}

if ($method === 'POST') {
    $action = $_POST['action'] ?? 'update_profile';

    if ($action === 'upload_avatar') {
        $res = $controller->uploadAvatar((int) $user['id'], $_FILES, $_SESSION['user']);
        if ($res['status'] === 200 && isset($res['body']['user'])) {
            $_SESSION['user'] = $res['body']['user'];
        }
        BaseController::emit($res);
        exit;
    }

    if ($action === 'remove_avatar') {
        $res = $controller->removeAvatar((int) $user['id'], $_SESSION['user']);
        if ($res['status'] === 200 && isset($res['body']['user'])) {
            $_SESSION['user'] = $res['body']['user'];
        }
        BaseController::emit($res);
        exit;
    }

    if ($action === 'update_notifications') {
        $res = $controller->updateNotifications((int) $user['id'], $_POST, $_SESSION['user']);
        if ($res['status'] === 200 && isset($res['body']['user'])) {
            $_SESSION['user'] = $res['body']['user'];
        }
        BaseController::emit($res);
        exit;
    }

    BaseController::emit(['status' => 403, 'body' => ['success' => false, 'error' => 'Only admins can edit account information.']]);
    exit;
}

BaseController::emit($controller->methodNotAllowed());
