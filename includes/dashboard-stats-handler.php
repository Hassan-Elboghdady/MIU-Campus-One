<?php
/**
 * Dashboard Stats Handler — Thin HTTP entrypoint delegating to TaskController
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../controllers/ControllerFactory.php';

header('Content-Type: application/json');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    BaseController::emit(['status' => 405, 'body' => ['success' => false, 'error' => 'Method not allowed']]);
    exit;
}

$user = requireApiRole(['staff', 'technician', 'manager', 'admin']);
$pdo  = Database::get();
/** @var TaskController $ctrl */
$ctrl = ControllerFactory::make('task', $pdo);
BaseController::emit($ctrl->dashboardStats($user));
