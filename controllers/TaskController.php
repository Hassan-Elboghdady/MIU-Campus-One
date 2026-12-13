<?php
/**
 * TaskController — MVC Controller for Maintenance Tasks, Change Requests,
 * Notifications, Maintenance Team & Dashboard Stats
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/Task.php';

class TaskController extends BaseController {
    public function handleGet(array $query, array $user): array {
        if (!empty($query['activity'])) {
            if (!in_array($user['role'] ?? '', ['manager', 'admin'], true)) {
                return $this->error('Access denied.', 403);
            }
            $limit = isset($query['limit']) && ctype_digit((string) $query['limit'])
                ? min(100, max(1, (int) $query['limit']))
                : 60;
            $activity = Task::listRecentActivity($this->pdo, $limit);
            return $this->json(['success' => true, 'activity' => $activity, 'total' => count($activity)]);
        }

        $idParam = trim((string) ($query['id'] ?? ''));
        if ($idParam !== '') {
            return $this->getTask($idParam);
        }

        $filters = [
            'scope'                => trim((string) ($query['scope'] ?? '')),
            'status'               => trim((string) ($query['status'] ?? '')),
            'priority'             => trim((string) ($query['priority'] ?? '')),
            'tech'                 => trim((string) ($query['tech'] ?? '')),
            'search'               => trim((string) ($query['search'] ?? '')),
            'student_reports_only' => !empty($query['student_reports_only']),
        ];

        if ($filters['status'] !== '' && $filters['status'] !== 'all' && !in_array($filters['status'], Task::VALID_STATUSES, true)) {
            return $this->error('Invalid status filter.', 422);
        }

        return $this->listTasks($filters, $user);
    }

    public function handlePost(array $input, array $user): array {
        $action = strtolower(trim((string) ($input['action'] ?? '')));

        if ($action === 'claim') {
            $idParam = trim((string) ($input['id'] ?? $input['task_id'] ?? ''));
            if ($idParam === '') {
                return $this->error('Task ID is required.', 400);
            }
            $task = Task::assignTask($this->pdo, $idParam, (int) $user['id'], $user, true);
            return $this->json(['success' => true, 'message' => 'Task claimed successfully.', 'task' => $task]);
        }

        if ($action === 'assign' || (!isset($input['title']) && (isset($input['id']) || isset($input['task_id'])))) {
            if (!in_array($user['role'] ?? '', ['manager', 'admin'], true)) {
                return $this->error('Only managers or admins can assign tasks.', 403);
            }
            $idParam = trim((string) ($input['id'] ?? $input['task_id'] ?? ''));
            if ($idParam === '') {
                return $this->error('Task ID is required.', 400);
            }
            $rawTech = $input['assigned_to'] ?? $input['tech_id'] ?? null;
            $techId  = ($rawTech !== null && $rawTech !== '') ? (int) $rawTech : null;
            $task    = Task::assignTask($this->pdo, $idParam, $techId, $user, false);
            return $this->json([
                'success' => true,
                'message' => $techId ? 'Technician assigned.' : 'Technician unassigned.',
                'task'    => $task,
            ]);
        }

        return $this->createTask($user, $input);
    }

    public function listTasks(array $filters, array $viewer): array {
        $tasks = Task::listTasks($this->pdo, $filters, $viewer);
        return $this->json([
            'success' => true,
            'tasks'   => $tasks,
            'total'   => count($tasks),
        ]);
    }

    public function getTask(string $idParam): array {
        $task = Task::findOne($this->pdo, $idParam);
        if (!$task) {
            return $this->error('Task not found.', 404);
        }
        return $this->json(['success' => true, 'task' => $task]);
    }

    public function createTask(array $user, array $input): array {
        if (!in_array($user['role'] ?? '', ['manager', 'admin'], true)) {
            return $this->error('Only managers or admins can create tasks directly.', 403);
        }
        $task = Task::createTask($this->pdo, $user, $input);
        return $this->json([
            'success' => true,
            'message' => 'Task created successfully.',
            'task'    => $task,
        ], 201);
    }

    public function updateTask(array $user, array $input, ?string $queryId = null): array {
        $idParam = trim((string) ($input['id'] ?? $input['task_id'] ?? $queryId ?? ''));
        if ($idParam === '') {
            return $this->error('Task ID is required.', 400);
        }

        $action = strtolower(trim((string) ($input['action'] ?? '')));
        if ($action === 'claim') {
            $task = Task::assignTask($this->pdo, $idParam, (int) $user['id'], $user, true);
            return $this->json([
                'success' => true,
                'message' => 'Task claimed successfully.',
                'task'    => $task,
            ]);
        }

        $updatedTask = null;
        if (array_key_exists('assigned_to', $input) || array_key_exists('tech_id', $input)) {
            if (!in_array($user['role'] ?? '', ['manager', 'admin'], true)) {
                return $this->error('Only managers or admins can reassign tasks.', 403);
            }
            $rawTech = $input['assigned_to'] ?? $input['tech_id'];
            if ($rawTech !== null && $rawTech !== '' && !ctype_digit((string) $rawTech)) {
                return $this->error('Invalid technician ID.', 422);
            }
            $techId      = ($rawTech !== null && $rawTech !== '') ? (int) $rawTech : null;
            $updatedTask = Task::assignTask($this->pdo, $idParam, $techId, $user, false);
        }

        if (isset($input['status']) && trim((string) $input['status']) !== '') {
            $newStatus = trim((string) $input['status']);
            $note      = trim((string) ($input['note'] ?? ''));
            $estHours  = isset($input['estimated_hours']) && $input['estimated_hours'] !== ''
                ? (float) $input['estimated_hours']
                : null;
            $updatedTask = Task::updateStatus($this->pdo, $idParam, $newStatus, $note, $user, $estHours);
        }

        if ($updatedTask === null) {
            return $this->error('No status or assignment change provided.', 422);
        }

        return $this->json([
            'success' => true,
            'message' => 'Task updated successfully.',
            'task'    => $updatedTask,
        ]);
    }

    public function deleteTask(string $idParam, array $user): array {
        if ($idParam === '') {
            return $this->error('Task ID is required.', 400);
        }
        Task::deleteResolved($this->pdo, $idParam, $user);
        return $this->json(['success' => true, 'message' => 'Task removed from dashboard.']);
    }

    public function dashboardStats(array $viewer): array {
        try {
            $stats = Task::getDashboardStats($this->pdo, $viewer);
            return $this->json(['success' => true, 'stats' => $stats]);
        } catch (Throwable $e) {
            return $this->error('Could not load dashboard statistics.', 500);
        }
    }

    public function listChangeRequests(array $query, array $user): array {
        $filters = ['status' => trim((string) ($query['status'] ?? ''))];
        if (!empty($query['task_id'])) {
            $resolvedTaskId = Task::resolveTaskId($this->pdo, (string) $query['task_id']);
            if ($resolvedTaskId !== null) {
                $filters['task_id'] = $resolvedTaskId;
            }
        }
        if (!in_array($user['role'] ?? '', ['manager', 'admin'], true)) {
            $filters['requested_by'] = (int) $user['id'];
        }

        $requests = Task::listChangeRequests($this->pdo, $filters);
        return $this->json(['success' => true, 'requests' => $requests, 'total' => count($requests)]);
    }

    public function createChangeRequest(array $user, array $input): array {
        $request = Task::createChangeRequest($this->pdo, $user, $input);
        return $this->json([
            'success' => true,
            'message' => 'Request sent to your manager.',
            'request' => $request,
        ], 201);
    }

    public function respondChangeRequest(array $user, array $input): array {
        if (!in_array($user['role'] ?? '', ['manager', 'admin'], true)) {
            return $this->error('Only managers or admins can respond to requests.', 403);
        }
        $reqId = (int) ($input['id'] ?? $input['request_id'] ?? 0);
        if ($reqId <= 0) {
            return $this->error('Change request ID is required.', 400);
        }
        $status = strtolower(trim((string) ($input['status'] ?? $input['action'] ?? '')));
        $note   = trim((string) ($input['manager_note'] ?? $input['managerNote'] ?? $input['note'] ?? ''));

        $request = Task::respondChangeRequest($this->pdo, $reqId, $user, $status, $note);
        return $this->json([
            'success' => true,
            'message' => 'Reply sent to staff member.',
            'request' => $request,
        ]);
    }

    public function listNotifications(int $userId, ?string $rawLimit = null): array {
        $limit = ($rawLimit !== null && ctype_digit($rawLimit))
            ? min(100, max(1, (int) $rawLimit))
            : 30;
        $data = Task::listNotifications($this->pdo, $userId, $limit);
        return $this->json([
            'success'       => true,
            'notifications' => $data['notifications'],
            'unreadCount'   => $data['unreadCount'],
        ]);
    }

    public function markNotificationsRead(int $userId, array $input): array {
        $markAll = !empty($input['markAll']) || !empty($input['mark_all']);
        $notifId = (!$markAll && !empty($input['id']) && ctype_digit((string) $input['id']))
            ? (int) $input['id']
            : null;

        if (!$markAll && $notifId === null) {
            return $this->error('Provide a notification id or markAll=true.', 422);
        }

        $updated = Task::markNotificationRead($this->pdo, $userId, $notifId);
        $data    = Task::listNotifications($this->pdo, $userId, 30);

        return $this->json([
            'success'       => true,
            'updated'       => $updated,
            'notifications' => $data['notifications'],
            'unreadCount'   => $data['unreadCount'],
        ]);
    }

    public function listTeam(array $query): array {
        $filters = [
            'availability' => trim((string) ($query['availability'] ?? '')),
            'specialty'    => trim((string) ($query['specialty'] ?? $query['role'] ?? '')),
            'search'       => trim((string) ($query['search'] ?? '')),
        ];
        $team = Task::listTeam($this->pdo, $filters);
        return $this->json(['success' => true, 'team' => $team, 'total' => count($team)]);
    }

    public function updateTeamMember(int $techId, array $user, array $input): array {
        if ($techId <= 0) {
            return $this->error('Technician ID is required.', 400);
        }
        $member = Task::updateTeamMember($this->pdo, $techId, $user, $input);
        return $this->json([
            'success' => true,
            'message' => $member['name'] . '\'s status updated.',
            'member'  => $member,
        ]);
    }
}
