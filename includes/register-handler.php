<?php
/**
 * Register Handler — Thin HTTP entrypoint delegating to AuthController
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../controllers/ControllerFactory.php';

header('Content-Type: application/json');

$pdo = Database::get();
/** @var AuthController $controller */
$controller = ControllerFactory::make('auth', $pdo);

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    BaseController::emit($controller->methodNotAllowed());
    exit;
}

$res = $controller->register($_POST);
if ($res['status'] === 200 && !empty($res['meta'])) {
    session_regenerate_id(true);
    $_SESSION['user'] = $res['meta']['sessionUser'];

    if (!empty($res['meta']['remember'])) {
        issueRememberToken($pdo, (int) $res['meta']['userId']);
    } else {
        clearRememberToken($pdo);
    }
}

BaseController::emit($res);
