<?php
/**
 * Tasks Handler — Maintenance task listing, details, creation, assignment/claim,
 * atomic status transitions, and resolved task archival.
 *
 * GET    [?id=...|?activity=1|?scope=&status=&priority=&tech=&search=]
 * POST   { action: 'claim'|'assign', id, assigned_to } OR { title, description, building, room, ... }
 * PATCH/PUT { id, status, note, estimated_hours, assigned_to }
 * DELETE ?id=... or { id }
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../models/Task.php';

header('Content-Type: application/json');

$user   = requireApiRole(['staff', 'technician', 'manager', 'admin']);
$pdo    = Database::get();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function readTaskInput(): array {
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($contentType, 'application/json') !== false) {
        return json_decode(file_get_contents('php://input'), true) ?? [];
    }
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        return $decoded;
    }
    return $_POST;
}

try {
    switch ($method) {
        // ════════════════════════════════════════════════════════════════
        // GET — Single task, activity log, or filtered task list
        // ════════════════════════════════════════════════════════════════
        case 'GET':
            if (!empty($_GET['activity'])) {
                if (!in_array($user['role'], ['manager', 'admin'], true)) {
                    http_response_code(403);
                    echo json_encode(['success' => false, 'error' => 'Access denied.']);
                    exit;
                }
                $limit = isset($_GET['limit']) && ctype_digit((string) $_GET['limit'])
                    ? min(100, max(1, (int) $_GET['limit']))
                    : 60;
                $activity = Task::listRecentActivity($pdo, $limit);
                echo json_encode(['success' => true, 'activity' => $activity, 'total' => count($activity)]);
                exit;
            }

            $idParam = trim((string) ($_GET['id'] ?? ''));
            if ($idParam !== '') {
                $task = Task::findOne($pdo, $idParam);
                if (!$task) {
                    http_response_code(404);
                    echo json_encode(['success' => false, 'error' => 'Task not found.']);
                    exit;
                }
                echo json_encode(['success' => true, 'task' => $task]);
                exit;
            }

            $filters = [
                'scope'                => trim((string) ($_GET['scope'] ?? '')),
                'status'               => trim((string) ($_GET['status'] ?? '')),
                'priority'             => trim((string) ($_GET['priority'] ?? '')),
                'tech'                 => trim((string) ($_GET['tech'] ?? '')),
                'search'               => trim((string) ($_GET['search'] ?? '')),
                'student_reports_only' => !empty($_GET['student_reports_only']),
            ];

            if ($filters['status'] !== '' && $filters['status'] !== 'all' && !in_array($filters['status'], Task::VALID_STATUSES, true)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => 'Invalid status filter.']);
                exit;
            }

            $tasks = Task::listTasks($pdo, $filters, $user);
            echo json_encode(['success' => true, 'tasks' => $tasks, 'total' => count($tasks)]);
            break;

        // ════════════════════════════════════════════════════════════════
        // POST — Claim task, assign task, or create new maintenance task
        // ════════════════════════════════════════════════════════════════
        case 'POST':
            $input  = readTaskInput();
            $action = strtolower(trim((string) ($input['action'] ?? '')));

            if ($action === 'claim') {
                $idParam = trim((string) ($input['id'] ?? $input['task_id'] ?? ''));
                if ($idParam === '') {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Task ID is required.']);
                    exit;
                }
                $task = Task::assignTask($pdo, $idParam, (int) $user['id'], $user, true);
                echo json_encode(['success' => true, 'message' => 'Task claimed successfully.', 'task' => $task]);
                exit;
            }

            if ($action === 'assign' || (!isset($input['title']) && (isset($input['id']) || isset($input['task_id'])))) {
                if (!in_array($user['role'], ['manager', 'admin'], true)) {
                    http_response_code(403);
                    echo json_encode(['success' => false, 'error' => 'Only managers or admins can assign tasks.']);
                    exit;
                }
                $idParam = trim((string) ($input['id'] ?? $input['task_id'] ?? ''));
                $rawTech = $input['assigned_to'] ?? $input['tech_id'] ?? null;
                $techId  = ($rawTech !== null && $rawTech !== '') ? (int) $rawTech : null;
                if ($idParam === '') {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Task ID is required.']);
                    exit;
                }
                $task = Task::assignTask($pdo, $idParam, $techId, $user, false);
                echo json_encode(['success' => true, 'message' => $techId ? 'Technician assigned.' : 'Technician unassigned.', 'task' => $task]);
                exit;
            }

            if (!in_array($user['role'], ['manager', 'admin'], true)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Only managers or admins can create tasks directly.']);
                exit;
            }

            $task = Task::createTask($pdo, $user, $input);
            http_response_code(201);
            echo json_encode(['success' => true, 'message' => 'Task created successfully.', 'task' => $task]);
            break;

        // ════════════════════════════════════════════════════════════════
        // PATCH / PUT — Atomic status transition and/or assignment update
        // ════════════════════════════════════════════════════════════════
        case 'PATCH':
        case 'PUT':
            $input   = readTaskInput();
            $idParam = trim((string) ($input['id'] ?? $input['task_id'] ?? $_GET['id'] ?? ''));
            if ($idParam === '') {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Task ID is required.']);
                exit;
            }

            $action = strtolower(trim((string) ($input['action'] ?? '')));
            if ($action === 'claim') {
                $task = Task::assignTask($pdo, $idParam, (int) $user['id'], $user, true);
                echo json_encode(['success' => true, 'message' => 'Task claimed successfully.', 'task' => $task]);
                exit;
            }

            $updatedTask = null;

            if (array_key_exists('assigned_to', $input) || array_key_exists('tech_id', $input)) {
                if (!in_array($user['role'], ['manager', 'admin'], true)) {
                    http_response_code(403);
                    echo json_encode(['success' => false, 'error' => 'Only managers or admins can reassign tasks.']);
                    exit;
                }
                $rawTech = $input['assigned_to'] ?? $input['tech_id'];
                if ($rawTech !== null && $rawTech !== '' && !ctype_digit((string) $rawTech)) {
                    http_response_code(422);
                    echo json_encode(['success' => false, 'error' => 'Invalid technician ID.']);
                    exit;
                }
                $techId      = ($rawTech !== null && $rawTech !== '') ? (int) $rawTech : null;
                $updatedTask = Task::assignTask($pdo, $idParam, $techId, $user, false);
            }

            if (isset($input['status']) && trim((string) $input['status']) !== '') {
                $newStatus = trim((string) $input['status']);
                $note      = trim((string) ($input['note'] ?? ''));
                $estHours  = isset($input['estimated_hours']) && $input['estimated_hours'] !== ''
                    ? (float) $input['estimated_hours']
                    : null;
                $updatedTask = Task::updateStatus($pdo, $idParam, $newStatus, $note, $user, $estHours);
            }

            if ($updatedTask === null) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => 'No status or assignment change provided.']);
                exit;
            }

            echo json_encode([
                'success' => true,
                'message' => 'Task updated successfully.',
                'task'    => $updatedTask,
            ]);
            break;

        // ════════════════════════════════════════════════════════════════
        // DELETE — Remove a resolved task from staff/manager queue
        // ════════════════════════════════════════════════════════════════
        case 'DELETE':
            $input   = readTaskInput();
            $idParam = trim((string) ($_GET['id'] ?? $input['id'] ?? ''));
            if ($idParam === '') {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Task ID is required.']);
                exit;
            }

            Task::deleteResolved($pdo, $idParam, $user);
            echo json_encode(['success' => true, 'message' => 'Task removed from dashboard.']);
            break;

        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    }
} catch (TaskNotFoundException $e) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (TaskForbiddenException $e) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (TaskConflictException $e) {
    http_response_code(409);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (TaskValidationException $e) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'A server error occurred while processing the task.']);
}
