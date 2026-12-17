<?php
/**
 * ProfileController — MVC Controller for User Profile, Avatar & Password Changes
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../utils/validation.php';

class ProfileController extends BaseController {
    public function show(int $userId): array {
        $row = User::findById($this->pdo, $userId);
        if (!$row) {
            return $this->error('User not found.', 404);
        }

        $profile = User::toSessionArray($row);
        $profile['createdAt'] = $row['created_at'] ?? null;

        return $this->json(['success' => true, 'user' => $profile]);
    }

    public function uploadAvatar(int $userId, array $files, array $sessionUser): array {
        if (!isset($files['avatar']) || $files['avatar']['error'] !== UPLOAD_ERR_OK) {
            $errCode = $files['avatar']['error'] ?? UPLOAD_ERR_NO_FILE;
            $msg = ($errCode === UPLOAD_ERR_INI_SIZE || $errCode === UPLOAD_ERR_FORM_SIZE)
                ? 'Choose an image smaller than 1 MB.'
                : 'Please choose a valid image file.';
            return $this->error($msg, 422);
        }

        $tmp  = (string) ($files['avatar']['tmp_name'] ?? '');
        $size = (int) ($files['avatar']['size'] ?? 0);
        if ($size <= 0 || $size > 1 * 1024 * 1024) {
            return $this->error('Choose an image smaller than 1 MB.', 422);
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($tmp);
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($mime, $allowedMimes, true) || @getimagesize($tmp) === false) {
            return $this->error('Only JPG, PNG, and WebP images are allowed.', 422);
        }

        $bytes = file_get_contents($tmp);
        if ($bytes === false) {
            return $this->error('Could not read your photo. Please try again.', 500);
        }

        $avatarUrl = 'data:' . $mime . ';base64,' . base64_encode($bytes);
        $this->pdo->prepare("UPDATE users SET avatar_url = ?, updated_at = NOW() WHERE id = ?")
            ->execute([$avatarUrl, $userId]);

        $sessionUser['avatarUrl'] = $avatarUrl;
        return $this->json([
            'success'   => true,
            'message'   => 'Profile photo updated.',
            'avatarUrl' => $avatarUrl,
            'user'      => $sessionUser,
        ]);
    }

    public function removeAvatar(int $userId, array $sessionUser): array {
        $this->pdo->prepare("UPDATE users SET avatar_url = NULL, updated_at = NOW() WHERE id = ?")
            ->execute([$userId]);

        $sessionUser['avatarUrl'] = null;
        return $this->json([
            'success'   => true,
            'message'   => 'Profile photo removed.',
            'avatarUrl' => null,
            'user'      => $sessionUser,
        ]);
    }

    public function updateNotifications(int $userId, array $post, array $sessionUser): array {
        $stmt = $this->pdo->prepare("SELECT notif_maintenance, notif_lost_found, notif_announcements FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        if (!$row) {
            return $this->error('User not found.', 404);
        }

        $parseBool = static function (string $key, bool $fallback) use ($post): ?bool {
            if (!array_key_exists($key, $post)) {
                return $fallback;
            }
            return filter_var($post[$key], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        };

        $maintenance   = $parseBool('maintenance', (bool) $row['notif_maintenance']);
        $lostFound     = $parseBool('lostFound', (bool) $row['notif_lost_found']);
        $announcements = $parseBool('announcements', (bool) $row['notif_announcements']);

        if ($maintenance === null || $lostFound === null || $announcements === null) {
            return $this->error('Invalid notification preference value.', 422);
        }

        $this->pdo->prepare("
            UPDATE users
            SET notif_maintenance = ?, notif_lost_found = ?, notif_announcements = ?, updated_at = NOW()
            WHERE id = ?
        ")->execute([
            $maintenance ? 'true' : 'false',
            $lostFound ? 'true' : 'false',
            $announcements ? 'true' : 'false',
            $userId,
        ]);

        $prefs = [
            'maintenance'   => $maintenance,
            'lostFound'     => $lostFound,
            'announcements' => $announcements,
        ];
        $sessionUser['notifPrefs'] = $prefs;

        return $this->json([
            'success'    => true,
            'message'    => 'Notification preferences saved.',
            'notifPrefs' => $prefs,
            'user'       => $sessionUser,
        ]);
    }

    public function changePassword(int $userId, array $post): array {
        $currentPassword = (string) ($post['currentPassword'] ?? '');
        $newPassword     = (string) ($post['newPassword'] ?? '');
        $confirm         = (string) ($post['confirmPassword'] ?? '');

        $errors = [];
        if ($currentPassword === '') {
            $errors['currentPassword'] = 'Current password is required.';
        }
        if ($pwErr = validatePasswordStrength($newPassword, 'New password is required.')) {
            $errors['newPassword'] = $pwErr;
        }
        if ($confirm === '') {
            $errors['confirmPassword'] = 'Please confirm your new password.';
        } elseif ($newPassword !== $confirm) {
            $errors['confirmPassword'] = 'Passwords do not match.';
        }
        if ($newPassword !== '' && $newPassword === $currentPassword) {
            $errors['newPassword'] = 'New password cannot be the same as your current password.';
        }

        if (!empty($errors)) {
            return $this->json(['success' => false, 'errors' => $errors], 422);
        }

        $row = User::findById($this->pdo, $userId);
        if (!$row || !password_verify($currentPassword, $row['password'])) {
            return $this->json([
                'success' => false,
                'errors'  => ['currentPassword' => 'Current password is incorrect.'],
            ], 401);
        }

        if (password_verify($newPassword, $row['password'])) {
            return $this->json([
                'success' => false,
                'errors'  => ['newPassword' => 'New password cannot be the same as your current password.'],
            ], 422);
        }

        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
        $this->pdo->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?")
            ->execute([$hashedPassword, $userId]);

        return $this->json(['success' => true, 'message' => 'Password changed successfully.']);
    }
}
