<?php
/**
 * Auth Middleware — Session check + Role-based access control
 * 
 * Usage at the top of any protected page:
 *   require_once __DIR__ . '/../includes/auth.php';
 *   $user = requireAuth();                          // any logged-in user
 *   $user = requireRole(['manager', 'admin']);       // only these roles
 */

session_start();

/**
 * Check if a user is logged in. 
 * Returns the user array from $_SESSION, or redirects to login.
 */
function requireAuth(): array {
    if (empty($_SESSION['user'])) {
        header('Location: /views/login.php');
        exit;
    }
    return $_SESSION['user'];
}

/**
 * Check if the logged-in user has one of the allowed roles.
 * Returns the user array, or redirects to login with an error.
 */
function requireRole(array $allowedRoles): array {
    $user = requireAuth();
    if (!in_array($user['role'], $allowedRoles, true)) {
        // Send them back to their own dashboard
        $home = getRoleHome($user['role']);
        header("Location: $home");
        exit;
    }
    return $user;
}

/**
 * Get the current user if logged in, or null if not.
 * Does NOT redirect — use this for pages that work for both guests and users.
 */
function getCurrentUser(): ?array {
    return $_SESSION['user'] ?? null;
}

/**
 * Map each role to its home page.
 */
function getRoleHome(string $role): string {
    $map = [
        'student'            => '/views/home.php',
        'staff'              => '/views/staff-dashboard.php',
        'technician'         => '/views/staff-dashboard.php',
        'manager'            => '/views/manager-dashboard.php',
        'lost-found-staff'   => '/views/staff-lost-found.php',
        'lost-found-manager' => '/views/maneger-lost-found.php',
        'admin'              => '/views/admin-panel.php',
    ];
    return $map[$role] ?? '/views/login.php';
}

