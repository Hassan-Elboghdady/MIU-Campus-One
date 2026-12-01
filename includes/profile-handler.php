<?php
/**
 * Profile Handler — View and update own profile
 *
 * GET:  Returns the current user's profile from the database.
 * POST: Updates name, email, faculty, student_id, avatar_url.
 *
 * Usage: fetch('/includes/profile-handler.php')           → GET
 *        fetch('/includes/profile-handler.php', { method: 'POST', body: formData }) → UPDATE
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../models/User.php';

header('Content-Type: application/json');

$user = requireApiAuth();
$pdo  = Database::get();

// ── GET: Return profile ──
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $row = User::findById($pdo, (int) $user['id']);

    if (!$row) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'User not found.']);
        exit;
    }

    $profile = User::toSessionArray($row);
    $profile['createdAt'] = $row['created_at'];

    echo json_encode(['success' => true, 'user' => $profile]);
    exit;
}

// ── POST: Update profile or manage avatar ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'update_profile';

    if ($action === 'upload_avatar') {
        if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
            $errCode = $_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE;
            $msg = ($errCode === UPLOAD_ERR_INI_SIZE || $errCode === UPLOAD_ERR_FORM_SIZE)
                ? 'Choose an image smaller than 1 MB.'
                : 'Please choose a valid image file.';
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => $msg]);
            exit;
        }

        $tmp  = $_FILES['avatar']['tmp_name'];
        $size = (int) ($_FILES['avatar']['size'] ?? 0);
        if ($size <= 0 || $size > 1 * 1024 * 1024) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'Choose an image smaller than 1 MB.']);
            exit;
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($tmp);
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($mime, $allowedMimes, true) || @getimagesize($tmp) === false) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'Only JPG, PNG, and WebP images are allowed.']);
            exit;
        }

        $bytes = file_get_contents($tmp);
        if ($bytes === false) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Could not read your photo. Please try again.']);
            exit;
        }

        $avatarUrl = 'data:' . $mime . ';base64,' . base64_encode($bytes);

        $stmt = $pdo->prepare("UPDATE users SET avatar_url = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$avatarUrl, $user['id']]);

        $_SESSION['user']['avatarUrl'] = $avatarUrl;

        echo json_encode([
            'success'   => true,
            'message'   => 'Profile photo updated.',
            'avatarUrl' => $avatarUrl,
            'user'      => $_SESSION['user'],
        ]);
        exit;
    }

    if ($action === 'remove_avatar') {
        $stmt = $pdo->prepare("UPDATE users SET avatar_url = NULL, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$user['id']]);

        $_SESSION['user']['avatarUrl'] = null;

        echo json_encode([
            'success'   => true,
            'message'   => 'Profile photo removed.',
            'avatarUrl' => null,
            'user'      => $_SESSION['user'],
        ]);
        exit;
    }

    if ($action === 'update_notifications') {
        $stmt = $pdo->prepare("SELECT notif_maintenance, notif_lost_found, notif_announcements FROM users WHERE id = ?");
        $stmt->execute([$user['id']]);
        $row = $stmt->fetch();
        if (!$row) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'User not found.']);
            exit;
        }

        $parseBool = static function (string $key, bool $fallback): ?bool {
            if (!array_key_exists($key, $_POST)) {
                return $fallback;
            }
            return filter_var($_POST[$key], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        };

        $maintenance   = $parseBool('maintenance', (bool) $row['notif_maintenance']);
        $lostFound     = $parseBool('lostFound', (bool) $row['notif_lost_found']);
        $announcements = $parseBool('announcements', (bool) $row['notif_announcements']);

        if ($maintenance === null || $lostFound === null || $announcements === null) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'Invalid notification preference value.']);
            exit;
        }

        $stmt = $pdo->prepare("
            UPDATE users
            SET notif_maintenance = ?, notif_lost_found = ?, notif_announcements = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([
            $maintenance ? 'true' : 'false',
            $lostFound ? 'true' : 'false',
            $announcements ? 'true' : 'false',
            $user['id'],
        ]);

        $_SESSION['user']['notifPrefs'] = [
            'maintenance'   => $maintenance,
            'lostFound'     => $lostFound,
            'announcements' => $announcements,
        ];

        echo json_encode([
            'success'    => true,
            'message'    => 'Notification preferences saved.',
            'notifPrefs' => $_SESSION['user']['notifPrefs'],
            'user'       => $_SESSION['user'],
        ]);
        exit;
    }

    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Only admins can edit account information.']);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Method not allowed']);

