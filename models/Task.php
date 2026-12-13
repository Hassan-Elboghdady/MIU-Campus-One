<?php
/**
 * Task Model — Maintenance tasks, atomic state transitions, activity logs,
 * change requests, notifications, technician team workload, and KPI stats.
 */

require_once __DIR__ . '/Report.php';

class TaskConflictException extends RuntimeException {}
class TaskValidationException extends InvalidArgumentException {}
class TaskForbiddenException extends RuntimeException {}
class TaskNotFoundException extends RuntimeException {}

require_once __DIR__ . '/BaseModel.php';

class Task extends BaseModel {
    private ?int $reportId = null;
    private ?int $assignedTo = null;
    private string $status = 'assigned';
    private string $priority = 'medium';
    private ?string $dueDate = null;

    public function hydrate(array $data): static {
        parent::hydrate($data);
        if (isset($data['report_id']))   $this->reportId   = (int) $data['report_id'];
        if (array_key_exists('assigned_to', $data)) $this->assignedTo = $data['assigned_to'] !== null ? (int) $data['assigned_to'] : null;
        if (isset($data['status']))      $this->status     = (string) $data['status'];
        if (isset($data['priority']))    $this->priority   = (string) $data['priority'];
        if (array_key_exists('due_date', $data)) $this->dueDate = $data['due_date'] !== null ? (string) $data['due_date'] : null;
        return $this;
    }

    public function getReportId(): ?int { return $this->reportId; }
    public function getAssignedTo(): ?int { return $this->assignedTo; }
    public function getStatus(): string { return $this->status; }
    public function getPriority(): string { return $this->priority; }
    public function getDueDate(): ?string { return $this->dueDate; }

    public function getFormattedId(): string {
        return self::formatDisplayId($this->id ?? 0);
    }

    public function toMappedReportStatus(): string {
        return self::mapToReportStatus($this->status, $this->assignedTo);
    }

    public function toArray(): array {
        return [
            'id'          => $this->id,
            'display_id'  => $this->id !== null ? $this->getFormattedId() : null,
            'report_id'   => $this->reportId,
            'assigned_to' => $this->assignedTo,
            'status'      => $this->status,
            'priority'    => $this->priority,
            'due_date'    => $this->dueDate,
        ];
    }

    public function listAll(array $filters = [], array $viewer = []): array {
        return self::listTasks($this->db(), $filters, $viewer);
    }
    public const VALID_STATUSES = [
        'pending', 'in_progress', 'on_hold', 'resolved', 'cancelled',
    ];

    public const VALID_PRIORITIES = [
        'low', 'medium', 'high', 'urgent', 'emergency',
    ];

    public const VALID_AVAILABILITIES = [
        'available', 'on_duty', 'busy', 'off_shift',
    ];

    public const VALID_CHANGE_TYPES = [
        'parts', 'reassign', 'extension', 'resources', 'clarification', 'other',
    ];

    public const VALID_CHANGE_STATUSES = [
        'pending', 'approved', 'rejected', 'noted',
    ];

    private const TECH_ROLES = ['staff', 'technician'];

    public static function formatDisplayId(int $id): string {
        return sprintf('MNT-%03d', $id);
    }

    public static function mapToReportStatus(string $taskStatus, ?int $assignedTo): string {
        return match ($taskStatus) {
            'pending'     => $assignedTo ? 'assigned' : 'submitted',
            'in_progress' => 'in_progress',
            'on_hold'     => 'on_hold',
            'resolved'    => 'resolved',
            'cancelled'   => 'closed',
            default       => 'submitted',
        };
    }

    /**
     * Resolve a task identifier ('1', 'MNT-001', or 'RPT-2026-0001') to a numeric tasks.id.
     */
    public static function resolveTaskId(PDO $pdo, string $idParam): ?int {
        $trimmed = trim($idParam);
        if ($trimmed === '') {
            return null;
        }
        if (ctype_digit($trimmed)) {
            $id = (int) $trimmed;
            $stmt = $pdo->prepare("SELECT id FROM tasks WHERE id = ? LIMIT 1");
            $stmt->execute([$id]);
            $found = $stmt->fetchColumn();
            return $found !== false ? (int) $found : null;
        }
        if (preg_match('/^MNT-(\d+)$/i', $trimmed, $m)) {
            $id = (int) $m[1];
            $stmt = $pdo->prepare("SELECT id FROM tasks WHERE id = ? LIMIT 1");
            $stmt->execute([$id]);
            $found = $stmt->fetchColumn();
            return $found !== false ? (int) $found : null;
        }
        $stmt = $pdo->prepare("
            SELECT t.id
            FROM tasks t
            JOIN reports r ON r.id = t.report_id
            WHERE UPPER(r.ticket_id) = UPPER(?)
            ORDER BY t.id DESC
            LIMIT 1
        ");
        $stmt->execute([$trimmed]);
        $found = $stmt->fetchColumn();
        return $found !== false ? (int) $found : null;
    }

    /**
     * List tasks with optional filters: scope, status, priority, tech, search, student_reports_only.
     */
    public static function listTasks(PDO $pdo, array $filters = [], ?array $viewer = null): array {
        $sql = "
            SELECT t.*,
                   r.ticket_id,
                   r.student_id,
                   r.title,
                   r.description,
                   r.category,
                   r.building,
                   r.floor_number,
                   r.room_number,
                   r.created_at AS reported_at,
                   s.name  AS student_name,
                   s.role  AS student_role,
                   s.email AS student_email,
                   tech.name         AS tech_name,
                   tech.role         AS tech_role,
                   tech.specialty    AS tech_specialty,
                   tech.availability AS tech_availability,
                   tech.phone        AS tech_phone,
                   tech.email        AS tech_email,
                   mgr.name          AS assigned_by_name,
                   EXISTS (
                       SELECT 1 FROM change_requests cr
                       WHERE cr.task_id = t.id AND cr.status = 'pending'
                   ) AS has_pending_request
            FROM tasks t
            JOIN reports r ON r.id = t.report_id
            JOIN users s ON s.id = r.student_id
            LEFT JOIN users tech ON tech.id = t.assigned_to
            LEFT JOIN users mgr  ON mgr.id  = t.assigned_by
            WHERE 1=1
        ";
        $params = [];

        $scope = $filters['scope'] ?? '';
        if ($scope === 'mine' && $viewer) {
            $sql .= " AND t.assigned_to = ?";
            $params[] = (int) $viewer['id'];
        } elseif ($scope === 'unassigned') {
            $sql .= " AND t.assigned_to IS NULL AND t.status IN ('pending', 'in_progress', 'on_hold')";
        }

        if (!empty($filters['student_reports_only'])) {
            $sql .= " AND s.role = 'student'";
        }

        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $sql .= " AND t.status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['priority']) && $filters['priority'] !== 'all') {
            $sql .= " AND t.priority = ?";
            $params[] = $filters['priority'];
        }

        if (!empty($filters['tech'])) {
            $techParam = trim((string) $filters['tech']);
            if ($techParam === 'unassigned') {
                $sql .= " AND t.assigned_to IS NULL";
            } elseif (ctype_digit($techParam)) {
                $sql .= " AND t.assigned_to = ?";
                $params[] = (int) $techParam;
            }
        }

        if (!empty($filters['search'])) {
            $like = '%' . strtolower(trim((string) $filters['search'])) . '%';
            $sql .= " AND (
                LOWER(r.title) LIKE ?
                OR LOWER(r.ticket_id) LIKE ?
                OR LOWER(r.building) LIKE ?
                OR LOWER(COALESCE(r.room_number, '')) LIKE ?
                OR LOWER(s.name) LIKE ?
                OR LOWER(CONCAT('MNT-', LPAD(t.id::text, 3, '0'))) LIKE ?
            )";
            array_push($params, $like, $like, $like, $like, $like, $like);
        }

