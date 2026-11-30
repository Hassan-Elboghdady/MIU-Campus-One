<?php
/**
 * Login Handler
 * 
 * Accepts POST with email + password.
 * Verifies against the database using password_verify().
 * Sets $_SESSION['user'] on success.
 * Returns JSON response.
 *
 * Usage: fetch('/includes/login-handler.php', { method: 'POST', body: formData })
 */

require_once __DIR__ . '/../config/database.php';
session_start();

header('Content-Type: application/json');

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

// Get input
$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

// Validate
if (empty($email) || empty($password)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Email and password are required.']);
    exit;
}

// Look up user
$pdo  = Database::get();
$stmt = $pdo->prepare("SELECT id, name, email, password, role, student_id, faculty, is_active FROM users WHERE LOWER(email) = LOWER(?)");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Invalid email or password.']);
    exit;
}

// Check if account is active
if (!$user['is_active']) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'This account has been deactivated.']);
    exit;
}

// Verify password
if (!password_verify($password, $user['password'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Invalid email or password.']);
    exit;
}

// Start session — store user info (never store password in session)
$_SESSION['user'] = [
    'id'        => $user['id'],
    'name'      => $user['name'],
    'email'     => $user['email'],
    'role'      => $user['role'],
    'studentId' => $user['student_id'],
    'faculty'   => $user['faculty'],
];

// Return success with redirect URL
$roleHome = [
    'student'            => '/views/home.php',
    'staff'              => '/views/staff-dashboard.php',
    'technician'         => '/views/staff-dashboard.php',
    'manager'            => '/views/manager-dashboard.php',
    'lost-found-staff'   => '/views/staff-lost-found.php',
    'lost-found-manager' => '/views/maneger-lost-found.php',
    'admin'              => '/views/admin-panel.php',
];

$redirect = $roleHome[$user['role']] ?? '/views/home.php';

echo json_encode([
    'success'  => true,
    'redirect' => $redirect,
    'user'     => $_SESSION['user']
]);

