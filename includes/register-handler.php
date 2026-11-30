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
session_start();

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

$errors = [];

// ── Validate name ──
if (empty($name)) {
    $errors['name'] = 'Full name is required.';
}

// ── Validate email ──
if (empty($email)) {
    $errors['email'] = 'Email is required.';
} elseif (!preg_match('/^[a-zA-Z0-9._%+\-]+@(miuegypt\.edu\.eg|miu\.edu\.eg)$/i', $email)) {
    $errors['email'] = 'Must be a valid @miuegypt.edu.eg or @miu.edu.eg address.';
}

// ── Validate password (same rules as frontend) ──
if (empty($password)) {
    $errors['password'] = 'Password is required.';
} else {
    $pwErrors = [];
    if (strlen($password) < 8)          $pwErrors[] = 'at least 8 characters';
    if (!preg_match('/[A-Z]/', $password)) $pwErrors[] = 'one uppercase letter';
    if (!preg_match('/[a-z]/', $password)) $pwErrors[] = 'one lowercase letter';
    if (!preg_match('/[0-9]/', $password)) $pwErrors[] = 'one number';
    if (!preg_match('/[^A-Za-z0-9]/', $password)) $pwErrors[] = 'one special character';
    if (!empty($pwErrors)) {
        $errors['password'] = 'Password needs: ' . implode(', ', $pwErrors) . '.';
    }
}

// ── Validate confirm password ──
if (empty($confirm)) {
    $errors['confirmPassword'] = 'Please confirm your password.';
} elseif ($password !== $confirm) {
    $errors['confirmPassword'] = 'Passwords do not match.';
}

// ── Validate student ID ──
if (empty($studentId)) {
    $errors['studentId'] = 'Student ID is required.';
} elseif (!preg_match('/^\d{4}-\d{4,5}$/', $studentId)) {
    $errors['studentId'] = 'Invalid format. Use YYYY-NNNNN (e.g. 2022-12345).';
}

// ── Validate faculty ──
$validFaculties = [
    'Engineering', 'Computer Science', 'Business', 'Mass Communication',
    'Oral & Dental Medicine', 'Pharmacy', 'Arts & Design', 'Languages',
    'Dentistry', 'Language & Translation'
];
if (empty($faculty)) {
    $errors['faculty'] = 'Please select your faculty.';
} elseif (!in_array($faculty, $validFaculties, true)) {
    $errors['faculty'] = 'Invalid faculty selection.';
}

// Return errors if any
if (!empty($errors)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit;
}

// ── Check for duplicate email ──
$pdo  = Database::get();
$stmt = $pdo->prepare("SELECT id FROM users WHERE LOWER(email) = LOWER(?)");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    http_response_code(409);
    echo json_encode(['success' => false, 'errors' => ['email' => 'An account with this email already exists.']]);
    exit;
}

// ── Check for duplicate student ID ──
$stmt = $pdo->prepare("SELECT id FROM users WHERE student_id = ?");
$stmt->execute([$studentId]);
if ($stmt->fetch()) {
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
$newId = $stmt->fetchColumn();

// ── Start session ──
$_SESSION['user'] = [
    'id'        => $newId,
    'name'      => $name,
    'email'     => strtolower($email),
    'role'      => 'student',
    'studentId' => $studentId,
    'faculty'   => $faculty,
];

echo json_encode([
    'success'  => true,
    'redirect' => '/views/home.php',
    'user'     => $_SESSION['user']
]);

