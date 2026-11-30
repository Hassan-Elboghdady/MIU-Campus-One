<?php
/**
 * Forgot Password Handler
 *
 * Accepts POST with email.
 * Generates a 6-digit OTP, saves to password_resets table,
 * and sends it via email.
 * Returns JSON response.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/mail.php';
session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$email = trim($_POST['email'] ?? '');

if (empty($email)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Email is required.']);
    exit;
}

// Look up user
$pdo  = Database::get();
$stmt = $pdo->prepare("SELECT id, name FROM users WHERE LOWER(email) = LOWER(?) AND is_active = TRUE");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) {
    // Don't reveal if email exists or not (security)
    echo json_encode(['success' => true, 'message' => 'If that email is registered, a reset code has been sent.']);
    exit;
}

// Generate 6-digit OTP
$otp = str_pad(random_int(100000, 999999), 6, '0', STR_PAD_LEFT);

// Hash the OTP before storing (so if DB is leaked, OTPs are safe)
$hashedOtp = hash('sha256', $otp);

// Delete old tokens for this user
$stmt = $pdo->prepare("DELETE FROM password_resets WHERE user_id = ?");
$stmt->execute([$user['id']]);

// Save new token (expires in 15 minutes)
$stmt = $pdo->prepare("
    INSERT INTO password_resets (user_id, token, expires_at)
    VALUES (?, ?, NOW() + INTERVAL '15 minutes')
");
$stmt->execute([$user['id'], $hashedOtp]);

// Send email
try {
    $mailer = getMailer();
    $mailer->addAddress($email, $user['name']);
    $mailer->Subject = 'CampusOne — Password Reset Code';
    $mailer->Body = "
        <div style='font-family:Arial,sans-serif;max-width:480px;margin:0 auto;padding:24px;'>
            <h2 style='color:#B80008;margin:0 0 16px;'>Password Reset</h2>
            <p>Hi <strong>{$user['name']}</strong>,</p>
            <p>You requested a password reset for your CampusOne account. Use the code below:</p>
            <div style='background:#f3f4f6;border-radius:8px;padding:20px;text-align:center;margin:20px 0;'>
                <span style='font-size:32px;font-weight:700;letter-spacing:8px;color:#111;'>{$otp}</span>
            </div>
            <p style='color:#6b7280;font-size:14px;'>This code expires in <strong>15 minutes</strong>.</p>
            <p style='color:#6b7280;font-size:14px;'>If you didn't request this, ignore this email.</p>
            <hr style='border:none;border-top:1px solid #e5e7eb;margin:24px 0;'>
            <p style='color:#9ca3af;font-size:12px;'>CampusOne — Misr International University</p>
        </div>
    ";
    $mailer->AltBody = "Your CampusOne password reset code is: $otp (expires in 15 minutes)";
    $mailer->send();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to send email. Please try again.']);
    exit;
}

// Store email in session so reset page knows which user
$_SESSION['reset_email'] = strtolower($email);

echo json_encode(['success' => true, 'message' => 'If that email is registered, a reset code has been sent.']);

