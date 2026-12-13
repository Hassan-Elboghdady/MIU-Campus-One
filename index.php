<?php
/**
 * Front Controller & Entry Point
 *
 * When invoked with `?route=...`, dispatches API actions through ControllerFactory.
 * Otherwise redirects authenticated users via RoleStrategy or guests to /views/index.php.
 */

require_once __DIR__ . '/middleware/auth.php';

$route = trim((string) ($_GET['route'] ?? ''));
if ($route !== '') {
    require_once __DIR__ . '/config/database.php';
    require_once __DIR__ . '/controllers/ControllerFactory.php';

    $user = requireApiAuth();
    $pdo  = Database::get();

    switch ($route) {
        case 'menus':
            /** @var MenuController $ctrl */
            $ctrl = ControllerFactory::make('menu', $pdo);
            $loc  = (string) ($_GET['location'] ?? 'header');
            BaseController::emit($ctrl->getForRole($user['role'] ?? 'student', $loc));
            exit;

        case 'map':
            /** @var MapController $ctrl */
            $ctrl = ControllerFactory::make('map', $pdo);
            BaseController::emit($ctrl->listMapRecords((string) ($_GET['type'] ?? 'location')));
            exit;

        case 'emergency':
            /** @var MapController $ctrl */
            $ctrl = ControllerFactory::make('map', $pdo);
            BaseController::emit($ctrl->listEmergencyContacts());
            exit;

        case 'stats':
            /** @var TaskController $ctrl */
            $ctrl = ControllerFactory::make('task', $pdo);
            BaseController::emit($ctrl->dashboardStats($user));
            exit;

        default:
            BaseController::emit(['status' => 404, 'body' => ['success' => false, 'error' => 'Route not found.']]);
            exit;
    }
}

$user = getCurrentUser();
header('Location: ' . ($user ? getRoleHome($user['role']) : '/views/index.php'));
exit;
