<?php
/**
 * MenuController — MVC Controller for Self-Referencing Role-Based Menus
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/Menu.php';
require_once __DIR__ . '/../utils/RoleStrategy.php';

class MenuController extends BaseController {
    public function getForRole(string $roleKey, string $location = 'header'): array {
        $strategy = RoleStrategyFactory::forRole($roleKey);
        $tree     = Menu::getTreeForRole($this->pdo, $roleKey, $location);

        return $this->json([
            'success'  => true,
            'role'     => $roleKey,
            'location' => $location,
            'meta'     => [
                'displayTitle' => $strategy->getDisplayTitle(),
                'badgeLabel'   => $strategy->getBadgeLabel(),
                'homeUrl'      => $strategy->getHomeUrl(),
            ],
            'items'    => $tree,
        ]);
    }

    public function listAll(?string $roleKey = null): array {
        $rows = Menu::listAll($this->pdo, $roleKey);
        return $this->json([
            'success' => true,
            'items'   => $rows,
            'tree'    => Menu::buildTree($rows),
            'total'   => count($rows),
        ]);
    }

    public function store(array $data): array {
        try {
            $item = Menu::create($this->pdo, $data);
            return $this->json([
                'success' => true,
                'message' => 'Menu item created.',
                'item'    => $item,
            ], 201);
        } catch (InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function update(int $id, array $data): array {
        try {
            $item = Menu::update($this->pdo, $id, $data);
            if (!$item) {
                return $this->error('Menu item not found.', 404);
            }
            return $this->json([
                'success' => true,
                'message' => 'Menu item updated.',
                'item'    => $item,
            ]);
        } catch (InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function destroy(int $id): array {
        $deleted = Menu::delete($this->pdo, $id);
        if (!$deleted) {
            return $this->error('Menu item not found.', 404);
        }
        return $this->json(['success' => true, 'message' => 'Menu item deleted.']);
    }
}
