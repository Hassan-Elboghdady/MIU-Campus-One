<?php
/**
 * Report Model — Database queries, validation helpers, and record mapping
 * for reports, report_photos, and report_comments.
 */
require_once __DIR__ . '/BaseModel.php';

class Report extends BaseModel {
    private string $ticketId = '';
    private ?int $studentId = null;
    private string $category = 'other';
    private string $priority = 'medium';
    private string $status = 'pending';
    private string $title = '';
    private string $description = '';
    private string $location = '';

    public function hydrate(array $data): static {
        parent::hydrate($data);
        if (isset($data['ticket_id']))   $this->ticketId    = (string) $data['ticket_id'];
        if (isset($data['student_id']))  $this->studentId   = (int) $data['student_id'];
        if (isset($data['title']))       $this->title       = (string) $data['title'];
        if (isset($data['description'])) $this->description = (string) $data['description'];
        if (isset($data['location']))    $this->location    = (string) $data['location'];
        if (isset($data['category']))    $this->category    = self::resolveCategory((string) $data['category'], $this->title, $this->description) ?? 'other';
        if (isset($data['priority']))    $this->priority    = self::resolvePriority((string) $data['priority'], $this->title, $this->description) ?? 'medium';
        if (isset($data['status']))      $this->status      = (string) $data['status'];
        return $this;
    }

    public function getTicketId(): string { return $this->ticketId; }
    public function getStudentId(): ?int { return $this->studentId; }
    public function getCategory(): string { return $this->category; }
    public function getPriority(): string { return $this->priority; }
    public function setPriority(string $priority): static { $this->priority = self::resolvePriority($priority, $this->title, $this->description) ?? 'medium'; return $this; }
    public function getStatus(): string { return $this->status; }
    public function getTitle(): string { return $this->title; }
    public function getDescription(): string { return $this->description; }
    public function getLocation(): string { return $this->location; }

    public function getCategoryLabel(): string {
        return self::categoryLabel($this->category);
    }

    public function toArray(): array {
        return [
            'id'          => $this->id,
            'ticket_id'   => $this->ticketId,
            'student_id'  => $this->studentId,
            'category'    => $this->category,
            'priority'    => $this->priority,
            'status'      => $this->status,
            'title'       => $this->title,
            'description' => $this->description,
            'location'    => $this->location,
        ];
    }

    public function saveNew(int $studentId, array $data): array {
        $created = self::create($this->db(), $studentId, $data);
        $this->hydrate($created);
        return $created;
    }
    public const VALID_CATEGORIES = [
        'electrical', 'plumbing', 'hvac', 'structural',
        'cleaning', 'furniture', 'network', 'carpentry',
        'elevator', 'painting', 'general', 'other',
    ];

    public const VALID_PRIORITIES = [
        'low', 'medium', 'high', 'urgent', 'emergency',
    ];

    public const VALID_STATUSES = [
        'submitted', 'assigned', 'in_progress', 'on_hold',
        'resolved', 'closed', 'rejected',
    ];

    private const CATEGORY_ALIASES = [
        'general maint.'       => 'general',
        'general maint'        => 'general',
        'general maintenance'  => 'general',
        'general_maint'        => 'general',
        'general'              => 'general',
        'plumbing'             => 'plumbing',
        'electrical'           => 'electrical',
        'hvac'                 => 'hvac',
        'carpentry'            => 'carpentry',
        'elevator'             => 'elevator',
        'painting'             => 'painting',
        'structural'           => 'structural',
        'cleaning'             => 'cleaning',
        'furniture'            => 'furniture',
        'network'              => 'network',
        'other'                => 'other',
    ];

    private const CATEGORY_LABELS = [
        'general'    => 'General Maint.',
        'plumbing'   => 'Plumbing',
        'electrical' => 'Electrical',
        'hvac'       => 'HVAC',
        'carpentry'  => 'Carpentry',
        'elevator'   => 'Elevator',
        'painting'   => 'Painting',
        'structural' => 'Structural',
        'cleaning'   => 'Cleaning',
        'furniture'  => 'Furniture',
        'network'    => 'Network',
        'other'      => 'Other',
    ];

    public static function categoryLabel(string $category): string {
        $key = strtolower(trim($category));
        return self::CATEGORY_LABELS[$key] ?? ucfirst($key);
    }

    /**
     * Normalize a user-supplied category or auto-detect it from title + description.
     */
    public static function resolveCategory(string $rawCategory, string $title, string $description): ?string {
        $trimmed = strtolower(trim($rawCategory));
        if ($trimmed === '' || $trimmed === 'auto') {
            return self::detectCategory($title, $description);
        }
        return self::CATEGORY_ALIASES[$trimmed] ?? null;
    }

