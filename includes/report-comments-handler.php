<?php
/**
 * Report Comments Handler — List and add comments on a maintenance report
 *
 * GET  ?report_id=...                → list comments on a report
 * POST { report_id, message } (JSON or form) → add a comment to a report
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../models/Report.php';

header('Content-Type: application/json');

$user = requireApiAuth();
$allowedRoles = ['student', 'staff', 'technician', 'manager', 'admin'];
if (!in_array($user['role'], $allowedRoles, true)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Access denied.']);
    exit;
}

$pdo    = Database::get();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

switch ($method) {
    case 'GET':
        $reportIdParam = trim((string) ($_GET['report_id'] ?? $_GET['reportId'] ?? $_GET['id'] ?? ''));
        if ($reportIdParam === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Report ID is required.']);
            exit;
        }

        $raw = Report::findRaw($pdo, $reportIdParam);
        if (!$raw) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Report not found.']);
            exit;
        }

        if ($user['role'] === 'student' && (int) $raw['student_id'] !== (int) $user['id']) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Access denied.']);
            exit;
        }

        $comments = Report::getComments($pdo, (int) $raw['id']);
        echo json_encode(['success' => true, 'comments' => $comments]);
        break;

    case 'POST':
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (stripos($contentType, 'application/json') !== false) {
            $input = json_decode(file_get_contents('php://input'), true) ?? [];
        } else {
            $input = $_POST;
        }

        $reportIdParam = trim((string) ($input['report_id'] ?? $input['reportId'] ?? ''));
        $message       = trim((string) ($input['message'] ?? ''));

        if ($reportIdParam === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Report ID is required.']);
            exit;
        }
        if ($message === '') {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'Comment message cannot be empty.']);
            exit;
        }
        if (mb_strlen($message) > 2000) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'Comment must be 2000 characters or fewer.']);
            exit;
        }

        $raw = Report::findRaw($pdo, $reportIdParam);
        if (!$raw) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Report not found.']);
            exit;
        }

        if ($user['role'] === 'student' && (int) $raw['student_id'] !== (int) $user['id']) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Access denied.']);
            exit;
        }

        try {
            $comment = Report::addComment($pdo, (int) $raw['id'], (int) $user['id'], $message);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Could not post comment. Please try again.']);
            exit;
        }

        http_response_code(201);
        echo json_encode(['success' => true, 'comment' => $comment]);
        break;

    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Method not allowed']);
}
