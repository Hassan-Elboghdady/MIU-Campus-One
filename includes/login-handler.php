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
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../models/User.php';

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
$remember = filter_var($_POST['remember'] ?? false, FILTER_VALIDATE_BOOLEAN);

// Validate
if (empty($email) || empty($password)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Email and password are required.']);
    exit;
}

// Look up user
$pdo  = Database::get();
$user = User::findByEmail($pdo, $email);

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
session_regenerate_id(true);
$_SESSION['user'] = User::toSessionArray($user);

if ($remember) {
    issueRememberToken($pdo, (int) $user['id']);
} else {
    clearRememberToken($pdo);
}

$redirect = getRoleHome($user['role']);

echo json_encode([
    'success'  => true,
    'redirect' => $redirect,
    'user'     => $_SESSION['user']
]);

