<?php
/**
 * Change Requests Handler — Technician requests to managers and manager responses.
 *
 * GET         [?status=&task_id=]        → list all (manager/admin) or own requests (staff/tech)
 * POST        { type, message, task_id } → create technician change request
 * PUT / PATCH { id, status, manager_note } → manager approve / reject / mark noted + reply
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../models/Task.php';

header('Content-Type: application/json');

$user   = requireApiRole(['staff', 'technician', 'manager', 'admin']);
$pdo    = Database::get();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function readChangeReqInput(): array {
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($contentType, 'application/json') !== false) {
        return json_decode(file_get_contents('php://input'), true) ?? [];
    }
    $decoded = json_decode(file_get_contents('php://input'), true);
    return is_array($decoded) ? $decoded : $_POST;
}

try {
    switch ($method) {
        case 'GET':
            $filters = [
                'status' => trim((string) ($_GET['status'] ?? '')),
            ];
            if (!empty($_GET['task_id'])) {
                $resolvedTaskId = Task::resolveTaskId($pdo, (string) $_GET['task_id']);
                if ($resolvedTaskId !== null) {
                    $filters['task_id'] = $resolvedTaskId;
                }
            }
            if (!in_array($user['role'], ['manager', 'admin'], true)) {
                $filters['requested_by'] = (int) $user['id'];
            }

            $requests = Task::listChangeRequests($pdo, $filters);
            echo json_encode(['success' => true, 'requests' => $requests, 'total' => count($requests)]);
            break;

        case 'POST':
            $input   = readChangeReqInput();
            $request = Task::createChangeRequest($pdo, $user, $input);
            http_response_code(201);
            echo json_encode([
                'success' => true,
                'message' => 'Request sent to your manager.',
                'request' => $request,
            ]);
            break;

        case 'PUT':
        case 'PATCH':
            if (!in_array($user['role'], ['manager', 'admin'], true)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Only managers or admins can respond to requests.']);
                exit;
            }
            $input = readChangeReqInput();
            $reqId = (int) ($input['id'] ?? $input['request_id'] ?? 0);
            if ($reqId <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Change request ID is required.']);
                exit;
            }
            $status = strtolower(trim((string) ($input['status'] ?? $input['action'] ?? '')));
            $note   = trim((string) ($input['manager_note'] ?? $input['managerNote'] ?? $input['note'] ?? ''));

            $request = Task::respondChangeRequest($pdo, $reqId, $user, $status, $note);
            echo json_encode([
                'success' => true,
                'message' => 'Reply sent to staff member.',
                'request' => $request,
            ]);
            break;

        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    }
} catch (TaskNotFoundException $e) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (TaskValidationException $e) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'A server error occurred while processing the request.']);
}
