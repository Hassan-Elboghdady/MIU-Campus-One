<?php
/**
 * Admin Users Handler — CRUD for user management
 *
 * GET    → list all users (with optional ?search= and ?role= filters)
 * POST   → create a new user
 * PUT    → update an existing user (requires 'id' in body)
 * DELETE → delete a user (requires 'id' in body)
 *
 * All endpoints require admin role.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../utils/validation.php';

header('Content-Type: application/json');

$user = requireApiRole(['admin']);
$pdo  = Database::get();

$method = $_SERVER['REQUEST_METHOD'];

// For PUT and DELETE, read raw input
if ($method === 'PUT' || $method === 'DELETE') {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
} else {
    $input = $_POST;
}

switch ($method) {

    // ════════════════════════════════════════════════════════════════════
    // GET — List all users
    // ════════════════════════════════════════════════════════════════════
    case 'GET':
        $search = trim($_GET['search'] ?? '');
        $role   = trim($_GET['role'] ?? '');

        $sql    = "SELECT id, name, email, role, student_id, faculty, is_active, created_at FROM users WHERE 1=1";
        $params = [];

        if ($search !== '') {
            $sql .= " AND (LOWER(name) LIKE ? OR LOWER(email) LIKE ?)";
            $like = '%' . strtolower($search) . '%';
            $params[] = $like;
            $params[] = $like;
        }
        if ($role !== '') {
            $sql .= " AND role = ?";
            $params[] = $role;
        }

        $sql .= " ORDER BY id ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $users = $stmt->fetchAll();

        // Map DB column names to frontend-friendly names
        $result = array_map(function ($u) {
            return [
                'id'        => $u['id'],
                'name'      => $u['name'],
                'email'     => $u['email'],
                'role'      => $u['role'],
                'studentId' => $u['student_id'],
                'faculty'   => $u['faculty'],
                'isActive'  => (bool) $u['is_active'],
                'createdAt' => $u['created_at'],
            ];
        }, $users);

        echo json_encode(['success' => true, 'users' => $result, 'total' => count($result)]);
        break;

    // ════════════════════════════════════════════════════════════════════
    // POST — Create a new user
    // ════════════════════════════════════════════════════════════════════
    case 'POST':
        $name      = trim($input['name'] ?? '');
        $email     = trim($input['email'] ?? '');
        $password  = $input['password'] ?? '';
        $role      = $input['role'] ?? 'student';
        $studentId = trim($input['studentId'] ?? '');
        $faculty   = trim($input['faculty'] ?? '');

        $errors = [];

        if (empty($name)) $errors['name'] = 'Full name is required.';
        if ($emailErr = validateMiuEmail($email)) $errors['email'] = $emailErr;
        if ($pwErr = validatePasswordStrength($password)) $errors['password'] = $pwErr;

        if (!in_array($role, getValidRoles(), true))
            $errors['role'] = 'Invalid role.';

        if ($role === 'student') {
            if ($sidErr = validateStudentId($studentId)) $errors['studentId'] = $sidErr;
            if (empty($faculty)) $errors['faculty'] = 'Faculty is required for students.';
        }

        if (!empty($errors)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'errors' => $errors]);
            exit;
        }

        // Check duplicate email
        if (User::emailExists($pdo, $email)) {
            http_response_code(409);
            echo json_encode(['success' => false, 'errors' => ['email' => 'An account with this email already exists.']]);
            exit;
        }

        // Check duplicate student ID
        if ($role === 'student' && !empty($studentId) && User::studentIdExists($pdo, $studentId)) {
            http_response_code(409);
            echo json_encode(['success' => false, 'errors' => ['studentId' => 'This Student ID is already registered.']]);
            exit;
        }

        // Insert
        $hashed = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("
            INSERT INTO users (name, email, password, role, student_id, faculty)
            VALUES (?, ?, ?, ?, ?, ?)
            RETURNING id
        ");
        $stmt->execute([
            $name,
            strtolower($email),
            $hashed,
            $role,
            $role === 'student' ? $studentId : null,
            $role === 'student' ? $faculty : null,
        ]);
        $newId = $stmt->fetchColumn();

        echo json_encode([
            'success' => true,
            'user'    => [
                'id'        => $newId,
                'name'      => $name,
                'email'     => strtolower($email),
                'role'      => $role,
                'studentId' => $role === 'student' ? $studentId : null,
                'faculty'   => $role === 'student' ? $faculty : null,
            ],
        ]);
        break;

    // ════════════════════════════════════════════════════════════════════
    // PUT — Update an existing user
    // ════════════════════════════════════════════════════════════════════
    case 'PUT':
        $id       = (int) ($input['id'] ?? 0);
        $name     = trim($input['name'] ?? '');
        $email    = trim($input['email'] ?? '');
        $role     = $input['role'] ?? '';
        $faculty  = trim($input['faculty'] ?? '');
        $studentId= trim($input['studentId'] ?? '');
        $password = $input['password'] ?? '';  // optional — only update if provided

        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'User ID is required.']);
            exit;
        }

        // Verify user exists
        $existing = User::findById($pdo, $id);
        if (!$existing) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'User not found.']);
            exit;
        }

        $isActive = array_key_exists('isActive', $input)
            ? filter_var($input['isActive'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)
            : (bool) $existing['is_active'];

        $errors = [];
        if ($isActive === null) {
            $errors['isActive'] = 'Invalid account status.';
        } elseif ($id === (int) $user['id'] && $isActive === false) {
            $errors['isActive'] = 'You cannot deactivate your own account.';
        }
        if (empty($name)) $errors['name'] = 'Full name is required.';
        if ($emailErr = validateMiuEmail($email)) $errors['email'] = $emailErr;

        if (empty($role)) $errors['role'] = 'Role is required.';
        elseif (!in_array($role, getValidRoles(), true)) $errors['role'] = 'Invalid role.';

        if (!empty($studentId)) {
            if ($sidErr = validateStudentId($studentId)) {
                $errors['studentId'] = $sidErr;
            }
        }

        // If changing email, check for duplicates
        if (empty($errors['email']) && strtolower($email) !== strtolower($existing['email']) && User::emailExists($pdo, $email, $id)) {
            $errors['email'] = 'An account with this email already exists.';
        }

        // Check duplicate student ID if provided
        if (!empty($studentId) && empty($errors['studentId']) && User::studentIdExists($pdo, $studentId, $id)) {
            $errors['studentId'] = 'This Student ID is already registered.';
        }

        // If password provided, validate it
        if (!empty($password)) {
            if ($pwErr = validatePasswordStrength($password)) {
                $errors['password'] = $pwErr;
            }
        }

        if (!empty($errors)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'errors' => $errors]);
            exit;
        }

        // Build update
        $sql = "UPDATE users SET name = ?, email = ?, role = ?, student_id = ?, faculty = ?, is_active = ?, updated_at = NOW()";
        $params = [$name, strtolower($email), $role, $studentId ?: null, $faculty ?: null, $isActive ? 'true' : 'false'];

        if (!empty($password)) {
            $sql .= ", password = ?";
            $params[] = password_hash($password, PASSWORD_BCRYPT);
        }

        $sql .= " WHERE id = ?";
        $params[] = $id;

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        echo json_encode(['success' => true, 'message' => 'User updated successfully.']);
        break;

    // ════════════════════════════════════════════════════════════════════
    // DELETE — Remove a user
    // ════════════════════════════════════════════════════════════════════
    case 'DELETE':
        $id = (int) ($input['id'] ?? 0);

        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'User ID is required.']);
            exit;
        }

        // Prevent admin from deleting themselves
        if ($id === (int) $user['id']) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'You cannot delete your own account.']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ?");
        $stmt->execute([$id]);
        if (!$stmt->fetch()) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'User not found.']);
            exit;
        }

        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);

        echo json_encode(['success' => true, 'message' => 'User deleted successfully.']);
        break;

    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Method not allowed']);
}

