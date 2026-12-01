<?php
/**
 * Change Password Handler
 *
 * Accepts POST with currentPassword, newPassword, confirmPassword.
 * Verifies old password, enforces password rules, updates in database.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../utils/validation.php';

header('Content-Type: application/json');

$user = requireApiAuth();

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
if ($pwErr = validatePasswordStrength($newPassword, 'New password is required.')) {
    $errors['newPassword'] = $pwErr;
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
$pdo = Database::get();
$row = User::findById($pdo, (int) $user['id']);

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

