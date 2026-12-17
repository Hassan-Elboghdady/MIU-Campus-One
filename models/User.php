<?php
/**
 * User Model — Database queries and record mapping for the users table.
 */
require_once __DIR__ . '/BaseModel.php';

class User extends BaseModel {
    private string $name = '';
    private string $email = '';
    private string $role = 'student';
    private ?string $studentId = null;
    private ?string $faculty = null;
    private ?string $avatarUrl = null;
    private bool $isActive = true;

    public function hydrate(array $data): static {
        parent::hydrate($data);
        if (isset($data['name']))          $this->name      = (string) $data['name'];
        if (isset($data['email']))         $this->email     = (string) $data['email'];
        if (isset($data['role']))          $this->role      = (string) $data['role'];
        if (array_key_exists('student_id', $data)) $this->studentId = $data['student_id'] !== null ? (string) $data['student_id'] : null;
        if (array_key_exists('faculty', $data))    $this->faculty   = $data['faculty'] !== null ? (string) $data['faculty'] : null;
        if (array_key_exists('avatar_url', $data)) $this->avatarUrl = $data['avatar_url'] !== null ? (string) $data['avatar_url'] : null;
        if (array_key_exists('is_active', $data))  $this->isActive  = (bool) $data['is_active'];
        return $this;
    }

    public function getName(): string { return $this->name; }
    public function setName(string $name): static { $this->name = trim($name); return $this; }
    public function getEmail(): string { return $this->email; }
    public function getRole(): string { return $this->role; }
    public function setRole(string $role): static { $this->role = strtolower(trim($role)); return $this; }
    public function getStudentId(): ?string { return $this->studentId; }
    public function getFaculty(): ?string { return $this->faculty; }
    public function getAvatarUrl(): ?string { return $this->avatarUrl; }
    public function isActive(): bool { return $this->isActive; }

    public function toArray(): array {
        return [
            'id'         => $this->id,
            'name'       => $this->name,
            'email'      => $this->email,
            'role'       => $this->role,
            'student_id' => $this->studentId,
            'faculty'    => $this->faculty,
            'avatar_url' => $this->avatarUrl,
            'is_active'  => $this->isActive,
        ];
    }

    public function loadById(int $id): ?static {
        $row = self::findById($this->db(), $id);
        return $row ? $this->hydrate($row) : null;
    }

    public function toSession(): array {
        return self::toSessionArray($this->toArray());
    }
    public static function findById(PDO $pdo, int $id): ?array {
        $stmt = $pdo->prepare("
            SELECT id, name, email, password, role, student_id, faculty,
                   avatar_url, notif_maintenance, notif_lost_found,
                   notif_announcements, is_active, created_at
            FROM users
            WHERE id = ?
        ");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByEmail(PDO $pdo, string $email): ?array {
        $stmt = $pdo->prepare("
            SELECT id, name, email, password, role, student_id, faculty,
                   avatar_url, notif_maintenance, notif_lost_found,
                   notif_announcements, is_active, created_at
            FROM users
            WHERE LOWER(email) = LOWER(?)
        ");
        $stmt->execute([$email]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function normalizeFullName(string $name): string {
        return strtolower((string) preg_replace('/\s+/', ' ', trim($name)));
    }

    public static function nameExists(PDO $pdo, string $name, ?int $excludeId = null): bool {
        $normalized = self::normalizeFullName($name);
        if ($normalized === '') {
            return false;
        }
        if ($excludeId !== null) {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE LOWER(REGEXP_REPLACE(TRIM(name), '\\s+', ' ', 'g')) = ? AND id != ?");
            $stmt->execute([$normalized, $excludeId]);
        } else {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE LOWER(REGEXP_REPLACE(TRIM(name), '\\s+', ' ', 'g')) = ?");
            $stmt->execute([$normalized]);
        }
        return (bool) $stmt->fetch();
    }

    public static function emailExists(PDO $pdo, string $email, ?int $excludeId = null): bool {
        if ($excludeId !== null) {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE LOWER(email) = LOWER(?) AND id != ?");
            $stmt->execute([$email, $excludeId]);
        } else {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE LOWER(email) = LOWER(?)");
            $stmt->execute([$email]);
        }
        return (bool) $stmt->fetch();
    }

    public static function studentIdExists(PDO $pdo, string $studentId, ?int $excludeId = null): bool {
        $cleanId = trim($studentId);
        if ($cleanId === '') {
            return false;
        }
        if ($excludeId !== null) {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE TRIM(student_id) = ? AND id != ?");
            $stmt->execute([$cleanId, $excludeId]);
        } else {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE TRIM(student_id) = ?");
            $stmt->execute([$cleanId]);
        }
        return (bool) $stmt->fetch();
    }

    public static function toSessionArray(array $row): array {
        return [
            'id'         => $row['id'],
            'name'       => $row['name'],
            'email'      => $row['email'],
            'role'       => $row['role'],
            'studentId'  => $row['student_id'],
            'faculty'    => $row['faculty'],
            'avatarUrl'  => $row['avatar_url'] ?? null,
            'notifPrefs' => [
                'maintenance'   => array_key_exists('notif_maintenance', $row) ? (bool) $row['notif_maintenance'] : true,
                'lostFound'     => array_key_exists('notif_lost_found', $row) ? (bool) $row['notif_lost_found'] : true,
                'announcements' => array_key_exists('notif_announcements', $row) ? (bool) $row['notif_announcements'] : false,
            ],
        ];
    }
}
