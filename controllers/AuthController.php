<?php
/**
 * AuthController — MVC Controller for Authentication & Password Recovery
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../utils/validation.php';
require_once __DIR__ . '/../utils/RoleStrategy.php';

class AuthController extends BaseController {
    public function login(array $post): array {
        $email    = trim((string) ($post['email'] ?? ''));
        $password = (string) ($post['password'] ?? '');
        $remember = filter_var($post['remember'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($email === '' || $password === '') {
            return $this->error('Email and password are required.', 400);
        }

        $user = User::findByEmail($this->pdo, $email);
        if (!$user) {
            return $this->error('Invalid email or password.', 401);
        }

        if (!$user['is_active']) {
            return $this->error('This account has been deactivated.', 403);
        }

        if (!password_verify($password, $user['password'])) {
            return $this->error('Invalid email or password.', 401);
        }

        $sessionUser = User::toSessionArray($user);
        $redirect    = RoleStrategyFactory::forRole($user['role'])->getHomeUrl();

        return [
            'status' => 200,
            'body'   => [
                'success'  => true,
                'redirect' => $redirect,
                'user'     => $sessionUser,
            ],
            'meta'   => [
                'userId'      => (int) $user['id'],
                'remember'    => $remember,
                'sessionUser' => $sessionUser,
            ],
        ];
    }

    public function register(array $post): array {
        $name      = trim((string) preg_replace('/\s+/', ' ', (string) ($post['name'] ?? '')));
        $email     = trim((string) ($post['email'] ?? ''));
        $password  = (string) ($post['password'] ?? '');
        $confirm   = (string) ($post['confirmPassword'] ?? '');
        $studentId = normalizeStudentId((string) ($post['studentId'] ?? ''));
        $faculty   = trim((string) ($post['faculty'] ?? ''));
        $remember  = filter_var($post['remember'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $errors = [];
        if ($name === '') {
            $errors['name'] = 'Full name is required.';
        }
        if ($emailErr = validateMiuEmail($email)) {
            $errors['email'] = $emailErr;
        }
        if ($pwErr = validatePasswordStrength($password)) {
            $errors['password'] = $pwErr;
        }
        if ($confirm === '') {
            $errors['confirmPassword'] = 'Please confirm your password.';
        } elseif ($password !== $confirm) {
            $errors['confirmPassword'] = 'Passwords do not match.';
        }
        if ($sidErr = validateStudentId($studentId)) {
            $errors['studentId'] = $sidErr;
        }
        if ($faculty === '') {
            $errors['faculty'] = 'Please select your faculty.';
        } elseif (!in_array($faculty, getValidFaculties(), true)) {
            $errors['faculty'] = 'Invalid faculty selection.';
        }

        if (!empty($errors)) {
            return $this->json(['success' => false, 'errors' => $errors], 422);
        }

        $dupErrors = [];
        if (User::nameExists($this->pdo, $name)) {
            $dupErrors['name'] = 'An account with this full name already exists.';
        }
        if (User::emailExists($this->pdo, $email)) {
            $dupErrors['email'] = 'An account with this email already exists.';
        }
        if (User::studentIdExists($this->pdo, $studentId)) {
            $dupErrors['studentId'] = 'This Student ID is already registered.';
        }
        if (!empty($dupErrors)) {
            return $this->json(['success' => false, 'errors' => $dupErrors], 409);
        }

        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $this->pdo->prepare("
            INSERT INTO users (name, email, password, role, student_id, faculty)
            VALUES (?, ?, ?, 'student', ?, ?)
            RETURNING id
        ");
        $stmt->execute([$name, strtolower($email), $hashedPassword, $studentId, $faculty]);
        $newId = (int) $stmt->fetchColumn();

        $createdUser = User::findById($this->pdo, $newId);
        $sessionUser = $createdUser ? User::toSessionArray($createdUser) : [
            'id'         => $newId,
            'name'       => $name,
            'email'      => strtolower($email),
            'role'       => 'student',
            'studentId'  => $studentId,
            'faculty'    => $faculty,
            'avatarUrl'  => null,
            'notifPrefs' => [
                'maintenance'   => true,
                'lostFound'     => true,
                'announcements' => false,
            ],
        ];

        return [
            'status' => 200,
            'body'   => [
                'success'  => true,
                'redirect' => RoleStrategyFactory::forRole('student')->getHomeUrl(),
                'user'     => $sessionUser,
            ],
            'meta'   => [
                'userId'      => $newId,
                'remember'    => $remember,
                'sessionUser' => $sessionUser,
            ],
        ];
    }

    public function requestPasswordReset(array $post, ?callable $mailSender = null): array {
        $email = trim((string) ($post['email'] ?? ''));
        if ($email === '') {
            return $this->error('Email is required.', 400);
        }

        $user = User::findByEmail($this->pdo, $email);
        if (!$user || !$user['is_active']) {
            return $this->json([
                'success' => true,
                'message' => 'If that email is registered, a reset code has been sent.',
            ]);
        }

        $otp       = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $hashedOtp = hash('sha256', $otp);

        $this->pdo->prepare("DELETE FROM password_resets WHERE user_id = ?")->execute([$user['id']]);
        $this->pdo->prepare("
            INSERT INTO password_resets (user_id, token, expires_at)
            VALUES (?, ?, NOW() + INTERVAL '15 minutes')
        ")->execute([$user['id'], $hashedOtp]);

        try {
            if ($mailSender !== null) {
                $mailSender($email, $user['name'], $otp);
            } else {
                require_once __DIR__ . '/../config/mail.php';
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
            }
        } catch (Throwable $e) {
            return $this->error('Failed to send email. Please try again.', 500);
        }

        return [
            'status' => 200,
            'body'   => [
                'success' => true,
                'message' => 'If that email is registered, a reset code has been sent.',
            ],
            'meta'   => [
                'resetEmail' => strtolower($email),
                'otp'        => $otp,
            ],
        ];
    }

    public function resetPassword(array $post, string $sessionEmail): array {
        $otp         = trim((string) ($post['otp'] ?? ''));
        $newPassword = (string) ($post['newPassword'] ?? '');
        $confirm     = (string) ($post['confirmPassword'] ?? '');

        if ($sessionEmail === '') {
            return $this->error('Session expired. Please start the forgot password process again.', 400);
        }

        $errors = [];
        if ($otp === '') {
            $errors['otp'] = 'Reset code is required.';
        }
        if ($pwErr = validatePasswordStrength($newPassword, 'New password is required.')) {
            $errors['newPassword'] = $pwErr;
        }
        if ($confirm === '') {
            $errors['confirmPassword'] = 'Please confirm your password.';
        } elseif ($newPassword !== $confirm) {
            $errors['confirmPassword'] = 'Passwords do not match.';
        }

        if (!empty($errors)) {
            return $this->json(['success' => false, 'errors' => $errors], 422);
        }

        $user = User::findByEmail($this->pdo, $sessionEmail);
        if (!$user) {
            return $this->error('User not found.', 400);
        }

        $hashedOtp = hash('sha256', $otp);
        $stmt = $this->pdo->prepare("
            SELECT id FROM password_resets 
            WHERE user_id = ? AND token = ? AND used = FALSE AND expires_at > NOW()
        ");
        $stmt->execute([$user['id'], $hashedOtp]);
        $reset = $stmt->fetch();

        if (!$reset) {
            return $this->json([
                'success' => false,
                'errors'  => ['otp' => 'Invalid or expired code. Please request a new one.'],
            ], 400);
        }

        if (!empty($user['password']) && password_verify($newPassword, $user['password'])) {
            return $this->json([
                'success' => false,
                'errors'  => ['newPassword' => 'New password cannot be the same as your current password.'],
            ], 422);
        }

        $this->pdo->beginTransaction();
        try {
            $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
            $this->pdo->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?")
                ->execute([$hashedPassword, $user['id']]);
            $this->pdo->prepare("UPDATE password_resets SET used = TRUE WHERE id = ?")
                ->execute([$reset['id']]);
            $this->pdo->prepare("DELETE FROM remember_tokens WHERE user_id = ?")
                ->execute([$user['id']]);
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            return $this->error('Failed to update password.', 500);
        }

        return $this->json([
            'success'  => true,
            'message'  => 'Password updated successfully!',
            'redirect' => '/views/login.php',
        ]);
    }
}
