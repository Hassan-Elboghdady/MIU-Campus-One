<?php
/**
 * AdminUserController — MVC Controller for Admin User CRUD
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../utils/validation.php';

class AdminUserController extends BaseController {
    public function listUsers(array $query = []): array {
        $search = trim((string) ($query['search'] ?? ''));
        $role   = trim((string) ($query['role'] ?? ''));
        $status = trim((string) ($query['status'] ?? ''));

        $sql    = "SELECT id, name, email, role, student_id, faculty, is_active, created_at FROM users WHERE 1=1";
        $params = [];

        if ($search !== '') {
            $sql     .= " AND (LOWER(name) LIKE ? OR LOWER(email) LIKE ? OR LOWER(COALESCE(student_id, '')) LIKE ?)";
            $like     = '%' . strtolower($search) . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if ($role !== '' && $role !== 'all') {
            $sql     .= " AND role = ?";
            $params[] = $role;
        }
        if ($status === 'active') {
            $sql .= " AND is_active = TRUE";
        } elseif ($status === 'inactive') {
            $sql .= " AND is_active = FALSE";
        }
        $sql .= " ORDER BY id ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $users = $stmt->fetchAll();

        $result = array_map(static function (array $u): array {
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

        return $this->json(['success' => true, 'users' => $result, 'total' => count($result)]);
    }

    public function createUser(array $input): array {
        $name      = trim((string) preg_replace('/\s+/', ' ', (string) ($input['name'] ?? '')));
        $email     = trim((string) ($input['email'] ?? ''));
        $password  = (string) ($input['password'] ?? '');
        $role      = (string) ($input['role'] ?? 'student');
        $studentId = normalizeStudentId((string) ($input['studentId'] ?? ''));
        $faculty   = trim((string) ($input['faculty'] ?? ''));

        $errors = [];
        if ($name === '') $errors['name'] = 'Full name is required.';
        if ($emailErr = validateMiuEmail($email)) $errors['email'] = $emailErr;
        if ($pwErr = validatePasswordStrength($password)) $errors['password'] = $pwErr;
        if (!in_array($role, getValidRoles(), true)) $errors['role'] = 'Invalid role.';

        if ($role === 'student') {
            if ($sidErr = validateStudentId($studentId)) $errors['studentId'] = $sidErr;
            if ($faculty === '') $errors['faculty'] = 'Faculty is required for students.';
        }

        if (!empty($errors)) {
            return $this->json(['success' => false, 'errors' => $errors], 422);
        }

        if (User::nameExists($this->pdo, $name)) {
            return $this->json(['success' => false, 'errors' => ['name' => 'An account with this full name already exists.']], 409);
        }
        if (User::emailExists($this->pdo, $email)) {
            return $this->json(['success' => false, 'errors' => ['email' => 'An account with this email already exists.']], 409);
        }
        if ($role === 'student' && $studentId !== '' && User::studentIdExists($this->pdo, $studentId)) {
            return $this->json(['success' => false, 'errors' => ['studentId' => 'This Student ID is already registered.']], 409);
        }

        $hashed = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $this->pdo->prepare("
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

        return $this->json([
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
    }

    public function updateUser(int $id, array $input, int $currentAdminId): array {
        $name      = trim((string) ($input['name'] ?? ''));
        $email     = trim((string) ($input['email'] ?? ''));
        $role      = (string) ($input['role'] ?? '');
        $faculty   = trim((string) ($input['faculty'] ?? ''));
        $studentId = normalizeStudentId((string) ($input['studentId'] ?? ''));
        $password  = (string) ($input['password'] ?? '');

        if (!$id) {
            return $this->error('User ID is required.', 400);
        }

        $existing = User::findById($this->pdo, $id);
        if (!$existing) {
            return $this->error('User not found.', 404);
        }

        $isActive = array_key_exists('isActive', $input)
            ? filter_var($input['isActive'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)
            : (bool) $existing['is_active'];

        $errors = [];
        if ($isActive === null) {
            $errors['isActive'] = 'Invalid account status.';
        } elseif ($id === $currentAdminId && $isActive === false) {
            $errors['isActive'] = 'You cannot deactivate your own account.';
        }
        if ($name === '') $errors['name'] = 'Full name is required.';
        if ($emailErr = validateMiuEmail($email)) $errors['email'] = $emailErr;

        if ($role === '') $errors['role'] = 'Role is required.';
        elseif (!in_array($role, getValidRoles(), true)) $errors['role'] = 'Invalid role.';

        $name = trim((string) preg_replace('/\s+/', ' ', $name));
        if ($studentId !== '' && ($sidErr = validateStudentId($studentId, null, null))) {
            $errors['studentId'] = $sidErr;
        }
        if (empty($errors['name']) && User::normalizeFullName($name) !== User::normalizeFullName((string) $existing['name']) && User::nameExists($this->pdo, $name, $id)) {
            $errors['name'] = 'An account with this full name already exists.';
        }
        if (empty($errors['email']) && strtolower($email) !== strtolower($existing['email']) && User::emailExists($this->pdo, $email, $id)) {
            $errors['email'] = 'An account with this email already exists.';
        }
        if ($studentId !== '' && empty($errors['studentId']) && User::studentIdExists($this->pdo, $studentId, $id)) {
            $errors['studentId'] = 'This Student ID is already registered.';
        }
        if ($password !== '' && ($pwErr = validatePasswordStrength($password))) {
            $errors['password'] = $pwErr;
        }

        if (!empty($errors)) {
            return $this->json(['success' => false, 'errors' => $errors], 422);
        }

        $sql = "UPDATE users SET name = ?, email = ?, role = ?, student_id = ?, faculty = ?, is_active = ?, updated_at = NOW()";
        $params = [$name, strtolower($email), $role, $studentId ?: null, $faculty ?: null, $isActive ? 'true' : 'false'];

        if ($password !== '') {
            $sql     .= ", password = ?";
            $params[] = password_hash($password, PASSWORD_BCRYPT);
        }

        $sql     .= " WHERE id = ?";
        $params[] = $id;

        $this->pdo->prepare($sql)->execute($params);
        return $this->json(['success' => true, 'message' => 'User updated successfully.']);
    }

    public function deleteUser(int $id, int $currentAdminId): array {
        if (!$id) {
            return $this->error('User ID is required.', 400);
        }
        if ($id === $currentAdminId) {
            return $this->error('You cannot delete your own account.', 400);
        }

        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE id = ?");
        $stmt->execute([$id]);
        if (!$stmt->fetch()) {
            return $this->error('User not found.', 404);
        }

        $this->pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
        return $this->json(['success' => true, 'message' => 'User deleted successfully.']);
    }
}
