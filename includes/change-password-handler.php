<?php
/**
 * Change Password Handler
 *
 * Accepts POST with currentPassword, newPassword, confirmPassword.
 * Verifies old password, enforces password rules, updates in database.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

$user = requireAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$currentPassword = $_POST['currentPassword'] ?? '';
$newPassword     = $_POST['newPassword'] ?? '';
$confirm         = $_POST['confirmPassword'] ?? '';

$errors = [];

if (empty($currentPassword)) {
    $errors['currentPassword'] = 'Current password is required.';
}

// Validate new password (same rules as registration)
if (empty($newPassword)) {
    $errors['newPassword'] = 'New password is required.';
} else {
    $pwErrors = [];
    if (strlen($newPassword) < 8)              $pwErrors[] = 'at least 8 characters';
    if (!preg_match('/[A-Z]/', $newPassword))   $pwErrors[] = 'one uppercase letter';
    if (!preg_match('/[a-z]/', $newPassword))   $pwErrors[] = 'one lowercase letter';
    if (!preg_match('/[0-9]/', $newPassword))   $pwErrors[] = 'one number';
    if (!preg_match('/[^A-Za-z0-9]/', $newPassword)) $pwErrors[] = 'one special character';
    if (!empty($pwErrors)) {
        $errors['newPassword'] = 'Password needs: ' . implode(', ', $pwErrors) . '.';
    }
}

if (empty($confirm)) {
    $errors['confirmPassword'] = 'Please confirm your new password.';
} elseif ($newPassword !== $confirm) {
    $errors['confirmPassword'] = 'Passwords do not match.';
}

if ($newPassword === $currentPassword && !empty($newPassword)) {
    $errors['newPassword'] = 'New password must be different from current password.';
}

if (!empty($errors)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit;
}

// Verify current password
$pdo  = Database::get();
$stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
$stmt->execute([$user['id']]);
$row = $stmt->fetch();

if (!$row || !password_verify($currentPassword, $row['password'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'errors' => ['currentPassword' => 'Current password is incorrect.']]);
    exit;
}

// Update password
$hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
$stmt = $pdo->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
$stmt->execute([$hashedPassword, $user['id']]);

echo json_encode(['success' => true, 'message' => 'Password changed successfully.']);