        $sql .= "
            ORDER BY
                CASE t.priority
                    WHEN 'emergency' THEN 0
                    WHEN 'urgent'    THEN 1
                    WHEN 'high'      THEN 2
                    WHEN 'medium'    THEN 3
                    ELSE 4
                END ASC,
                t.created_at DESC,
                t.id DESC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        if (empty($rows)) {
            return [];
        }

        $reportIds = array_values(array_unique(array_map(static fn($r) => (int) $r['report_id'], $rows)));
        $photosMap = self::fetchReportPhotosMap($pdo, $reportIds);

        return array_map(function ($row) use ($photosMap) {
            $repId = (int) $row['report_id'];
            return self::formatTask($row, $photosMap[$repId] ?? []);
        }, $rows);
    }

    /**
     * Fetch a single task with photos, activity log, comments, and related change requests.
     */
    public static function findOne(PDO $pdo, string $idParam): ?array {
        $taskId = self::resolveTaskId($pdo, $idParam);
        if ($taskId === null) {
            return null;
        }

        $stmt = $pdo->prepare("
            SELECT t.*,
                   r.ticket_id,
                   r.student_id,
                   r.title,
                   r.description,
                   r.category,
                   r.building,
                   r.floor_number,
                   r.room_number,
                   r.created_at AS reported_at,
                   s.name  AS student_name,
                   s.role  AS student_role,
                   s.email AS student_email,
                   tech.name         AS tech_name,
                   tech.role         AS tech_role,
                   tech.specialty    AS tech_specialty,
                   tech.availability AS tech_availability,
                   tech.phone        AS tech_phone,
                   tech.email        AS tech_email,
                   mgr.name          AS assigned_by_name,
                   EXISTS (
                       SELECT 1 FROM change_requests cr
                       WHERE cr.task_id = t.id AND cr.status = 'pending'
                   ) AS has_pending_request
            FROM tasks t
            JOIN reports r ON r.id = t.report_id
            JOIN users s ON s.id = r.student_id
            LEFT JOIN users tech ON tech.id = t.assigned_to
            LEFT JOIN users mgr  ON mgr.id  = t.assigned_by
            WHERE t.id = ?
            LIMIT 1
        ");
        $stmt->execute([$taskId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $repId    = (int) $row['report_id'];
        $photos   = self::fetchReportPhotosMap($pdo, [$repId])[$repId] ?? [];
        $log      = self::getActivityLog($pdo, $taskId);
        $comments = Report::getComments($pdo, $repId);
        $requests = self::listChangeRequests($pdo, ['task_id' => $taskId]);

        $formatted = self::formatTask($row, $photos, $log);
        $formatted['comments']       = $comments;
        $formatted['changeRequests'] = $requests;
        return $formatted;
    }

    /**
     * Create a maintenance task (and backing report record) atomically. Used by Manager/Admin.
     */
    public static function createTask(PDO $pdo, array $actor, array $data): array {
        $title       = trim((string) ($data['title'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));
        $building    = trim((string) ($data['building'] ?? ''));
        $room        = trim((string) ($data['room'] ?? ''));
        $floor       = trim((string) ($data['floor'] ?? ''));
        $notes       = trim((string) ($data['notes'] ?? ''));

        if ($title === '' || mb_strlen($title) > 200) {
            throw new TaskValidationException('Task title is required and must be 200 characters or fewer.');
        }
        if ($description === '' || mb_strlen($description) > 2000) {
            throw new TaskValidationException('Description is required and must be 2000 characters or fewer.');
        }
        if ($building === '' || mb_strlen($building) > 100) {
            throw new TaskValidationException('Building is required.');
        }
        if ($room === '' || mb_strlen($room) > 100) {
            throw new TaskValidationException('Room or area is required.');
        }

        $category = Report::resolveCategory((string) ($data['category'] ?? 'auto'), $title, $description);
        if ($category === null) {
            throw new TaskValidationException('Invalid category.');
        }
        $priority = Report::resolvePriority((string) ($data['priority'] ?? 'auto'), $title, $description);
        if ($priority === null) {
            throw new TaskValidationException('Invalid priority.');
        }

        $assignedTo = null;
        if (!empty($data['assigned_to'])) {
            if (!ctype_digit((string) $data['assigned_to'])) {
                throw new TaskValidationException('Invalid technician ID.');
            }
            $assignedTo = (int) $data['assigned_to'];
        }

        $estimatedHours = null;
        if (isset($data['estimated_hours']) && $data['estimated_hours'] !== '' && $data['estimated_hours'] !== null) {
            if (!is_numeric($data['estimated_hours']) || (float) $data['estimated_hours'] < 0) {
                throw new TaskValidationException('Estimated hours must be a positive number.');
            }
            $estimatedHours = round((float) $data['estimated_hours'], 1);
        }

        $pdo->beginTransaction();
        try {
            $tech = null;
            if ($assignedTo !== null) {
                $tech = self::findActiveTechnician($pdo, $assignedTo);
                if (!$tech) {
                    throw new TaskValidationException('Selected technician was not found or is inactive.');
                }
            }

            $ticketId     = Report::nextTicketId($pdo);
            $reportStatus = $assignedTo ? 'assigned' : 'submitted';

            $repStmt = $pdo->prepare("
                INSERT INTO reports (
                    ticket_id, student_id, title, description,
                    category, priority, status, building, floor_number, room_number
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                RETURNING id
            ");
            $repStmt->execute([
                $ticketId,
                (int) $actor['id'],
                $title,
                $description,
                $category,
                $priority,
                $reportStatus,
                $building,
                $floor !== '' ? $floor : null,
                $room,
            ]);
            $reportId = (int) $repStmt->fetchColumn();

            $taskStmt = $pdo->prepare("
                INSERT INTO tasks (report_id, assigned_to, assigned_by, status, priority, notes, estimated_hours)
                VALUES (?, ?, ?, 'pending', ?, ?, ?)
                RETURNING id
            ");
            $taskStmt->execute([
                $reportId,
                $assignedTo,
                $assignedTo ? (int) $actor['id'] : null,
                $priority,
                $notes !== '' ? $notes : null,
                $estimatedHours,
            ]);
            $taskId = (int) $taskStmt->fetchColumn();

            self::insertLog(
                $pdo,
                $taskId,
                (int) $actor['id'],
                'task_created',
                null,
                'pending',
                'Task created by ' . $actor['name'] . ' (' . $building . ' · ' . $room . ').'
            );

            if ($tech) {
                self::insertLog(
                    $pdo,
                    $taskId,
                    (int) $actor['id'],
                    'assigned',
                    null,
                    $tech['name'],
                    'Assigned to ' . $tech['name'] . '.'
                );
                if ((int) $tech['id'] !== (int) $actor['id']) {
                    self::createNotification(
                        $pdo,
                        (int) $tech['id'],
                        'New Task Assigned: ' . self::formatDisplayId($taskId),
                        $title . ' (' . $building . ' · ' . $room . ')',
                        'task_assigned',
                        'task-details.php?id=' . self::formatDisplayId($taskId)
                    );
                }
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return self::findOne($pdo, (string) $taskId);
    }

    /**
     * Atomically assign, reassign, unassign, or claim a task using SELECT ... FOR UPDATE.
     */
    public static function assignTask(PDO $pdo, string $idParam, ?int $techId, array $actor, bool $isClaim = false): array {
        $taskId = self::resolveTaskId($pdo, $idParam);
        if ($taskId === null) {
            throw new TaskNotFoundException('Task not found.');
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("
                SELECT t.*, r.ticket_id, r.title, r.student_id, r.building, r.room_number,
                       prev_tech.name AS prev_tech_name
                FROM tasks t
                JOIN reports r ON r.id = t.report_id
                LEFT JOIN users prev_tech ON prev_tech.id = t.assigned_to
                WHERE t.id = ?
                FOR UPDATE OF t
            ");
            $stmt->execute([$taskId]);
            $task = $stmt->fetch();

            if (!$task) {
                throw new TaskNotFoundException('Task not found.');
            }

            if ($isClaim) {
                if (!empty($task['assigned_to'])) {
                    throw new TaskConflictException('This task has already been claimed or assigned to someone else.');
                }
                if (in_array($task['status'], ['resolved', 'cancelled'], true)) {
                    throw new TaskConflictException('Cannot claim a finished or cancelled task.');
                }
                $techId = (int) $actor['id'];
            }

            $tech = null;
            if ($techId !== null) {
                $tech = self::findActiveTechnician($pdo, $techId);
                if (!$tech) {
                    throw new TaskValidationException('Selected technician was not found or is inactive.');
                }
            }

            $oldStatus = $task['status'];
            $newStatus = ($isClaim && $oldStatus === 'pending') ? 'in_progress' : $oldStatus;
            $mappedReportStatus = self::mapToReportStatus($newStatus, $techId);

            $pdo->prepare("
                UPDATE tasks
                SET assigned_to = ?, assigned_by = ?, status = ?, updated_at = NOW()
                WHERE id = ?
            ")->execute([
                $techId,
                $techId ? (int) $actor['id'] : null,
                $newStatus,
                $taskId,
            ]);

            $pdo->prepare("
                UPDATE reports
                SET status = ?, updated_at = NOW()
                WHERE id = ?
            ")->execute([$mappedReportStatus, (int) $task['report_id']]);

            if ($isClaim) {
                self::insertLog(
                    $pdo,
                    $taskId,
                    (int) $actor['id'],
                    'claimed',
                    $oldStatus,
                    $newStatus,
                    'Claimed and started by ' . ($tech['name'] ?? $actor['name']) . '.'
                );
            } else {
                $action = $tech ? ($task['assigned_to'] ? 'reassigned' : 'assigned') : 'unassigned';
                $note   = $tech
                    ? 'Assigned to ' . $tech['name'] . '.'
                    : 'Technician unassigned.';
                self::insertLog(
                    $pdo,
                    $taskId,
                    (int) $actor['id'],
                    $action,
                    $task['prev_tech_name'] ?? null,
                    $tech ? $tech['name'] : null,
                    $note
                );
            }

            // Notifications
            $displayId = self::formatDisplayId($taskId);
            if ($tech && (int) $tech['id'] !== (int) $actor['id']) {
                self::createNotification(
                    $pdo,
                    (int) $tech['id'],
                    'Task Assigned: ' . $displayId,
                    $task['title'] . ' (' . $task['building'] . ' · ' . $task['room_number'] . ')',
                    'task_assigned',
                    'task-details.php?id=' . $displayId
                );
            }
            if ((int) $task['student_id'] !== (int) $actor['id']) {
                $stuMsg = $tech
                    ? 'Your report ' . $task['ticket_id'] . ' has been assigned to ' . $tech['name'] . '.'
                    : 'Assignment updated for your report ' . $task['ticket_id'] . '.';
                self::createNotification(
                    $pdo,
                    (int) $task['student_id'],
                    'Report Update: ' . $task['ticket_id'],
                    $stuMsg,
                    'report_update',
                    'my-reports.php?id=' . $task['ticket_id']
                );
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return self::findOne($pdo, (string) $taskId);
    }

    /**
     * Atomically update task status (+ optional note & estimated_hours), sync report status,
     * write task_activity_log, and send notifications.
     */
    public static function updateStatus(
        PDO $pdo,
        string $idParam,
        string $newStatus,
        string $note,
        array $actor,
        ?float $estimatedHours = null
    ): array {
        if (!in_array($newStatus, self::VALID_STATUSES, true)) {
            throw new TaskValidationException('Invalid task status.');
        }

        $taskId = self::resolveTaskId($pdo, $idParam);
        if ($taskId === null) {
            throw new TaskNotFoundException('Task not found.');
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("
                SELECT t.*, r.ticket_id, r.title, r.student_id
                FROM tasks t
                JOIN reports r ON r.id = t.report_id
                WHERE t.id = ?
                FOR UPDATE OF t
            ");
            $stmt->execute([$taskId]);
            $task = $stmt->fetch();

            if (!$task) {
                throw new TaskNotFoundException('Task not found.');
            }

            $isTech = in_array($actor['role'], self::TECH_ROLES, true);
            if ($isTech && (int) ($task['assigned_to'] ?? 0) !== (int) $actor['id']) {
                throw new TaskForbiddenException('You can only update the status of tasks assigned to you.');
            }

            $oldStatus          = $task['status'];
            $assignedTo         = $task['assigned_to'] ? (int) $task['assigned_to'] : null;
            $mappedReportStatus = self::mapToReportStatus($newStatus, $assignedTo);
            $completedExpr      = ($newStatus === 'resolved') ? 'COALESCE(completed_at, NOW())' : 'NULL';
            $resolvedExpr       = ($mappedReportStatus === 'resolved') ? 'COALESCE(resolved_at, NOW())' : 'NULL';

            $pdo->prepare("
                UPDATE tasks
                SET status = ?,
                    notes = COALESCE(NULLIF(?, ''), notes),
                    estimated_hours = COALESCE(?, estimated_hours),
                    completed_at = {$completedExpr},
                    updated_at = NOW()
                WHERE id = ?
            ")->execute([$newStatus, $note, $estimatedHours, $taskId]);

            $pdo->prepare("
                UPDATE reports
                SET status = ?,
                    resolved_at = {$resolvedExpr},
                    updated_at = NOW()
                WHERE id = ?
            ")->execute([$mappedReportStatus, (int) $task['report_id']]);

            $logComment = $note !== ''
                ? $note
                : 'Status updated to ' . str_replace('_', ' ', $newStatus) . '.';

            self::insertLog(
                $pdo,
                $taskId,
                (int) $actor['id'],
                'status_change',
                $oldStatus,
                $newStatus,
                $logComment
            );

            $displayId = self::formatDisplayId($taskId);
            $statusLabel = ucwords(str_replace('_', ' ', $newStatus));

            // Notify student who submitted the report
            if ((int) $task['student_id'] !== (int) $actor['id']) {
                self::createNotification(
                    $pdo,
                    (int) $task['student_id'],
                    'Report ' . $task['ticket_id'] . ' is now ' . $statusLabel,
                    $note !== '' ? $note : ($task['title'] . ' status changed to ' . $statusLabel . '.'),
                    'report_update',
                    'my-reports.php?id=' . $task['ticket_id']
                );
            }

            // Notify assigned tech if manager/admin changed it
            if (!$isTech && $assignedTo && $assignedTo !== (int) $actor['id']) {
                self::createNotification(
                    $pdo,
                    $assignedTo,
                    'Task ' . $displayId . ' Updated: ' . $statusLabel,
                    $note !== '' ? $note : ($task['title'] . ' was updated by ' . $actor['name'] . '.'),
                    'task_update',
                    'task-details.php?id=' . $displayId
                );
            }

            // Notify managers when a technician resolves a task
            if ($isTech && $newStatus === 'resolved' && $oldStatus !== 'resolved') {
                $mgrIds = $pdo->query("SELECT id FROM users WHERE role = 'manager' AND is_active = TRUE AND notif_maintenance = TRUE")
                              ->fetchAll(PDO::FETCH_COLUMN);
                foreach ($mgrIds as $mgrId) {
                    self::createNotification(
                        $pdo,
                        (int) $mgrId,
                        'Task Resolved: ' . $displayId,
                        $actor['name'] . ' marked "' . $task['title'] . '" as resolved.',
                        'task_resolved',
                        'task-details.php?id=' . $displayId
                    );
                }
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return self::findOne($pdo, (string) $taskId);
    }

    /**
     * Delete/archive a resolved task from the maintenance queue while keeping the student report resolved.
     */
    public static function deleteResolved(PDO $pdo, string $idParam, array $actor): void {
        $taskId = self::resolveTaskId($pdo, $idParam);
        if ($taskId === null) {
            throw new TaskNotFoundException('Task not found.');
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("
                SELECT t.*
                FROM tasks t
                WHERE t.id = ?
                FOR UPDATE
            ");
            $stmt->execute([$taskId]);
            $task = $stmt->fetch();

            if (!$task) {
                throw new TaskNotFoundException('Task not found.');
            }

            $isAdmin  = $actor['role'] === 'admin';
            $isTech   = in_array($actor['role'], self::TECH_ROLES, true);

            if ($isTech && (int) ($task['assigned_to'] ?? 0) !== (int) $actor['id']) {
                throw new TaskForbiddenException('You can only remove resolved tasks assigned to you.');
            }

            if (!$isAdmin && $task['status'] !== 'resolved') {
                throw new TaskValidationException('Only resolved tasks can be deleted from the task queue.');
            }

            if ($task['status'] === 'resolved') {
                $pdo->prepare("
                    UPDATE reports
                    SET status = 'resolved',
                        resolved_at = COALESCE(resolved_at, NOW()),
                        updated_at = NOW()
                    WHERE id = ?
                ")->execute([(int) $task['report_id']]);
            }

            $pdo->prepare("DELETE FROM tasks WHERE id = ?")->execute([$taskId]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * List change requests (all for managers/admins, or own requests for staff/technicians).
     */
    public static function listChangeRequests(PDO $pdo, array $filters = []): array {
        $sql = "
            SELECT cr.*,
                   u.name      AS staff_name,
                   u.role      AS staff_role,
                   u.specialty AS staff_specialty,
                   rev.name    AS reviewer_name,
                   r.ticket_id AS report_ticket_id,
                   r.title     AS task_title
            FROM change_requests cr
            JOIN users u ON u.id = cr.requested_by
            LEFT JOIN users rev ON rev.id = cr.reviewed_by
            LEFT JOIN tasks t   ON t.id   = cr.task_id
            LEFT JOIN reports r ON r.id   = t.report_id
            WHERE 1=1
        ";
        $params = [];

        if (!empty($filters['requested_by'])) {
            $sql .= " AND cr.requested_by = ?";
            $params[] = (int) $filters['requested_by'];
        }
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $sql .= " AND cr.status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['task_id'])) {
            $sql .= " AND cr.task_id = ?";
            $params[] = (int) $filters['task_id'];
        }

        $sql .= " ORDER BY cr.created_at DESC, cr.id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return array_map([self::class, 'formatChangeRequest'], $stmt->fetchAll());
    }

    /**
     * Create a technician change request and notify active managers.
     */
    public static function createChangeRequest(PDO $pdo, array $actor, array $data): array {
        $type    = strtolower(trim((string) ($data['type'] ?? 'other')));
        $message = trim((string) ($data['message'] ?? $data['description'] ?? ''));
        $rawTask = trim((string) ($data['task_id'] ?? $data['taskId'] ?? ''));

        if (!in_array($type, self::VALID_CHANGE_TYPES, true)) {
            throw new TaskValidationException('Invalid change request type.');
        }
        if ($message === '' || mb_strlen($message) > 2000) {
            throw new TaskValidationException('Message is required and must be 2000 characters or fewer.');
        }

        $taskId = null;
        if ($rawTask !== '') {
            $taskId = self::resolveTaskId($pdo, $rawTask);
            if ($taskId === null) {
                throw new TaskValidationException('Referenced task was not found.');
            }
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("
                INSERT INTO change_requests (task_id, requested_by, type, description, status)
                VALUES (?, ?, ?, ?, 'pending')
                RETURNING id
            ");
            $stmt->execute([$taskId, (int) $actor['id'], $type, $message]);
            $reqId = (int) $stmt->fetchColumn();

            if ($taskId !== null) {
                self::insertLog(
                    $pdo,
                    $taskId,
                    (int) $actor['id'],
                    'change_request',
                    null,
                    $type,
                    'Change request (' . $type . '): ' . $message
                );
            }

            $mgrIds = $pdo->query("SELECT id FROM users WHERE role = 'manager' AND is_active = TRUE AND notif_maintenance = TRUE")
                          ->fetchAll(PDO::FETCH_COLUMN);
            foreach ($mgrIds as $mgrId) {
                self::createNotification(
                    $pdo,
                    (int) $mgrId,
                    'New Staff Request (' . ucfirst($type) . ')',
                    $actor['name'] . ': ' . mb_substr($message, 0, 140),
                    'change_request',
                    'manager-dashboard.php#requests-heading'
                );
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        $rows = self::listChangeRequests($pdo);
        foreach ($rows as $r) {
            if ((int) $r['dbId'] === $reqId) {
                return $r;
            }
        }
        throw new RuntimeException('Created change request could not be loaded.');
    }

    /**
     * Manager approves, rejects, or marks a change request as noted, notifying the staff member.
     */
    public static function respondChangeRequest(
        PDO $pdo,
        int $requestId,
        array $reviewer,
        string $status,
        string $managerNote
    ): array {
        if (!in_array($status, ['approved', 'rejected', 'noted'], true)) {
            throw new TaskValidationException('Invalid decision status.');
        }
        if ($managerNote === '' || mb_strlen($managerNote) > 2000) {
            throw new TaskValidationException('Reply message is required and must be 2000 characters or fewer.');
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT * FROM change_requests WHERE id = ? FOR UPDATE");
            $stmt->execute([$requestId]);
            $req = $stmt->fetch();
            if (!$req) {
                throw new TaskNotFoundException('Change request not found.');
            }

            $pdo->prepare("
                UPDATE change_requests
                SET status = ?, manager_note = ?, reviewed_by = ?, reviewed_at = NOW()
                WHERE id = ?
            ")->execute([$status, $managerNote, (int) $reviewer['id'], $requestId]);

            if (!empty($req['task_id'])) {
                self::insertLog(
                    $pdo,
                    (int) $req['task_id'],
                    (int) $reviewer['id'],
                    'change_request_' . $status,
                    $req['status'],
                    $status,
                    'Manager reply: ' . $managerNote
                );
            }

            $statusWord = match ($status) {
                'approved' => 'Approved',
                'rejected' => 'Rejected',
                default    => 'Noted',
            };
            self::createNotification(
                $pdo,
                (int) $req['requested_by'],
                'Manager ' . $statusWord . ' Your Request',
                $managerNote,
                'change_request_reply',
                'staff-dashboard.php'
            );

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        $rows = self::listChangeRequests($pdo);
        foreach ($rows as $r) {
            if ((int) $r['dbId'] === $requestId) {
                return $r;
            }
        }
        throw new RuntimeException('Updated change request could not be loaded.');
    }

    /**
     * List notifications for a user (newest first) + unread count.
     */
    public static function listNotifications(PDO $pdo, int $userId, int $limit = 30): array {
        $stmt = $pdo->prepare("
            SELECT id, user_id, title, message, type, is_read, link, created_at
            FROM notifications
            WHERE user_id = ?
            ORDER BY created_at DESC, id DESC
            LIMIT ?
        ");
        $stmt->execute([$userId, $limit]);
        $rows = $stmt->fetchAll();

        $unreadStmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = FALSE");
        $unreadStmt->execute([$userId]);
        $unreadCount = (int) $unreadStmt->fetchColumn();

        $items = array_map(static function ($row) {
            return [
                'id'        => (int) $row['id'],
                'title'     => $row['title'],
                'message'   => $row['message'],
                'type'      => $row['type'],
                'isRead'    => (bool) $row['is_read'],
                'link'      => $row['link'],
                'createdAt' => self::toIso($row['created_at']),
            ];
        }, $rows);

        return ['notifications' => $items, 'unreadCount' => $unreadCount];
    }

    /**
     * Mark a single notification (or all notifications) as read using PostgreSQL boolean string binding.
     */
    public static function markNotificationRead(PDO $pdo, int $userId, ?int $notifId = null): int {
        if ($notifId !== null) {
            $stmt = $pdo->prepare("
                UPDATE notifications
                SET is_read = ?
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute(['true', $notifId, $userId]);
            return $stmt->rowCount();
        }

        $stmt = $pdo->prepare("
            UPDATE notifications
            SET is_read = ?
            WHERE user_id = ? AND is_read = ?
        ");
        $stmt->execute(['true', $userId, 'false']);
        return $stmt->rowCount();
    }

    /**
     * List active maintenance staff/technicians with live workload counters.
     */
    public static function listTeam(PDO $pdo, array $filters = []): array {
        $sql = "
            SELECT u.id, u.name, u.email, u.role, u.specialty, u.availability, u.phone, u.avatar_url, u.created_at,
                   COUNT(t.id) FILTER (WHERE t.status = 'pending')     AS pending_count,
                   COUNT(t.id) FILTER (WHERE t.status = 'in_progress') AS in_progress_count,
                   COUNT(t.id) FILTER (WHERE t.status = 'on_hold')     AS on_hold_count,
                   COUNT(t.id) FILTER (WHERE t.status = 'resolved')    AS resolved_count,
                   COUNT(t.id) FILTER (WHERE t.status IN ('pending','in_progress','on_hold')) AS active_count,
                   COUNT(t.id)                                         AS total_count,
                   (SELECT COUNT(*) FROM change_requests cr WHERE cr.requested_by = u.id AND cr.status = 'pending') AS pending_requests
            FROM users u
            LEFT JOIN tasks t ON t.assigned_to = u.id
            WHERE u.role IN ('staff', 'technician') AND u.is_active = TRUE
        ";
        $params = [];

        if (!empty($filters['availability'])) {
            $sql .= " AND u.availability = ?";
            $params[] = $filters['availability'];
        }
        if (!empty($filters['specialty'])) {
            $sql .= " AND LOWER(COALESCE(u.specialty, 'General Maint.')) = LOWER(?)";
            $params[] = $filters['specialty'];
        }
        if (!empty($filters['search'])) {
            $like = '%' . strtolower(trim((string) $filters['search'])) . '%';
            $sql .= " AND (LOWER(u.name) LIKE ? OR LOWER(u.email) LIKE ? OR LOWER(COALESCE(u.specialty, '')) LIKE ?)";
            array_push($params, $like, $like, $like);
        }

        $sql .= " GROUP BY u.id ORDER BY u.id ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return array_map(static function ($row) {
            $specialty = $row['specialty'] ?: ($row['role'] === 'technician' ? 'Maintenance Staff' : 'General Maint.');
            return [
                'id'              => (int) $row['id'],
                'name'            => $row['name'],
                'email'           => $row['email'],
                'systemRole'      => $row['role'],
                'role'            => $specialty,
                'specialty'       => $specialty,
                'availability'    => $row['availability'] ?: 'available',
                'phone'           => $row['phone'] ?: '—',
                'avatarUrl'       => $row['avatar_url'] ?? null,
                'pendingTasks'    => (int) $row['pending_count'],
                'inProgressTasks' => (int) $row['in_progress_count'],
                'onHoldTasks'     => (int) $row['on_hold_count'],
                'resolvedTasks'   => (int) $row['resolved_count'],
                'activeTasks'     => (int) $row['active_count'],
                'totalTasks'      => (int) $row['total_count'],
                'pendingRequests' => (int) $row['pending_requests'],
                'joined'          => self::toIso($row['created_at']),
            ];
        }, $stmt->fetchAll());
    }

    /**
     * Update a technician's availability (and optionally specialty/phone for managers/admins).
     */
    public static function updateTeamMember(PDO $pdo, int $techId, array $actor, array $data): array {
        $tech = self::findActiveTechnician($pdo, $techId);
        if (!$tech) {
            throw new TaskNotFoundException('Technician not found.');
        }

        $isManagerOrAdmin = in_array($actor['role'], ['manager', 'admin'], true);
        if (!$isManagerOrAdmin && (int) $actor['id'] !== $techId) {
            throw new TaskForbiddenException('You can only update your own availability.');
        }

        $sets   = [];
        $params = [];

        if (isset($data['availability'])) {
            $avail = trim((string) $data['availability']);
            if (!in_array($avail, self::VALID_AVAILABILITIES, true)) {
                throw new TaskValidationException('Invalid availability status.');
            }
            $sets[]   = 'availability = ?';
            $params[] = $avail;
        }

        if ($isManagerOrAdmin && array_key_exists('specialty', $data)) {
            $spec = trim((string) $data['specialty']);
            if (mb_strlen($spec) > 100) {
                throw new TaskValidationException('Specialty must be 100 characters or fewer.');
            }
            $sets[]   = 'specialty = ?';
            $params[] = $spec !== '' ? $spec : null;
        }

        if ($isManagerOrAdmin && array_key_exists('phone', $data)) {
            $phone = trim((string) $data['phone']);
            if (mb_strlen($phone) > 30) {
                throw new TaskValidationException('Phone must be 30 characters or fewer.');
            }
            $sets[]   = 'phone = ?';
            $params[] = $phone !== '' ? $phone : null;
        }

        if (empty($sets)) {
            throw new TaskValidationException('No valid fields provided to update.');
        }

        $sets[]   = 'updated_at = NOW()';
        $params[] = $techId;

        $sql = "UPDATE users SET " . implode(', ', $sets) . " WHERE id = ?";
        $pdo->prepare($sql)->execute($params);

        $members = self::listTeam($pdo);
        foreach ($members as $m) {
            if ((int) $m['id'] === $techId) {
                return $m;
            }
        }
        throw new TaskNotFoundException('Technician not found.');
    }

    /**
     * Compute live KPI counters for manager, staff/technician, and admin dashboards.
     */
    public static function getDashboardStats(PDO $pdo, array $viewer): array {
        $row = $pdo->query("
            SELECT COUNT(*) AS total,
                   COUNT(*) FILTER (WHERE status = 'pending')     AS pending,
                   COUNT(*) FILTER (WHERE status = 'in_progress') AS in_progress,
                   COUNT(*) FILTER (WHERE status = 'on_hold')     AS on_hold,
                   COUNT(*) FILTER (WHERE status = 'resolved')    AS resolved,
                   COUNT(*) FILTER (WHERE status = 'cancelled')   AS cancelled,
                   COUNT(*) FILTER (WHERE priority = 'emergency') AS emergency,
                   COUNT(*) FILTER (WHERE assigned_to IS NULL AND status IN ('pending','in_progress','on_hold')) AS unassigned
            FROM tasks
        ")->fetch();

        $openReqs = (int) $pdo->query("SELECT COUNT(*) FROM change_requests WHERE status = 'pending'")->fetchColumn();

        $stats = [
            'total'              => (int) $row['total'],
            'pending'            => (int) $row['pending'],
            'inProgress'         => (int) $row['in_progress'],
            'onHold'             => (int) $row['on_hold'],
            'resolved'           => (int) $row['resolved'],
            'cancelled'          => (int) $row['cancelled'],
            'emergency'          => (int) $row['emergency'],
            'unassigned'         => (int) $row['unassigned'],
            'openChangeRequests' => $openReqs,
        ];

        if (in_array($viewer['role'], self::TECH_ROLES, true)) {
            $mineStmt = $pdo->prepare("
                SELECT COUNT(*) AS total,
                       COUNT(*) FILTER (WHERE status = 'pending')     AS pending,
                       COUNT(*) FILTER (WHERE status = 'in_progress') AS in_progress,
                       COUNT(*) FILTER (WHERE status = 'on_hold')     AS on_hold,
                       COUNT(*) FILTER (WHERE status = 'resolved')    AS resolved
                FROM tasks
                WHERE assigned_to = ?
            ");
            $mineStmt->execute([(int) $viewer['id']]);
            $mine = $mineStmt->fetch();
            $stats['mine'] = [
                'total'      => (int) $mine['total'],
                'pending'    => (int) $mine['pending'],
                'inProgress' => (int) $mine['in_progress'],
                'onHold'     => (int) $mine['on_hold'],
                'resolved'   => (int) $mine['resolved'],
            ];
        }

        if ($viewer['role'] === 'admin') {
            $stats['totalUsers'] = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        }

        return $stats;
    }

    /**
     * Fetch recent activity log entries across all tasks (for Admin Panel oversight).
     */
    public static function listRecentActivity(PDO $pdo, int $limit = 60): array {
        $stmt = $pdo->prepare("
            SELECT l.id, l.task_id, l.action, l.old_value, l.new_value, l.comment, l.created_at,
                   u.name AS actor_name, u.role AS actor_role,
                   r.title AS task_title
            FROM task_activity_log l
            JOIN users u   ON u.id = l.user_id
            JOIN tasks t   ON t.id = l.task_id
            JOIN reports r ON r.id = t.report_id
            ORDER BY l.created_at DESC, l.id DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return array_map(static function ($row) {
            return [
                'id'        => (int) $row['id'],
                'taskId'    => self::formatDisplayId((int) $row['task_id']),
                'taskDbId'  => (int) $row['task_id'],
                'taskTitle' => $row['task_title'],
                'action'    => self::formatActionLabel($row['action'], $row['old_value'], $row['new_value']),
                'note'      => $row['comment'] ?? '',
                'actor'     => $row['actor_name'],
                'actorRole' => $row['actor_role'],
                'ts'        => self::toIso($row['created_at']),
            ];
        }, $stmt->fetchAll());
    }

    private static function findActiveTechnician(PDO $pdo, int $id): ?array {
        $stmt = $pdo->prepare("
            SELECT id, name, email, role, specialty, availability, phone
            FROM users
            WHERE id = ? AND role IN ('staff', 'technician') AND is_active = TRUE
            LIMIT 1
        ");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private static function insertLog(
        PDO $pdo,
        int $taskId,
        int $userId,
        string $action,
        ?string $oldValue,
        ?string $newValue,
        ?string $comment
    ): void {
        $pdo->prepare("
            INSERT INTO task_activity_log (task_id, user_id, action, old_value, new_value, comment)
            VALUES (?, ?, ?, ?, ?, ?)
        ")->execute([$taskId, $userId, $action, $oldValue, $newValue, $comment]);
    }

    private static function createNotification(
        PDO $pdo,
        int $userId,
        string $title,
        string $message,
        string $type,
        ?string $link = null
    ): void {
        $prefStmt = $pdo->prepare("SELECT notif_maintenance FROM users WHERE id = ? AND is_active = TRUE");
        $prefStmt->execute([$userId]);
        $enabled = $prefStmt->fetchColumn();
        if ($enabled === false || !$enabled) {
            return;
        }

        $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, type, is_read, link)
            VALUES (?, ?, ?, ?, ?, ?)
        ")->execute([$userId, $title, $message, $type, 'false', $link]);
    }

    private static function getActivityLog(PDO $pdo, int $taskId): array {
        $stmt = $pdo->prepare("
            SELECT l.id, l.action, l.old_value, l.new_value, l.comment, l.created_at,
                   u.name AS actor_name, u.role AS actor_role
            FROM task_activity_log l
            JOIN users u ON u.id = l.user_id
            WHERE l.task_id = ?
            ORDER BY l.created_at ASC, l.id ASC
        ");
        $stmt->execute([$taskId]);

        return array_map(static function ($row) {
            return [
                'id'        => (int) $row['id'],
                'action'    => self::formatActionLabel($row['action'], $row['old_value'], $row['new_value']),
                'rawAction' => $row['action'],
                'oldValue'  => $row['old_value'],
                'newValue'  => $row['new_value'],
                'note'      => $row['comment'] ?? '',
                'actor'     => $row['actor_name'] . ($row['actor_role'] ? ' (' . ucwords(str_replace('-', ' ', $row['actor_role'])) . ')' : ''),
                'ts'        => self::toIso($row['created_at']),
            ];
        }, $stmt->fetchAll());
    }

    private static function formatActionLabel(string $action, ?string $oldVal, ?string $newVal): string {
        if ($action === 'status_change' && $newVal) {
            return 'Status → ' . ucwords(str_replace('_', ' ', $newVal));
        }
        if ($action === 'claimed') {
            return 'Claimed by Technician';
        }
        if ($action === 'assigned' && $newVal) {
            return 'Assigned to ' . $newVal;
        }
        if ($action === 'reassigned' && $newVal) {
            return 'Reassigned to ' . $newVal;
        }
        if ($action === 'unassigned') {
            return 'Technician unassigned';
        }
        if ($action === 'task_created') {
            return 'Task created';
        }
        return ucwords(str_replace('_', ' ', $action));
    }

    private static function fetchReportPhotosMap(PDO $pdo, array $reportIds): array {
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

    private static function formatTask(array $row, array $photos = [], ?array $log = null): array {
        $taskId     = (int) $row['id'];
        $assignedTo = !empty($row['assigned_to']) ? (int) $row['assigned_to'] : null;
        $techObj    = null;
        if ($assignedTo && !empty($row['tech_name'])) {
            $spec = $row['tech_specialty'] ?: ($row['tech_role'] === 'technician' ? 'Maintenance Staff' : 'General Maint.');
            $techObj = [
                'id'           => $assignedTo,
                'name'         => $row['tech_name'],
                'role'         => $spec,
                'systemRole'   => $row['tech_role'],
                'availability' => $row['tech_availability'] ?: 'available',
                'phone'        => $row['tech_phone'] ?: '—',
                'email'        => $row['tech_email'] ?? '',
            ];
        }

        $res = [
            'id'                => self::formatDisplayId($taskId),
            'dbId'              => $taskId,
            'reportId'          => $row['ticket_id'],
            'reportDbId'        => (int) $row['report_id'],
            'title'             => $row['title'],
            'description'       => $row['description'],
            'category'          => Report::categoryLabel($row['category']),
            'categoryKey'       => $row['category'],
            'building'          => $row['building'],
            'floor'             => $row['floor_number'],
            'room'              => $row['room_number'] ?? '',
            'priority'          => $row['priority'],
            'status'            => $row['status'],
            'notes'             => $row['notes'],
            'estimatedHours'    => $row['estimated_hours'] !== null ? (float) $row['estimated_hours'] : null,
            'reportedBy'        => $row['student_name'] ?? 'Student',
            'reportedById'      => (int) $row['student_id'],
            'reportedByRole'    => $row['student_role'] ?? 'student',
            'isStudentReport'   => ($row['student_role'] ?? '') === 'student',
            'reportedAt'        => self::toIso($row['reported_at'] ?? $row['created_at']),
            'assignedTo'        => $assignedTo,
            'assignedTech'      => $techObj,
            'assignedBy'        => !empty($row['assigned_by']) ? (int) $row['assigned_by'] : null,
            'assignedByName'    => $row['assigned_by_name'] ?? null,
            'photoUrl'          => $photos[0] ?? '',
            'images'            => $photos,
            'hasPendingRequest' => (bool) ($row['has_pending_request'] ?? false),
            'createdAt'         => self::toIso($row['created_at']),
            'updatedAt'         => self::toIso($row['updated_at']),
            'completedAt'       => !empty($row['completed_at']) ? self::toIso($row['completed_at']) : null,
        ];

        if ($log !== null) {
            $res['log'] = $log;
        }

        return $res;
    }

    private static function formatChangeRequest(array $row): array {
        $taskId = !empty($row['task_id']) ? (int) $row['task_id'] : null;
        return [
            'id'             => (int) $row['id'],
            'dbId'           => (int) $row['id'],
            'taskId'         => $taskId ? self::formatDisplayId($taskId) : '',
            'taskDbId'       => $taskId,
            'reportId'       => $row['report_ticket_id'] ?? null,
            'taskTitle'      => $row['task_title'] ?? null,
            'staffId'        => (int) $row['requested_by'],
            'staffName'      => $row['staff_name'] ?? 'Staff',
            'staffRole'      => $row['staff_specialty'] ?: ($row['staff_role'] ?? 'staff'),
            'type'           => $row['type'],
            'message'        => $row['description'],
            'status'         => $row['status'],
            'managerNote'    => $row['manager_note'] ?? '',
            'reviewedBy'     => !empty($row['reviewed_by']) ? (int) $row['reviewed_by'] : null,
            'reviewedByName' => $row['reviewer_name'] ?? null,
            'reviewedAt'     => !empty($row['reviewed_at']) ? self::toIso($row['reviewed_at']) : null,
            'createdAt'      => self::toIso($row['created_at']),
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
