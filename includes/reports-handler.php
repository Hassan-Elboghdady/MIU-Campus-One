<?php
/**
 * Reports Handler — Student maintenance report submission, listing, details, and deletion
 *
 * GET    ?id=...                              → single report details (+ photos, timeline, comments)
 * GET    [?status=&building=&category=&search=] → list own reports (student) or filtered reports (staff/manager/admin)
 * POST   multipart/form-data or JSON          → create report + upload up to 3 photos atomically
 * DELETE ?id=... or JSON { id }               → delete a resolved/closed/rejected report (or any for admin)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../models/Report.php';
require_once __DIR__ . '/../utils/storage.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pdo    = Database::get();

switch ($method) {
    // ════════════════════════════════════════════════════════════════════
    // GET — List reports or fetch a single report by ticket_id / id
    // ════════════════════════════════════════════════════════════════════
    case 'GET':
        $user = requireApiAuth();
        $idParam = trim((string) ($_GET['id'] ?? ''));

        if ($idParam !== '') {
            $report = Report::findOne($pdo, $idParam);
            if (!$report) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Report not found.']);
                exit;
            }

            if ($user['role'] === 'student' && (int) $report['studentId'] !== (int) $user['id']) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Access denied.']);
                exit;
            }

            if (!in_array($user['role'], ['student', 'staff', 'technician', 'manager', 'admin'], true)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Access denied.']);
                exit;
            }

            echo json_encode(['success' => true, 'report' => $report]);
            exit;
        }

        $allowedListRoles = ['student', 'staff', 'technician', 'manager', 'admin'];
        if (!in_array($user['role'], $allowedListRoles, true)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Access denied.']);
            exit;
        }

        $filters = [
            'status'   => trim((string) ($_GET['status'] ?? '')),
            'building' => trim((string) ($_GET['building'] ?? '')),
            'category' => trim((string) ($_GET['category'] ?? '')),
            'priority' => trim((string) ($_GET['priority'] ?? '')),
            'search'   => trim((string) ($_GET['search'] ?? '')),
        ];

        if ($filters['status'] !== '' && $filters['status'] !== 'all' && !in_array($filters['status'], Report::VALID_STATUSES, true)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'Invalid status filter.']);
            exit;
        }

        if ($user['role'] === 'student') {
            $filters['student_id'] = (int) $user['id'];
        } elseif (!empty($_GET['student_id']) && ctype_digit((string) $_GET['student_id'])) {
            $filters['student_id'] = (int) $_GET['student_id'];
        }

        $reports = Report::listReports($pdo, $filters);
        echo json_encode(['success' => true, 'reports' => $reports, 'total' => count($reports)]);
        break;

    // ════════════════════════════════════════════════════════════════════
    // POST — Create report + optional photo uploads (max 3)
    // ════════════════════════════════════════════════════════════════════
    case 'POST':
        $user = requireApiRole(['student', 'admin']);

        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (stripos($contentType, 'application/json') !== false) {
            $input = json_decode(file_get_contents('php://input'), true) ?? [];
        } else {
            $input = $_POST;
        }

        $title       = trim((string) ($input['title'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $building    = trim((string) ($input['building'] ?? ''));
        $room        = trim((string) ($input['room'] ?? $input['room_number'] ?? ''));
        $floor       = trim((string) ($input['floor'] ?? $input['floor_number'] ?? ''));
        $rawCategory = (string) ($input['category'] ?? 'auto');
        $rawPriority = (string) ($input['priority'] ?? 'auto');

        $errors = [];
        if ($title === '') {
            $errors['title'] = 'Issue title is required.';
        } elseif (mb_strlen($title) > 200) {
            $errors['title'] = 'Issue title must be 200 characters or fewer.';
        }

        if ($description === '') {
            $errors['description'] = 'Description is required.';
        } elseif (mb_strlen($description) > 2000) {
            $errors['description'] = 'Description must be 2000 characters or fewer.';
        }

        if ($building === '') {
            $errors['building'] = 'Building is required.';
        } elseif (mb_strlen($building) > 100) {
            $errors['building'] = 'Building must be 100 characters or fewer.';
        }

        if ($room === '') {
            $errors['room'] = 'Room or area is required.';
        } elseif (mb_strlen($room) > 100) {
            $errors['room'] = 'Room or area must be 100 characters or fewer.';
        }

        if ($floor !== '' && mb_strlen($floor) > 10) {
            $errors['floor'] = 'Floor number must be 10 characters or fewer.';
        }

        $category = Report::resolveCategory($rawCategory, $title, $description);
        if ($category === null) {
            $errors['category'] = 'Invalid report category.';
        }

        $priority = Report::resolvePriority($rawPriority, $title, $description);
        if ($priority === null) {
            $errors['priority'] = 'Invalid report priority.';
        }

        if (!empty($errors)) {
            http_response_code(422);
            echo json_encode([
                'success' => false,
                'error'   => reset($errors),
                'errors'  => $errors,
            ]);
            exit;
        }

        $files = normalizeUploadedFiles($_FILES['images'] ?? null);
        $photoUrls = [];
        try {
            $photoUrls = storeUploadedImages($files, 'reports', 3);
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            exit;
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            exit;
        }

        try {
            $report = Report::create($pdo, (int) $user['id'], [
                'title'       => $title,
                'description' => $description,
                'building'    => $building,
                'room'        => $room,
                'floor'       => $floor,
                'category'    => $category,
                'priority'    => $priority,
            ], $photoUrls);
        } catch (Throwable $e) {
            deleteStoredImages($photoUrls);
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Could not save report. Please try again.']);
            exit;
        }

        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => 'Report submitted successfully.',
            'report'  => $report,
        ]);
        break;

    // ════════════════════════════════════════════════════════════════════
    // DELETE — Delete a finished report (student) or any report (admin)
    // ════════════════════════════════════════════════════════════════════
    case 'DELETE':
        $user  = requireApiRole(['student', 'admin']);
        $input = json_decode(file_get_contents('php://input'), true) ?? [];
        $idParam = trim((string) ($_GET['id'] ?? $input['id'] ?? ''));

        if ($idParam === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Report ID is required.']);
            exit;
        }

        $raw = Report::findRaw($pdo, $idParam);
        if (!$raw) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Report not found.']);
            exit;
        }

        if ($user['role'] === 'student') {
            if ((int) $raw['student_id'] !== (int) $user['id']) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Access denied.']);
                exit;
            }
            if (!in_array($raw['status'], ['resolved', 'closed', 'rejected'], true)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => 'Only finished reports can be deleted.']);
                exit;
            }
        }

        try {
            $photoUrls = Report::deleteById($pdo, (int) $raw['id']);
            deleteStoredImages($photoUrls);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Could not delete report.']);
            exit;
        }

        echo json_encode(['success' => true, 'message' => 'Report deleted successfully.']);
        break;

    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Method not allowed']);
}