    /**
     * Normalize a user-supplied priority or auto-detect it from title + description.
     */
    public static function resolvePriority(string $rawPriority, string $title, string $description): ?string {
        $trimmed = strtolower(trim($rawPriority));
        if ($trimmed === '' || $trimmed === 'auto') {
            return self::detectPriority($title, $description);
        }
        return in_array($trimmed, self::VALID_PRIORITIES, true) ? $trimmed : null;
    }

    public static function detectCategory(string $title, string $description): string {
        $text = strtolower($title . ' ' . $description);
        $rules = [
            ['/\b(leak|water|pipe|tap|faucet|sink|drain|toilet|restroom|bathroom|dispenser|flush|plumb)\b/', 'plumbing'],
            ['/\b(light|bulb|electric|power|socket|wire|fuse|breaker|switch|flicker|outlet|cable)\b/', 'electrical'],
            ['/\b(ac|air condition|hvac|heat|cooling|thermostat|fan|vent|filter|cold)\b/', 'hvac'],
            ['/\b(door|lock|handle|window|table|chair|bench|desk|wood|hinge|cabinet|carpenter)\b/', 'carpentry'],
            ['/\b(elevator|lift)\b/', 'elevator'],
            ['/\b(paint|wall|crack|ceiling|plaster|peeling)\b/', 'painting'],
            ['/\b(wifi|wi-fi|internet|network|ethernet|router)\b/', 'network'],
            ['/\b(clean|trash|garbage|spill|dirty|janitor)\b/', 'cleaning'],
        ];
        foreach ($rules as [$pattern, $cat]) {
            if (preg_match($pattern, $text)) {
                return $cat;
            }
        }
        return 'general';
    }

    public static function detectPriority(string $title, string $description): string {
        $text = strtolower($title . ' ' . $description);
        if (preg_match('/\b(emergency|urgent|danger|hazard|flood|fire|spark|smoke|burst|shock)\b/', $text)) {
            return 'emergency';
        }
        if (preg_match('/\b(broken|stopped|blocked|fail|critical|exam|major|completely|safety)\b/', $text)) {
            return 'high';
        }
        return 'medium';
    }

