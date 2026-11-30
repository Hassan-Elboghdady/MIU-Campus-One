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
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

$user = requireAuth();
$pdo  = Database::get();

// ── GET: Return profile ──
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->prepare("SELECT id, name, email, role, student_id, faculty, avatar_url, created_at FROM users WHERE id = ?");
    $stmt->execute([$user['id']]);
    $profile = $stmt->fetch();

    if (!$profile) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'User not found.']);
        exit;
    }

    echo json_encode(['success' => true, 'user' => $profile]);
    exit;
}

// ── POST: Update profile ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name      = trim($_POST['name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $faculty   = trim($_POST['faculty'] ?? '');
    $studentId = trim($_POST['studentId'] ?? '');

    $errors = [];

    if (empty($name)) {
        $errors['name'] = 'Name is required.';
    }

    if (empty($email)) {
        $errors['email'] = 'Email is required.';
    } elseif (!preg_match('/^[a-zA-Z0-9._%+\-]+@(miuegypt\.edu\.eg|miu\.edu\.eg)$/i', $email)) {
        $errors['email'] = 'Must be a valid @miuegypt.edu.eg or @miu.edu.eg address.';
    }

    // Check duplicate email (not own)
    if (!empty($email)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE LOWER(email) = LOWER(?) AND id != ?");
        $stmt->execute([$email, $user['id']]);
        if ($stmt->fetch()) {
            $errors['email'] = 'This email is already taken by another account.';
        }
    }

    // Check duplicate student ID (not own)
    if (!empty($studentId) && $user['role'] === 'student') {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE student_id = ? AND id != ?");
        $stmt->execute([$studentId, $user['id']]);
        if ($stmt->fetch()) {
            $errors['studentId'] = 'This Student ID is already taken.';
        }
    }

    if (!empty($errors)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'errors' => $errors]);
        exit;
    }

    // Update
    $stmt = $pdo->prepare("
        UPDATE users 
        SET name = ?, email = ?, faculty = ?, student_id = ?, updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$name, strtolower($email), $faculty ?: null, $studentId ?: null, $user['id']]);

    // Update session
    $_SESSION['user']['name']      = $name;
    $_SESSION['user']['email']     = strtolower($email);
    $_SESSION['user']['faculty']   = $faculty ?: null;
    $_SESSION['user']['studentId'] = $studentId ?: null;

    echo json_encode(['success' => true, 'message' => 'Profile updated successfully.', 'user' => $_SESSION['user']]);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Method not allowed']);

