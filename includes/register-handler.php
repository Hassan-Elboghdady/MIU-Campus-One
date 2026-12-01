<?php
/**
 * Register Handler — Student self-registration
 *
 * Accepts POST with name, email, password, confirmPassword, studentId, faculty.
 * Validates all fields, hashes password, inserts into database.
 * Returns JSON response.
 *
 * Usage: fetch('/includes/register-handler.php', { method: 'POST', body: formData })
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../utils/validation.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

// Get input
$name       = trim($_POST['name'] ?? '');
$email      = trim($_POST['email'] ?? '');
$password   = $_POST['password'] ?? '';
$confirm    = $_POST['confirmPassword'] ?? '';
$studentId  = trim($_POST['studentId'] ?? '');
$faculty    = trim($_POST['faculty'] ?? '');
$remember   = filter_var($_POST['remember'] ?? false, FILTER_VALIDATE_BOOLEAN);

$errors = [];

// ── Validate name ──
if (empty($name)) {
    $errors['name'] = 'Full name is required.';
}

// ── Validate email ──
if ($emailErr = validateMiuEmail($email)) {
    $errors['email'] = $emailErr;
}

// ── Validate password (same rules as frontend) ──
if ($pwErr = validatePasswordStrength($password)) {
    $errors['password'] = $pwErr;
}

// ── Validate confirm password ──
if (empty($confirm)) {
    $errors['confirmPassword'] = 'Please confirm your password.';
} elseif ($password !== $confirm) {
    $errors['confirmPassword'] = 'Passwords do not match.';
}

// ── Validate student ID ──
if ($sidErr = validateStudentId($studentId)) {
    $errors['studentId'] = $sidErr;
}

// ── Validate faculty ──
if (empty($faculty)) {
    $errors['faculty'] = 'Please select your faculty.';
} elseif (!in_array($faculty, getValidFaculties(), true)) {
    $errors['faculty'] = 'Invalid faculty selection.';
}

// Return errors if any
if (!empty($errors)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit;
}

// ── Check for duplicate email ──
$pdo = Database::get();
if (User::emailExists($pdo, $email)) {
    http_response_code(409);
    echo json_encode(['success' => false, 'errors' => ['email' => 'An account with this email already exists.']]);
    exit;
}

// ── Check for duplicate student ID ──
if (User::studentIdExists($pdo, $studentId)) {
    http_response_code(409);
    echo json_encode(['success' => false, 'errors' => ['studentId' => 'This Student ID is already registered.']]);
    exit;
}

// ── Insert new user ──
$hashedPassword = password_hash($password, PASSWORD_BCRYPT);

$stmt = $pdo->prepare("
    INSERT INTO users (name, email, password, role, student_id, faculty)
    VALUES (?, ?, ?, 'student', ?, ?)
    RETURNING id
");
$stmt->execute([$name, strtolower($email), $hashedPassword, $studentId, $faculty]);
$newId = (int) $stmt->fetchColumn();

$createdUser = User::findById($pdo, $newId);

// ── Start session ──
session_regenerate_id(true);
$_SESSION['user'] = $createdUser ? User::toSessionArray($createdUser) : [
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

if ($remember) {
    issueRememberToken($pdo, $newId);
} else {
    clearRememberToken($pdo);
}

echo json_encode([
    'success'  => true,
    'redirect' => '/views/home.php',
    'user'     => $_SESSION['user']
]);