    /**
     * Generate the next unique sequential ticket ID for the current year (e.g. RPT-2026-0001).
     * Uses MAX sequence number instead of COUNT(*) so deleted reports never cause ID collisions.
     */
    public static function nextTicketId(PDO $pdo): string {
        $year   = date('Y');
        $prefix = "RPT-{$year}-";
        $stmt   = $pdo->prepare("
            SELECT COALESCE(MAX(CAST(SUBSTRING(ticket_id FROM 'RPT-[0-9]{4}-([0-9]+)') AS INTEGER)), 0)
            FROM reports
            WHERE ticket_id LIKE ?
        ");
        $stmt->execute([$prefix . '%']);
        $next = (int) $stmt->fetchColumn() + 1;
        return sprintf('%s%04d', $prefix, $next);
    }

    /**
     * Create a report and its photo records atomically inside a transaction.
     *
     * @param string[] $photoUrls
     */
    public static function create(PDO $pdo, int $studentId, array $data, array $photoUrls = []): array {
        $pdo->beginTransaction();
        try {
            $ticketId = self::nextTicketId($pdo);

            $stmt = $pdo->prepare("
                INSERT INTO reports (
                    ticket_id, student_id, title, description,
                    category, priority, status, building, floor_number, room_number
                )
                VALUES (?, ?, ?, ?, ?, ?, 'submitted', ?, ?, ?)
                RETURNING *
            ");
            $stmt->execute([
                $ticketId,
                $studentId,
                $data['title'],
                $data['description'],
                $data['category'],
                $data['priority'],
                $data['building'],
                $data['floor'] !== '' ? $data['floor'] : null,
                $data['room'],
            ]);
            $row = $stmt->fetch();

            if (!empty($photoUrls)) {
                $photoStmt = $pdo->prepare("INSERT INTO report_photos (report_id, url) VALUES (?, ?)");
                foreach ($photoUrls as $url) {
                    $photoStmt->execute([(int) $row['id'], $url]);
                }
            }

            // Create corresponding unassigned maintenance task for Sprint 3 operations
            $taskStmt = $pdo->prepare("
                INSERT INTO tasks (report_id, status, priority)
                VALUES (?, 'pending', ?)
                RETURNING id
            ");
            $taskStmt->execute([(int) $row['id'], $data['priority']]);
            $taskId = (int) $taskStmt->fetchColumn();

            $locationNote = 'Reported via campus portal: ' . $data['building'] . ($data['room'] !== '' ? ' - ' . $data['room'] : '');
            $pdo->prepare("
                INSERT INTO task_activity_log (task_id, user_id, action, old_value, new_value, comment)
                VALUES (?, ?, 'task_created', NULL, 'pending', ?)
            ")->execute([$taskId, $studentId, $locationNote]);

            // Notify active managers with maintenance notifications enabled
            $mgrStmt = $pdo->query("SELECT id FROM users WHERE role = 'manager' AND is_active = TRUE AND notif_maintenance = TRUE");
            $notifStmt = $pdo->prepare("
                INSERT INTO notifications (user_id, title, message, type, link)
                VALUES (?, ?, ?, 'new_report', ?)
            ");
            $notifTitle = 'New Maintenance Report: ' . $ticketId;
            $notifMsg   = $data['title'] . ' (' . $data['building'] . ' · ' . $data['room'] . ')';
            $notifLink  = 'task-details.php?id=' . $taskId;
            foreach ($mgrStmt->fetchAll(PDO::FETCH_COLUMN) as $mgrId) {
                $notifStmt->execute([(int) $mgrId, $notifTitle, $notifMsg, $notifLink]);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return self::findOne($pdo, (string) $row['id']);
    }

    /**
     * List reports with optional filters. Students should pass studentId = own ID.
     */
    public static function listReports(PDO $pdo, array $filters = []): array {
        $sql = "
            SELECT r.*,
                   s.name  AS student_name,
                   s.email AS student_email,
                   t.id    AS task_id,
                   t.assigned_to AS assigned_to_id,
                   tech.name AS assigned_to_name,
                   tech.role AS assigned_to_role
            FROM reports r
            JOIN users s ON s.id = r.student_id
            LEFT JOIN LATERAL (
                SELECT id, assigned_to
                FROM tasks
                WHERE report_id = r.id
                ORDER BY id DESC
                LIMIT 1
            ) t ON TRUE
            LEFT JOIN users tech ON tech.id = t.assigned_to
            WHERE 1=1
        ";
        $params = [];

        if (!empty($filters['student_id'])) {
            $sql .= " AND r.student_id = ?";
            $params[] = (int) $filters['student_id'];
        }
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $sql .= " AND r.status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['building'])) {
            $sql .= " AND LOWER(r.building) = LOWER(?)";
            $params[] = $filters['building'];
        }
        if (!empty($filters['category'])) {
            $sql .= " AND r.category = ?";
            $params[] = $filters['category'];
        }
        if (!empty($filters['priority'])) {
            $sql .= " AND r.priority = ?";
            $params[] = $filters['priority'];
        }
        if (!empty($filters['search'])) {
            $sql .= " AND (LOWER(r.title) LIKE ? OR LOWER(r.ticket_id) LIKE ? OR LOWER(r.building) LIKE ? OR LOWER(COALESCE(r.room_number, '')) LIKE ?)";
            $like = '%' . strtolower($filters['search']) . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql .= " ORDER BY r.created_at DESC, r.id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        if (empty($rows)) {
            return [];
        }

        $reportIds = array_map(static fn($r) => (int) $r['id'], $rows);
        $photosMap = self::fetchPhotosMap($pdo, $reportIds);

        return array_map(function ($row) use ($photosMap) {
            $id = (int) $row['id'];
            return self::formatReport($row, $photosMap[$id] ?? []);
        }, $rows);
    }

    /**
     * Find a single report by numeric id or ticket_id (e.g. RPT-2026-0001),
     * including photos, timeline, and comments.
     */
    public static function findOne(PDO $pdo, string $idOrTicket): ?array {
        $trimmed = trim($idOrTicket);
        if ($trimmed === '') {
            return null;
        }

        $isNumeric = ctype_digit($trimmed);
        $where     = $isNumeric ? 'r.id = ?' : 'UPPER(r.ticket_id) = UPPER(?)';
        $param     = $isNumeric ? (int) $trimmed : $trimmed;

        $stmt = $pdo->prepare("
            SELECT r.*,
                   s.name  AS student_name,
                   s.email AS student_email,
                   t.id    AS task_id,
                   t.assigned_to AS assigned_to_id,
                   tech.name AS assigned_to_name,
                   tech.role AS assigned_to_role
            FROM reports r
            JOIN users s ON s.id = r.student_id
            LEFT JOIN LATERAL (
                SELECT id, assigned_to
                FROM tasks
                WHERE report_id = r.id
                ORDER BY id DESC
                LIMIT 1
            ) t ON TRUE
            LEFT JOIN users tech ON tech.id = t.assigned_to
            WHERE {$where}
            LIMIT 1
        ");
        $stmt->execute([$param]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        $reportId = (int) $row['id'];
        $photos   = self::fetchPhotosMap($pdo, [$reportId])[$reportId] ?? [];
        $timeline = self::fetchTimeline($pdo, $row);
        $comments = self::getComments($pdo, $reportId);

        $formatted             = self::formatReport($row, $photos, $timeline);
        $formatted['comments'] = $comments;
        return $formatted;
    }

    /**
     * Fetch raw report row (for ownership/authorization checks).
     */
    public static function findRaw(PDO $pdo, string $idOrTicket): ?array {
        $trimmed = trim($idOrTicket);
        if ($trimmed === '') {
            return null;
        }
        $isNumeric = ctype_digit($trimmed);
        $where     = $isNumeric ? 'id = ?' : 'UPPER(ticket_id) = UPPER(?)';
        $param     = $isNumeric ? (int) $trimmed : $trimmed;

        $stmt = $pdo->prepare("SELECT * FROM reports WHERE {$where} LIMIT 1");
        $stmt->execute([$param]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Delete a report (and dependent tasks/photos/comments), returning deleted photo URLs.
     *
     * @return string[] photo URLs that were attached to the deleted report
     */
    public static function deleteById(PDO $pdo, int $reportId): array {
        $photos = self::fetchPhotosMap($pdo, [$reportId])[$reportId] ?? [];

        $pdo->beginTransaction();
        try {
            // Remove any dependent change_requests and tasks referencing this report
            $taskStmt = $pdo->prepare("SELECT id FROM tasks WHERE report_id = ?");
            $taskStmt->execute([$reportId]);
            $taskIds = $taskStmt->fetchAll(PDO::FETCH_COLUMN);

            if (!empty($taskIds)) {
                $placeholders = implode(',', array_fill(0, count($taskIds), '?'));
                $pdo->prepare("DELETE FROM change_requests WHERE task_id IN ($placeholders)")->execute($taskIds);
                $pdo->prepare("DELETE FROM tasks WHERE id IN ($placeholders)")->execute($taskIds);
            }

            $pdo->prepare("DELETE FROM reports WHERE id = ?")->execute([$reportId]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return $photos;
    }

    /**
     * Get all comments on a report ordered oldest-first.
     */
    public static function getComments(PDO $pdo, int $reportId): array {
        $stmt = $pdo->prepare("
            SELECT c.id, c.report_id, c.user_id, c.message, c.created_at,
                   u.name AS author_name, u.role AS author_role, u.avatar_url AS author_avatar
            FROM report_comments c
            JOIN users u ON u.id = c.user_id
            WHERE c.report_id = ?
            ORDER BY c.created_at ASC, c.id ASC
        ");
        $stmt->execute([$reportId]);
        $rows = $stmt->fetchAll();

        return array_map([self::class, 'formatComment'], $rows);
    }

    /**
     * Add a comment to a report and return the formatted comment record.
     */
    public static function addComment(PDO $pdo, int $reportId, int $userId, string $message): array {
        $stmt = $pdo->prepare("
            INSERT INTO report_comments (report_id, user_id, message)
            VALUES (?, ?, ?)
            RETURNING id, report_id, user_id, message, created_at
        ");
        $stmt->execute([$reportId, $userId, $message]);
        $comment = $stmt->fetch();

        $userStmt = $pdo->prepare("SELECT name, role, avatar_url FROM users WHERE id = ?");
        $userStmt->execute([$userId]);
        $author = $userStmt->fetch() ?: ['name' => 'User', 'role' => 'student', 'avatar_url' => null];

        $comment['author_name']   = $author['name'];
        $comment['author_role']   = $author['role'];
        $comment['author_avatar'] = $author['avatar_url'];

        return self::formatComment($comment);
    }

    /**
     * Batch-fetch photo URLs grouped by report_id.
     *
     * @param int[] $reportIds
     * @return array<int, string[]>
     */
    private static function fetchPhotosMap(PDO $pdo, array $reportIds): array {
        if (empty($reportIds)) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($reportIds), '?'));
        $stmt = $pdo->prepare("
            SELECT report_id, url
            FROM report_photos
            WHERE report_id IN ($placeholders)
            ORDER BY id ASC
        ");
        $stmt->execute($reportIds);

        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int) $row['report_id']][] = $row['url'];
        }
        return $map;
    }

    /**
     * Build a timeline for a report from its creation timestamp and any task activity log rows.
     */
    private static function fetchTimeline(PDO $pdo, array $row): array {
        $timeline = [
            [
                'status'    => 'submitted',
                'timestamp' => self::toIso($row['created_at']),
                'note'      => 'Report submitted. Awaiting maintenance staff review.',
            ],
        ];

        if (!empty($row['task_id'])) {
            $stmt = $pdo->prepare("
                SELECT l.action, l.old_value, l.new_value, l.comment, l.created_at, u.name AS actor_name
                FROM task_activity_log l
                JOIN users u ON u.id = l.user_id
                WHERE l.task_id = ?
                ORDER BY l.created_at ASC, l.id ASC
            ");
            $stmt->execute([(int) $row['task_id']]);
            foreach ($stmt->fetchAll() as $log) {
                if ($log['action'] === 'task_created') {
                    continue;
                }
                $status = $log['new_value'] ?: $row['status'];
                $parts  = [];
                if (!empty($log['actor_name'])) {
                    $parts[] = $log['actor_name'];
                }
                if (!empty($log['comment'])) {
                    $parts[] = $log['comment'];
                } elseif (!empty($log['action'])) {
                    $parts[] = str_replace('_', ' ', $log['action']);
                }
                $timeline[] = [
                    'status'    => $status,
                    'timestamp' => self::toIso($log['created_at']),
                    'note'      => implode(' — ', $parts),
                ];
            }
        } elseif ($row['status'] !== 'submitted') {
            $timeline[] = [
                'status'    => $row['status'],
                'timestamp' => self::toIso($row['updated_at'] ?? $row['created_at']),
                'note'      => 'Status updated to ' . str_replace('_', ' ', $row['status']) . '.',
            ];
        }

        return $timeline;
    }

    private static function formatReport(array $row, array $photos = [], ?array $timeline = null): array {
        $assignedTo = null;
        if (!empty($row['assigned_to_id']) && !empty($row['assigned_to_name'])) {
            $assignedTo = [
                'id'   => (int) $row['assigned_to_id'],
                'name' => $row['assigned_to_name'],
                'role' => $row['assigned_to_role'] ?? 'technician',
            ];
        }

        if ($timeline === null) {
            $timeline = [
                [
                    'status'    => 'submitted',
                    'timestamp' => self::toIso($row['created_at']),
                    'note'      => 'Report submitted. Awaiting maintenance staff review.',
                ],
            ];
        }

        return [
            'id'            => $row['ticket_id'],
            'dbId'          => (int) $row['id'],
            'ticketId'      => $row['ticket_id'],
            'taskId'        => !empty($row['task_id']) ? (int) $row['task_id'] : null,
            'studentId'     => (int) $row['student_id'],
            'studentName'   => $row['student_name'] ?? '',
            'studentEmail'  => $row['student_email'] ?? '',
            'title'         => $row['title'],
            'description'   => $row['description'],
            'category'      => $row['category'],
            'categoryLabel' => self::categoryLabel($row['category']),
            'priority'      => $row['priority'],
            'status'        => $row['status'],
            'finished'      => in_array($row['status'], ['resolved', 'closed'], true),
            'building'      => $row['building'],
            'floor'         => $row['floor_number'],
            'room'          => $row['room_number'] ?? '',
            'images'        => $photos,
            'assignedTo'    => $assignedTo,
            'createdAt'     => self::toIso($row['created_at']),
            'updatedAt'     => self::toIso($row['updated_at']),
            'resolvedAt'    => !empty($row['resolved_at']) ? self::toIso($row['resolved_at']) : null,
            'timeline'      => $timeline,
        ];
    }

    private static function formatComment(array $row): array {
        return [
            'id'           => (int) $row['id'],
            'reportId'     => (int) $row['report_id'],
            'userId'       => (int) $row['user_id'],
            'authorName'   => $row['author_name'],
            'authorRole'   => $row['author_role'],
            'authorAvatar' => $row['author_avatar'] ?? null,
            'message'      => $row['message'],
            'createdAt'    => self::toIso($row['created_at']),
        ];
    }

    private static function toIso(?string $ts): ?string {
        if ($ts === null || $ts === '') {
            return null;
        }
        try {
            $dt = new DateTimeImmutable($ts, new DateTimeZone('UTC'));
            return $dt->format(DateTimeInterface::ATOM);
        } catch (Throwable $e) {
            return $ts;
        }
    }
}
