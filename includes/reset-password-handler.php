<?php
/**
 * Reset Password Handler
 *
 * Accepts POST with otp + newPassword + confirmPassword.
 * Verifies the OTP against password_resets table.
 * Updates the user's password.
 * Returns JSON response.
 */

require_once __DIR__ . '/../config/database.php';
session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$otp         = trim($_POST['otp'] ?? '');
$newPassword = $_POST['newPassword'] ?? '';
$confirm     = $_POST['confirmPassword'] ?? '';
$email       = $_SESSION['reset_email'] ?? '';

$errors = [];

if (empty($email)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Session expired. Please start the forgot password process again.']);
    exit;
}

if (empty($otp)) {
    $errors['otp'] = 'Reset code is required.';
}

// Validate password (same rules as registration)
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
    $errors['confirmPassword'] = 'Please confirm your password.';
} elseif ($newPassword !== $confirm) {
    $errors['confirmPassword'] = 'Passwords do not match.';
}

if (!empty($errors)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit;
}

// Look up user
$pdo  = Database::get();
$stmt = $pdo->prepare("SELECT id FROM users WHERE LOWER(email) = LOWER(?)");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'User not found.']);
    exit;
}

// Verify OTP
$hashedOtp = hash('sha256', $otp);
$stmt = $pdo->prepare("
    SELECT id FROM password_resets 
    WHERE user_id = ? AND token = ? AND used = FALSE AND expires_at > NOW()
");
$stmt->execute([$user['id'], $hashedOtp]);
$reset = $stmt->fetch();

if (!$reset) {
    http_response_code(400);
    echo json_encode(['success' => false, 'errors' => ['otp' => 'Invalid or expired code. Please request a new one.']]);
    exit;
}

// Update password
$pdo->beginTransaction();
try {
    // Hash new password
    $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$hashedPassword, $user['id']]);

    // Mark token as used
    $stmt = $pdo->prepare("UPDATE password_resets SET used = TRUE WHERE id = ?");
    $stmt->execute([$reset['id']]);

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to update password.']);
    exit;
}

// Clear session reset data
unset($_SESSION['reset_email']);

echo json_encode(['success' => true, 'message' => 'Password updated successfully!', 'redirect' => '/views/login.php']);

