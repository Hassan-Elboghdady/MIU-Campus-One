<?php
/**
 * Menu Model — Self-Referencing Role-Based Navigation Tree
 *
 * Represents rows from `menus` where `parent_id` references `menus(id)`.
 * Supports hierarchical tree construction, CRUD, and accessible HTML rendering.
 */

require_once __DIR__ . '/BaseModel.php';

class Menu extends BaseModel {
    private ?int $parentId = null;
    private string $roleKey = 'student';
    private string $label = '';
    private string $href = '#';
    private string $cssClass = '';
    private string $activeOn = '';
    private string $location = 'both';
    private int $sortOrder = 0;
    private bool $isActive = true;
    /** @var Menu[] */
    private array $children = [];

    public const VALID_LOCATIONS = ['header', 'footer', 'both'];

    public function hydrate(array $data): static {
        parent::hydrate($data);
        if (array_key_exists('parent_id', $data)) {
            $this->parentId = ($data['parent_id'] !== null && $data['parent_id'] !== '')
                ? (int) $data['parent_id']
                : null;
        }
        if (isset($data['role_key']))   $this->roleKey   = (string) $data['role_key'];
        if (isset($data['label']))      $this->label     = (string) $data['label'];
        if (isset($data['href']))       $this->href      = (string) $data['href'];
        if (isset($data['css_class']))  $this->cssClass  = (string) $data['css_class'];
        if (isset($data['active_on']))  $this->activeOn  = (string) $data['active_on'];
        if (isset($data['location']))   $this->location  = in_array($data['location'], self::VALID_LOCATIONS, true) ? $data['location'] : 'both';
        if (isset($data['sort_order'])) $this->sortOrder = (int) $data['sort_order'];
        if (array_key_exists('is_active', $data)) {
            $this->isActive = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN);
        }
        return $this;
    }

    public function getParentId(): ?int { return $this->parentId; }
    public function getRoleKey(): string { return $this->roleKey; }
    public function getLabel(): string { return $this->label; }
    public function getHref(): string { return $this->href; }
    public function getCssClass(): string { return $this->cssClass; }
    public function getActiveOn(): string { return $this->activeOn; }
    public function getLocation(): string { return $this->location; }
    public function getSortOrder(): int { return $this->sortOrder; }
    public function isActiveItem(): bool { return $this->isActive; }

    /** @return Menu[] */
    public function getChildren(): array { return $this->children; }

    public function addChild(Menu $child): static {
        $this->children[] = $child;
        return $this;
    }

    public function toArray(): array {
        return [
            'id'         => $this->id,
            'parent_id'  => $this->parentId,
            'role_key'   => $this->roleKey,
            'label'      => $this->label,
            'href'       => $this->href,
            'css_class'  => $this->cssClass,
            'active_on'  => $this->activeOn,
            'location'   => $this->location,
            'sort_order' => $this->sortOrder,
            'is_active'  => $this->isActive,
            'children'   => array_map(static fn(Menu $c) => $c->toArray(), $this->children),
        ];
    }

    /**
     * Build a recursive associative tree from flat menu rows using `parent_id`.
     */
    public static function buildTree(array $rows, ?int $parentId = null): array {
        $branch = [];
        foreach ($rows as $row) {
            $rowParent = ($row['parent_id'] !== null && $row['parent_id'] !== '')
                ? (int) $row['parent_id']
                : null;
            if ($rowParent !== $parentId) {
                continue;
            }
            $rowId = isset($row['id']) ? (int) $row['id'] : null;
            $item = [
                'id'         => $rowId,
                'parent_id'  => $rowParent,
                'role_key'   => (string) ($row['role_key'] ?? ''),
                'label'      => (string) ($row['label'] ?? ''),
                'href'       => (string) ($row['href'] ?? '#'),
                'css_class'  => (string) ($row['css_class'] ?? ''),
                'active_on'  => (string) ($row['active_on'] ?? ''),
                'location'   => (string) ($row['location'] ?? 'both'),
                'sort_order' => (int) ($row['sort_order'] ?? 0),
                'is_active'  => array_key_exists('is_active', $row) ? (bool) $row['is_active'] : true,
                'children'   => $rowId !== null ? self::buildTree($rows, $rowId) : [],
            ];
            $branch[] = $item;
        }
        return $branch;
    }

    /**
     * Build a recursive tree of OOP Menu instances from flat rows.
     *
     * @return Menu[]
     */
    public static function fromRowsToObjects(array $rows, ?int $parentId = null, ?PDO $pdo = null): array {
        $branch = [];
        foreach ($rows as $row) {
            $rowParent = ($row['parent_id'] !== null && $row['parent_id'] !== '')
                ? (int) $row['parent_id']
                : null;
            if ($rowParent !== $parentId) {
                continue;
            }
            $node = new self($pdo, $row);
            $nodeId = $node->getId();
            if ($nodeId !== null) {
                foreach (self::fromRowsToObjects($rows, $nodeId, $pdo) as $child) {
                    $node->addChild($child);
                }
            }
            $branch[] = $node;
        }
        return $branch;
    }

    public static function getForRole(PDO $pdo, string $roleKey, string $location = 'header'): array {
        $loc = in_array($location, self::VALID_LOCATIONS, true) ? $location : 'header';
        $sql = "
            SELECT id, parent_id, role_key, label, href, css_class, active_on, location, sort_order, is_active
            FROM menus
            WHERE role_key = ? AND is_active = TRUE
        ";
        $params = [strtolower(trim($roleKey))];
        if ($loc !== 'both') {
            $sql .= " AND (location = ? OR location = 'both')";
            $params[] = $loc;
        }
        $sql .= " ORDER BY sort_order ASC, id ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function getTreeForRole(PDO $pdo, string $roleKey, string $location = 'header'): array {
        return self::buildTree(self::getForRole($pdo, $roleKey, $location));
    }

    public static function listAll(PDO $pdo, ?string $roleKey = null): array {
        if ($roleKey !== null && trim($roleKey) !== '') {
            $stmt = $pdo->prepare("
                SELECT id, parent_id, role_key, label, href, css_class, active_on, location, sort_order, is_active
                FROM menus
                WHERE role_key = ?
                ORDER BY sort_order ASC, id ASC
            ");
            $stmt->execute([strtolower(trim($roleKey))]);
            return $stmt->fetchAll();
        }
        $stmt = $pdo->query("
            SELECT id, parent_id, role_key, label, href, css_class, active_on, location, sort_order, is_active
            FROM menus
            ORDER BY role_key ASC, sort_order ASC, id ASC
        ");
        return $stmt->fetchAll();
    }

    public static function findById(PDO $pdo, int $id): ?array {
        $stmt = $pdo->prepare("SELECT * FROM menus WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function create(PDO $pdo, array $data): array {
        $parentId  = isset($data['parent_id']) && $data['parent_id'] !== '' ? (int) $data['parent_id'] : null;
        $roleKey   = strtolower(trim((string) ($data['role_key'] ?? 'student')));
        $label     = trim((string) ($data['label'] ?? ''));
        $href      = trim((string) ($data['href'] ?? '#'));
        $cssClass  = trim((string) ($data['css_class'] ?? ''));
        $activeOn  = trim((string) ($data['active_on'] ?? ''));
        $location  = in_array($data['location'] ?? 'both', self::VALID_LOCATIONS, true) ? $data['location'] : 'both';
        $sortOrder = (int) ($data['sort_order'] ?? 0);
        $isActive  = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true;

        if ($label === '' || $href === '' || $roleKey === '') {
            throw new InvalidArgumentException('role_key, label, and href are required.');
        }
        if ($parentId !== null) {
            $parent = self::findById($pdo, $parentId);
            if (!$parent) {
                throw new InvalidArgumentException('Parent menu item does not exist.');
            }
        }

        $stmt = $pdo->prepare("
            INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order, is_active)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            RETURNING *
        ");
        $stmt->execute([$parentId, $roleKey, $label, $href, $cssClass, $activeOn, $location, $sortOrder, $isActive]);
        return $stmt->fetch();
    }

    public static function update(PDO $pdo, int $id, array $data): ?array {
        $existing = self::findById($pdo, $id);
        if (!$existing) {
            return null;
        }
        $parentId = array_key_exists('parent_id', $data)
            ? ($data['parent_id'] !== null && $data['parent_id'] !== '' ? (int) $data['parent_id'] : null)
            : ($existing['parent_id'] !== null ? (int) $existing['parent_id'] : null);

        if ($parentId === $id) {
            throw new InvalidArgumentException('A menu item cannot reference itself as its parent.');
        }
        if ($parentId !== null) {
            $parent = self::findById($pdo, $parentId);
            if (!$parent) {
                throw new InvalidArgumentException('Parent menu item does not exist.');
            }
        }

        $roleKey   = array_key_exists('role_key', $data) ? strtolower(trim((string) $data['role_key'])) : $existing['role_key'];
        $label     = array_key_exists('label', $data) ? trim((string) $data['label']) : $existing['label'];
        $href      = array_key_exists('href', $data) ? trim((string) $data['href']) : $existing['href'];
        $cssClass  = array_key_exists('css_class', $data) ? trim((string) $data['css_class']) : $existing['css_class'];
        $activeOn  = array_key_exists('active_on', $data) ? trim((string) $data['active_on']) : $existing['active_on'];
        $location  = array_key_exists('location', $data) && in_array($data['location'], self::VALID_LOCATIONS, true)
            ? $data['location']
            : $existing['location'];
        $sortOrder = array_key_exists('sort_order', $data) ? (int) $data['sort_order'] : (int) $existing['sort_order'];
        $isActive  = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : (bool) $existing['is_active'];

        $stmt = $pdo->prepare("
            UPDATE menus
            SET parent_id = ?, role_key = ?, label = ?, href = ?, css_class = ?,
                active_on = ?, location = ?, sort_order = ?, is_active = ?
            WHERE id = ?
            RETURNING *
        ");
        $stmt->execute([$parentId, $roleKey, $label, $href, $cssClass, $activeOn, $location, $sortOrder, $isActive, $id]);
        $updated = $stmt->fetch();
        return $updated ?: null;
    }

    public static function delete(PDO $pdo, int $id): bool {
        $stmt = $pdo->prepare("DELETE FROM menus WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Instance wrapper to fetch tree using this model's injected PDO.
     */
    public function fetchTree(?string $roleKey = null, string $location = 'header'): array {
        return self::getTreeForRole($this->db(), $roleKey ?? $this->roleKey, $location);
    }

    public static function isItemActive(array $node, string $currentScript): bool {
        $script = strtolower(basename($currentScript));
        if ($script !== '' && !empty($node['active_on'])) {
            $patterns = array_map(static fn(string $p) => strtolower(trim($p)), explode(',', $node['active_on']));
            if (in_array($script, $patterns, true)) {
                return true;
            }
        }
        $hrefBase = strtolower(basename((string) parse_url((string) ($node['href'] ?? ''), PHP_URL_PATH)));
        if ($script !== '' && $hrefBase === $script) {
            return true;
        }
        foreach ($node['children'] ?? [] as $child) {
            if (self::isItemActive($child, $script)) {
                return true;
            }
        }
        return false;
    }

    public static function renderHeaderHtml(array $tree, string $currentScript = ''): string {
        $html = '';
        foreach ($tree as $node) {
            $href      = htmlspecialchars((string) ($node['href'] ?? '#'), ENT_QUOTES, 'UTF-8');
            $label     = htmlspecialchars((string) ($node['label'] ?? ''), ENT_QUOTES, 'UTF-8');
            $extraCls  = trim((string) ($node['css_class'] ?? ''));
            $isActive  = self::isItemActive($node, $currentScript);
            $ariaCurr  = $isActive ? ' aria-current="page"' : '';
            $children  = $node['children'] ?? [];
            $linkClass = trim('app-nav__link ' . $extraCls);

            if (!empty($children)) {
                $html .= '<div class="app-nav__item app-nav__item--has-children">';
                $html .= '<a href="' . $href . '" class="' . htmlspecialchars($linkClass, ENT_QUOTES, 'UTF-8') . '"'
                    . ' aria-haspopup="true" aria-expanded="false"' . $ariaCurr . '>'
                    . $label . ' <span class="app-nav__caret" aria-hidden="true">&#9662;</span></a>';
                $html .= '<div class="app-nav__submenu" role="menu">';
                foreach ($children as $child) {
                    $cHref = htmlspecialchars((string) ($child['href'] ?? '#'), ENT_QUOTES, 'UTF-8');
                    $cLbl  = htmlspecialchars((string) ($child['label'] ?? ''), ENT_QUOTES, 'UTF-8');
                    $cCurr = self::isItemActive($child, $currentScript) ? ' aria-current="page"' : '';
                    $html .= '<a href="' . $cHref . '" class="app-nav__submenu-link" role="menuitem"' . $cCurr . '>' . $cLbl . '</a>';
                }
                $html .= '</div></div>';
            } else {
                $html .= '<a href="' . $href . '" class="' . htmlspecialchars($linkClass, ENT_QUOTES, 'UTF-8') . '"' . $ariaCurr . '>' . $label . '</a>';
            }
        }
        return $html;
    }

    public static function renderFooterHtml(array $tree, string $currentScript = ''): string {
        $html = '';
        foreach ($tree as $node) {
            $href     = htmlspecialchars((string) ($node['href'] ?? '#'), ENT_QUOTES, 'UTF-8');
            $label    = htmlspecialchars((string) ($node['label'] ?? ''), ENT_QUOTES, 'UTF-8');
            $ariaCurr = self::isItemActive($node, $currentScript) ? ' aria-current="page"' : '';
            $html .= '<a href="' . $href . '" class="app-footer__link"' . $ariaCurr . '>' . $label . '</a>';
        }
        return $html;
    }
}
