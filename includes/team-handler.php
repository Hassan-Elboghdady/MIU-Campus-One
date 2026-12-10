<?php
/**
 * Team Handler — Maintenance technicians, workload counters, and availability updates.
 *
 * GET         [?availability=&specialty=&search=] → list technicians + live task counts
 * PATCH / PUT { id, availability, [specialty, phone] } → update technician availability/details
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../models/Task.php';

header('Content-Type: application/json');

$user   = requireApiRole(['staff', 'technician', 'manager', 'admin']);
$pdo    = Database::get();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    switch ($method) {
        case 'GET':
            $filters = [
                'availability' => trim((string) ($_GET['availability'] ?? '')),
                'specialty'    => trim((string) ($_GET['specialty'] ?? $_GET['role'] ?? '')),
                'search'       => trim((string) ($_GET['search'] ?? '')),
            ];
            $team = Task::listTeam($pdo, $filters);
            echo json_encode(['success' => true, 'team' => $team, 'total' => count($team)]);
            break;

        case 'PATCH':
        case 'PUT':
            $input  = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $techId = (int) ($input['id'] ?? $_GET['id'] ?? 0);
            if ($techId <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Technician ID is required.']);
                exit;
            }

            $member = Task::updateTeamMember($pdo, $techId, $user, $input);
            echo json_encode([
                'success' => true,
                'message' => $member['name'] . '\'s status updated.',
                'member'  => $member,
            ]);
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
} catch (TaskValidationException $e) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Could not load or update maintenance team.']);
}
