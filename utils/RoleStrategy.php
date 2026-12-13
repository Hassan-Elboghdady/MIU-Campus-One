<?php
/**
 * Role Behavior Strategies (Strategy Design Pattern)
 *
 * Encapsulates role-specific landing pages, badge labels, allowed routes,
 * report actions, and priority weights so callers avoid hardcoded switch chains.
 */

interface RoleStrategyInterface {
    public function getRoleKey(): string;
    public function getDisplayTitle(): string;
    public function getHomeUrl(): string;
    public function getBadgeLabel(): string;
    public function canAccessPath(string $path): bool;
    public function getAllowedReportActions(): array;
    public function getPriorityWeight(): int;
}

abstract class AbstractRoleStrategy implements RoleStrategyInterface {
    /**
     * Normalized basenames accessible to this role.
     * Returning ['*'] grants unrestricted view access.
     */
    abstract protected function getAllowedBasenames(): array;

    public function canAccessPath(string $path): bool {
        $allowed = $this->getAllowedBasenames();
        if (in_array('*', $allowed, true)) {
            return true;
        }
        $clean = strtolower(basename((string) parse_url($path, PHP_URL_PATH)));
        return $clean !== '' && in_array($clean, $allowed, true);
    }

    public function getPriorityWeight(): int {
        return 10;
    }
}

class StudentRoleStrategy extends AbstractRoleStrategy {
    public function getRoleKey(): string { return 'student'; }
    public function getDisplayTitle(): string { return 'Student'; }
    public function getHomeUrl(): string { return '/views/home.php'; }
    public function getBadgeLabel(): string { return 'STUDENT'; }

    protected function getAllowedBasenames(): array {
        return ['home.php', 'index.php', 'map.php', 'emergency.php', 'report.php', 'my-reports.php', 'lost-and-found.php', 'profile.php'];
    }

    public function getAllowedReportActions(): array {
        return ['create', 'view_own', 'comment'];
    }

    public function getPriorityWeight(): int { return 10; }
}

class MaintenanceStaffRoleStrategy extends AbstractRoleStrategy {
    private string $roleKey;

    public function __construct(string $roleKey = 'staff') {
        $this->roleKey = $roleKey === 'technician' ? 'technician' : 'staff';
    }

    public function getRoleKey(): string { return $this->roleKey; }
    public function getDisplayTitle(): string {
        return $this->roleKey === 'technician' ? 'Technician' : 'Maintenance Staff';
    }
    public function getHomeUrl(): string { return '/views/staff-dashboard.php'; }
    public function getBadgeLabel(): string {
        return $this->roleKey === 'technician' ? 'TECHNICIAN' : 'STAFF';
    }

    protected function getAllowedBasenames(): array {
        return ['staff-dashboard.php', 'my-tasks.php', 'task-details.php', 'map.php', 'emergency.php', 'profile.php'];
    }

    public function getAllowedReportActions(): array {
        return ['view_assigned', 'update_task_status', 'request_change', 'comment'];
    }

    public function getPriorityWeight(): int { return 30; }
}

class MaintenanceManagerRoleStrategy extends AbstractRoleStrategy {
    private string $roleKey;

    public function __construct(string $roleKey = 'manager') {
        $this->roleKey = $roleKey === 'supervisor' ? 'supervisor' : 'manager';
    }

    public function getRoleKey(): string { return $this->roleKey; }
    public function getDisplayTitle(): string {
        return $this->roleKey === 'supervisor' ? 'Maintenance Supervisor' : 'Maintenance Manager';
    }
    public function getHomeUrl(): string { return '/views/manager-dashboard.php'; }
    public function getBadgeLabel(): string {
        return $this->roleKey === 'supervisor' ? 'SUPERVISOR' : 'MANAGER';
    }

    protected function getAllowedBasenames(): array {
        return ['manager-dashboard.php', 'maintenance-team.php', 'task-details.php', 'map.php', 'emergency.php', 'profile.php'];
    }

    public function getAllowedReportActions(): array {
        return ['view_all', 'assign', 'review_change_requests', 'comment', 'moderate_report'];
    }

    public function getPriorityWeight(): int { return 60; }
}

class LostFoundStaffRoleStrategy extends AbstractRoleStrategy {
    public function getRoleKey(): string { return 'lost-found-staff'; }
    public function getDisplayTitle(): string { return 'Lost & Found Staff'; }
    public function getHomeUrl(): string { return '/views/staff-lost-found.php'; }
    public function getBadgeLabel(): string { return 'L&F STAFF'; }

