<?php
/**
 * ControllerFactory — Factory Design Pattern for MVC Controllers
 *
 * Centralizes instantiation and PDO dependency injection for all controllers.
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/ProfileController.php';
require_once __DIR__ . '/AdminUserController.php';
require_once __DIR__ . '/MenuController.php';
require_once __DIR__ . '/ReportController.php';
require_once __DIR__ . '/TaskController.php';
require_once __DIR__ . '/LostFoundController.php';
require_once __DIR__ . '/MapController.php';

class ControllerFactory {
    public static function make(string $name, ?PDO $pdo = null): BaseController {
        $key = strtolower(trim($name));
        return match ($key) {
            'auth'                          => new AuthController($pdo),
            'profile'                       => new ProfileController($pdo),
            'admin-user', 'admin-users'     => new AdminUserController($pdo),
            'menu', 'menus'                 => new MenuController($pdo),
            'report', 'reports'             => new ReportController($pdo),
            'task', 'tasks'                 => new TaskController($pdo),
            'lost-found', 'lostfound', 'lf' => new LostFoundController($pdo),
            'map', 'emergency'              => new MapController($pdo),
            default => throw new InvalidArgumentException("Unknown controller: {$name}"),
        };
    }

    public static function getSupportedControllers(): array {
        return ['auth', 'profile', 'admin-user', 'menu', 'report', 'task', 'lost-found', 'map'];
    }
}
