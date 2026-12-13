<?php
/**
 * ModelFactory — Factory Design Pattern for Domain Models
 *
 * Centralizes instantiation and PDO dependency injection for all BaseModel
 * subclasses (`User`, `Menu`, `Report`, `Task`, `LostFound`).
 */

require_once __DIR__ . '/BaseModel.php';
require_once __DIR__ . '/User.php';
require_once __DIR__ . '/Menu.php';
require_once __DIR__ . '/Report.php';
require_once __DIR__ . '/Task.php';
require_once __DIR__ . '/LostFound.php';

class ModelFactory {
    public static function create(string $type, ?PDO $pdo = null, array $data = []): BaseModel {
        $key = strtolower(trim($type));
        return match ($key) {
            'user', 'users'                    => new User($pdo, $data),
            'menu', 'menus'                    => new Menu($pdo, $data),
            'report', 'reports'                => new Report($pdo, $data),
            'task', 'tasks'                    => new Task($pdo, $data),
            'lostfound', 'lost_found', 'lf_item'=> new LostFound($pdo, $data),
            default => throw new InvalidArgumentException("Unknown model type: {$type}"),
        };
    }

    public static function getSupportedTypes(): array {
        return ['user', 'menu', 'report', 'task', 'lostfound'];
    }
}
