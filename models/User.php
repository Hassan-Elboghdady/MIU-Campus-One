<?php
/**
 * User Model — Database queries and record mapping for the users table.
 */
class User {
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
        if ($excludeId !== null) {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE student_id = ? AND id != ?");
            $stmt->execute([$studentId, $excludeId]);
        } else {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE student_id = ?");
            $stmt->execute([$studentId]);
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
