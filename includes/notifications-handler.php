<?php
/**
 * Notifications Handler — Fetch user notifications and mark them as read.
 *
 * GET         [?limit=30]         → list current user's notifications + unreadCount
 * PATCH / PUT { id } | { markAll: true } → mark one or all notifications as read
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../models/Task.php';

header('Content-Type: application/json');

$user   = requireApiAuth();
$pdo    = Database::get();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    switch ($method) {
        case 'GET':
            $limit = isset($_GET['limit']) && ctype_digit((string) $_GET['limit'])
                ? min(100, max(1, (int) $_GET['limit']))
                : 30;
            $data = Task::listNotifications($pdo, (int) $user['id'], $limit);
            echo json_encode([
                'success'       => true,
                'notifications' => $data['notifications'],
                'unreadCount'   => $data['unreadCount'],
            ]);
            break;

        case 'PATCH':
        case 'PUT':
        case 'POST':
            $input   = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $markAll = !empty($input['markAll']) || !empty($input['mark_all']);
            $notifId = (!$markAll && !empty($input['id']) && ctype_digit((string) $input['id']))
                ? (int) $input['id']
                : null;

            if (!$markAll && $notifId === null) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => 'Provide a notification id or markAll=true.']);
                exit;
            }

            $updated = Task::markNotificationRead($pdo, (int) $user['id'], $notifId);
            $data    = Task::listNotifications($pdo, (int) $user['id'], 30);

            echo json_encode([
                'success'       => true,
                'updated'       => $updated,
                'notifications' => $data['notifications'],
                'unreadCount'   => $data['unreadCount'],
            ]);
            break;

        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Could not process notifications.']);
}
