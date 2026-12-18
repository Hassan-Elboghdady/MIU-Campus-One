<?php
/**
 * Auth Middleware — Session check, Remember Me persistence & Role-based access control
 *
 * Usage at the top of any protected page:
 *   require_once __DIR__ . '/../middleware/auth.php';
 *   $user = requireAuth();                          // any logged-in user
 *   $user = requireRole(['manager', 'admin']);      // only these roles
 *
 * Usage in JSON API handlers:
 *   $user = requireApiAuth();
 *   $user = requireApiRole(['admin']);
 */

require_once __DIR__ . '/../utils/https.php';
enforceHttpsAndSecurityHeaders();

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => isHttpsRequest(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

const CAMPUSONE_REMEMBER_COOKIE = 'campusone_remember';
const CAMPUSONE_REMEMBER_DAYS   = 30;

/**
 * Set or clear the persistent Remember Me cookie.
 */
function setRememberCookie(string $value, int $expiresAt): void {
    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        setcookie(CAMPUSONE_REMEMBER_COOKIE, $value, [
            'expires'  => $expiresAt,
            'path'     => '/',
            'secure'   => isHttpsRequest(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    if ($value === '' || $expiresAt <= time()) {
        unset($_COOKIE[CAMPUSONE_REMEMBER_COOKIE]);
    } else {
        $_COOKIE[CAMPUSONE_REMEMBER_COOKIE] = $value;
    }
}

/**
 * Create a DB-backed 30-day Remember Me token for the given user.
 */
function issueRememberToken(PDO $pdo, int $userId): void {
    $pdo->prepare("DELETE FROM remember_tokens WHERE user_id = ? AND expires_at <= NOW()")
        ->execute([$userId]);

    $selector  = bin2hex(random_bytes(12)); // 24 chars
    $validator = bin2hex(random_bytes(32)); // 64 chars
    $tokenHash = hash('sha256', $validator);

    $pdo->prepare("
        INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at)
        VALUES (?, ?, ?, NOW() + INTERVAL '30 days')
    ")->execute([$userId, $selector, $tokenHash]);

    setRememberCookie($selector . ':' . $validator, time() + (CAMPUSONE_REMEMBER_DAYS * 86400));
}

/**
 * Remove the current Remember Me token from DB (if present) and expire the cookie.
 */
function clearRememberToken(?PDO $pdo = null): void {
    $raw = $_COOKIE[CAMPUSONE_REMEMBER_COOKIE] ?? '';
    if ($raw !== '') {
        $parts = explode(':', $raw, 2);
        $selector = $parts[0] ?? '';
        if (strlen($selector) === 24 && ctype_xdigit($selector)) {
            try {
                if ($pdo === null) {
                    require_once __DIR__ . '/../config/database.php';
                    $pdo = Database::get();
                }
                $pdo->prepare("DELETE FROM remember_tokens WHERE selector = ?")->execute([$selector]);
            } catch (Throwable $e) {
                // Cookie still gets cleared even if DB cleanup fails
            }
        }
    }
    setRememberCookie('', time() - 42000);
}

/**
 * Reload the active $_SESSION['user'] from PostgreSQL so any DB edits
 * (name, role, faculty, student_id, avatar, notifications, or deactivation)
 * take effect immediately on the next request without requiring re-login.
 */
function refreshSessionUser(?PDO $pdo = null, bool $force = false): void {
    static $syncedThisRequest = false;
    $refreshInterval = 30;

    if (empty($_SESSION['user']) || !isset($_SESSION['user']['id'])) {
        return;
    }
    if ($syncedThisRequest && !$force && $pdo === null) {
        return;
    }
    $lastRefresh = (int) ($_SESSION['_user_refreshed_at'] ?? 0);
    if (!$force && $pdo === null && $lastRefresh > 0 && (time() - $lastRefresh) < $refreshInterval) {
        $syncedThisRequest = true;
        return;
    }

    try {
        if ($pdo === null) {
            require_once __DIR__ . '/../config/database.php';
            $pdo = Database::get();
        }
        require_once __DIR__ . '/../models/User.php';

        $row = User::findById($pdo, (int) $_SESSION['user']['id']);
        if (!$row || empty($row['is_active'])) {
            unset($_SESSION['user']);
            unset($_SESSION['_user_refreshed_at']);
            clearRememberToken($pdo);
        } else {
            $_SESSION['user'] = User::toSessionArray($row);
            $_SESSION['_user_refreshed_at'] = time();
        }
        $syncedThisRequest = true;
    } catch (Throwable $e) {
        // Preserve existing session state if DB is temporarily unavailable
    }
}

/**
 * Attempt to restore $_SESSION['user'] from a valid Remember Me cookie,
 * or refresh an existing session from the database.
 */
function restoreRememberedSession(): void {
    if (!empty($_SESSION['user'])) {
        refreshSessionUser();
        return;
    }
    $raw = $_COOKIE[CAMPUSONE_REMEMBER_COOKIE] ?? '';
    if ($raw === '') {
        return;
    }

    $parts = explode(':', $raw, 2);
    if (count($parts) !== 2) {
        setRememberCookie('', time() - 42000);
        return;
    }
    [$selector, $validator] = $parts;
    if (strlen($selector) !== 24 || !ctype_xdigit($selector) || strlen($validator) !== 64 || !ctype_xdigit($validator)) {
        setRememberCookie('', time() - 42000);
        return;
    }

    try {
        require_once __DIR__ . '/../config/database.php';
        require_once __DIR__ . '/../models/User.php';

        $pdo  = Database::get();
        $stmt = $pdo->prepare("
            SELECT rt.id AS rt_id, rt.token_hash,
                   u.id, u.name, u.email, u.role, u.student_id, u.faculty,
                   u.avatar_url, u.notif_maintenance, u.notif_lost_found,
                   u.notif_announcements, u.is_active
            FROM remember_tokens rt
            JOIN users u ON u.id = rt.user_id
            WHERE rt.selector = ? AND rt.expires_at > NOW() AND u.is_active = TRUE
        ");
        $stmt->execute([$selector]);
        $row = $stmt->fetch();

        if (!$row || !hash_equals($row['token_hash'], hash('sha256', $validator))) {
            $pdo->prepare("DELETE FROM remember_tokens WHERE selector = ?")->execute([$selector]);
            setRememberCookie('', time() - 42000);
            return;
        }

        // Rotate validator and extend expiry for another 30 days
        $newValidator = bin2hex(random_bytes(32));
        $newHash      = hash('sha256', $newValidator);
        $pdo->prepare("
            UPDATE remember_tokens
            SET token_hash = ?, expires_at = NOW() + INTERVAL '30 days'
            WHERE id = ?
        ")->execute([$newHash, $row['rt_id']]);

        session_regenerate_id(true);
        $_SESSION['user'] = User::toSessionArray($row);
        setRememberCookie($selector . ':' . $newValidator, time() + (CAMPUSONE_REMEMBER_DAYS * 86400));
    } catch (Throwable $e) {
        // Leave unauthenticated on DB failure
    }
}

/**
 * Check if a user is logged in.
 * Returns the user array from $_SESSION, or redirects to login.
 */
function requireAuth(): array {
    restoreRememberedSession();
    if (empty($_SESSION['user'])) {
        header('Location: /views/login.php');
        exit;
    }
    return $_SESSION['user'];
}

/**
 * Check if the logged-in user has one of the allowed roles.
 * Returns the user array, or redirects to their own home page.
 */
function requireRole(array $allowedRoles): array {
    $user = requireAuth();
    if (!in_array($user['role'], $allowedRoles, true)) {
        $home = getRoleHome($user['role']);
        header("Location: $home");
        exit;
    }
    return $user;
}

/**
 * Check if a user is logged in for JSON API endpoints.
 * Returns the user array from $_SESSION, or sends 401 JSON.
 */
function requireApiAuth(): array {
    restoreRememberedSession();
    if (empty($_SESSION['user'])) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Not authenticated.']);
        exit;
    }
    return $_SESSION['user'];
}

/**
 * Check if the logged-in user has one of the allowed roles for JSON API endpoints.
 * Returns the user array from $_SESSION, or sends 401/403 JSON.
 */
function requireApiRole(array $allowedRoles): array {
    $user = requireApiAuth();
    if (!in_array($user['role'], $allowedRoles, true)) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Access denied.']);
        exit;
    }
    return $user;
}

/**
 * Get the current user if logged in (or remembered), or null if not.
 * Does NOT redirect — use this for pages that work for both guests and users.
 */
function getCurrentUser(): ?array {
    restoreRememberedSession();
    return $_SESSION['user'] ?? null;
}

/**
 * Map each role to its home page via the Strategy Pattern.
 */
function getRoleHome(string $role): string {
    require_once __DIR__ . '/../utils/RoleStrategy.php';
    return RoleStrategyFactory::forRole($role)->getHomeUrl();
}

/**
 * Load hierarchical DB menus (header & footer) and role metadata via Menu model + RoleStrategy.
 */
function getDynamicMenuData(array $user): array {
    static $menuDataByRole = [];
    require_once __DIR__ . '/../utils/RoleStrategy.php';
    require_once __DIR__ . '/../models/Menu.php';

    $role     = strtolower(trim((string) ($user['role'] ?? 'student')));
    if (isset($menuDataByRole[$role])) {
        return $menuDataByRole[$role];
    }
    $sessionMenu = $_SESSION['_menu_data'][$role] ?? null;
    if (is_array($sessionMenu)
        && isset($sessionMenu['cached_at'], $sessionMenu['data'])
        && (time() - (int) $sessionMenu['cached_at']) < 30
        && is_array($sessionMenu['data'])) {
        $menuDataByRole[$role] = $sessionMenu['data'];
        return $menuDataByRole[$role];
    }
    $strategy = RoleStrategyFactory::forRole($role);
    $header   = [];
    $footer   = [];

    try {
        require_once __DIR__ . '/../config/database.php';
        $pdo    = Database::get();
        $header = Menu::getTreeForRole($pdo, $role, 'header');
        $footer = Menu::getTreeForRole($pdo, $role, 'footer');
    } catch (Throwable $e) {
        // Fallback gracefully if DB is temporarily unreachable
    }

    $menuDataByRole[$role] = [
        'role'       => $role,
        'badgeLabel' => $strategy->getBadgeLabel(),
        'homeUrl'    => $strategy->getHomeUrl(),
        'header'     => $header,
        'footer'     => $footer,
    ];
    $_SESSION['_menu_data'][$role] = [
        'cached_at' => time(),
        'data'      => $menuDataByRole[$role],
    ];
    return $menuDataByRole[$role];
}

/**
 * Render the dynamic header navigation items HTML from PostgreSQL `menus` table.
 */
function renderDynamicHeaderNav(array $user, string $currentScript = ''): string {
    require_once __DIR__ . '/../models/Menu.php';
    $script = $currentScript !== '' ? $currentScript : basename($_SERVER['SCRIPT_NAME'] ?? '');
    $data   = getDynamicMenuData($user);
    return Menu::renderHeaderHtml($data['header'], $script);
}

/**
 * Render the dynamic footer navigation items HTML from PostgreSQL `menus` table.
 */
function renderDynamicFooterNav(array $user, string $currentScript = ''): string {
    require_once __DIR__ . '/../models/Menu.php';
    $script = $currentScript !== '' ? $currentScript : basename($_SERVER['SCRIPT_NAME'] ?? '');
    $data   = getDynamicMenuData($user);
    return Menu::renderFooterHtml($data['footer'], $script);
}

/**
 * Emit `window.CURRENT_MENU` JSON payload so nav-switcher.js hydrates without hardcoded links.
 */
function renderDynamicMenuScript(array $user): string {
    $json = json_encode(getDynamicMenuData($user), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    return '<script>window.CURRENT_MENU = ' . $json . ';</script>';
}