    protected function getAllowedBasenames(): array {
        return ['staff-lost-found.php', 'lost-and-found.php', 'map.php', 'emergency.php', 'profile.php'];
    }

    public function getAllowedReportActions(): array {
        return ['log_found_item', 'review_claims', 'handover_item'];
    }

    public function getPriorityWeight(): int { return 35; }
}

class LostFoundManagerRoleStrategy extends AbstractRoleStrategy {
    public function getRoleKey(): string { return 'lost-found-manager'; }
    public function getDisplayTitle(): string { return 'Lost & Found Manager'; }
    public function getHomeUrl(): string { return '/views/maneger-lost-found.php'; }
    public function getBadgeLabel(): string { return 'L&F MANAGER'; }

    protected function getAllowedBasenames(): array {
        return ['maneger-lost-found.php', 'staff-lost-found.php', 'lost-and-found.php', 'map.php', 'emergency.php', 'profile.php'];
    }

    public function getAllowedReportActions(): array {
        return ['moderate_items', 'approve_claims', 'dispose_item', 'view_audit'];
    }

    public function getPriorityWeight(): int { return 65; }
}

class AdminRoleStrategy extends AbstractRoleStrategy {
    public function getRoleKey(): string { return 'admin'; }
    public function getDisplayTitle(): string { return 'System Administrator'; }
    public function getHomeUrl(): string { return '/views/admin-panel.php'; }
    public function getBadgeLabel(): string { return 'ADMIN'; }

    protected function getAllowedBasenames(): array {
        return ['*'];
    }

    public function getAllowedReportActions(): array {
        return ['*'];
    }

    public function getPriorityWeight(): int { return 100; }
}

class GuestRoleStrategy extends AbstractRoleStrategy {
    public function getRoleKey(): string { return 'guest'; }
    public function getDisplayTitle(): string { return 'Guest'; }
    public function getHomeUrl(): string { return '/views/login.php'; }
    public function getBadgeLabel(): string { return 'GUEST'; }

    protected function getAllowedBasenames(): array {
        return ['index.php', 'login.php', 'register.php', 'forgot-password.php', 'reset-password.php'];
    }

    public function getAllowedReportActions(): array {
        return [];
    }

    public function getPriorityWeight(): int { return 0; }
}

class RoleContext {
    private RoleStrategyInterface $strategy;

    public function __construct(?RoleStrategyInterface $strategy = null) {
        $this->strategy = $strategy ?? new GuestRoleStrategy();
    }

    public function setStrategy(RoleStrategyInterface $strategy): void {
        $this->strategy = $strategy;
    }

    public function getStrategy(): RoleStrategyInterface {
        return $this->strategy;
    }

    public function resolveHomeUrl(): string {
        return $this->strategy->getHomeUrl();
    }

    public function getBadgeLabel(): string {
        return $this->strategy->getBadgeLabel();
    }

    public function canAccessPath(string $path): bool {
        return $this->strategy->canAccessPath($path);
    }

    public function getMetadata(): array {
        return [
            'role_key'        => $this->strategy->getRoleKey(),
            'display_title'   => $this->strategy->getDisplayTitle(),
            'home_url'        => $this->strategy->getHomeUrl(),
            'badge_label'     => $this->strategy->getBadgeLabel(),
            'allowed_actions' => $this->strategy->getAllowedReportActions(),
            'priority_weight' => $this->strategy->getPriorityWeight(),
        ];
    }
}

class RoleStrategyFactory {
    public static function forRole(string $role): RoleStrategyInterface {
        $normalized = strtolower(trim($role));
        return match ($normalized) {
            'student'            => new StudentRoleStrategy(),
            'staff', 'technician'=> new MaintenanceStaffRoleStrategy($normalized),
            'manager', 'supervisor' => new MaintenanceManagerRoleStrategy($normalized),
            'lost-found-staff'   => new LostFoundStaffRoleStrategy(),
            'lost-found-manager' => new LostFoundManagerRoleStrategy(),
            'admin'              => new AdminRoleStrategy(),
            default              => new GuestRoleStrategy(),
        };
    }

    public static function createContext(string $role): RoleContext {
        return new RoleContext(self::forRole($role));
    }
}
