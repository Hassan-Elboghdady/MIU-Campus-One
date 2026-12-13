<?php
/**
 * ReportController — MVC Controller for Maintenance Reports & Comments
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/Report.php';
require_once __DIR__ . '/../utils/storage.php';

class ReportController extends BaseController {
    private const ALLOWED_ROLES = ['student', 'staff', 'technician', 'manager', 'admin'];

    public function listReports(array $query, array $user): array {
        $role    = (string) ($user['role'] ?? 'student');
        $idParam = trim((string) ($query['id'] ?? $query['ticket_id'] ?? ''));

        if ($idParam !== '') {
            $report = Report::findOne($this->pdo, $idParam);
            if (!$report) {
                return $this->error('Report not found.', 404);
            }
            if ($role === 'student' && (int) ($report['studentId'] ?? 0) !== (int) ($user['id'] ?? 0)) {
                return $this->error('Access denied.', 403);
            }
            if (!in_array($role, self::ALLOWED_ROLES, true)) {
                return $this->error('Access denied.', 403);
            }
            return $this->json(['success' => true, 'report' => $report]);
        }

        if (!in_array($role, self::ALLOWED_ROLES, true)) {
            return $this->error('Access denied.', 403);
        }

        $filters = [
            'status'   => trim((string) ($query['status'] ?? '')),
            'building' => trim((string) ($query['building'] ?? '')),
            'category' => trim((string) ($query['category'] ?? '')),
            'priority' => trim((string) ($query['priority'] ?? '')),
            'search'   => trim((string) ($query['search'] ?? $query['q'] ?? '')),
        ];

        if ($filters['status'] !== '' && $filters['status'] !== 'all' && !in_array($filters['status'], Report::VALID_STATUSES, true)) {
            return $this->error('Invalid status filter.', 422);
        }

        if ($role === 'student') {
            $filters['student_id'] = (int) ($user['id'] ?? 0);
        } elseif (!empty($query['student_id']) && ctype_digit((string) $query['student_id'])) {
            $filters['student_id'] = (int) $query['student_id'];
        }

        $reports = Report::listReports($this->pdo, $filters);
        return $this->json([
            'success' => true,
            'reports' => $reports,
            'total'   => count($reports),
        ]);
    }

    public function createReport(array $input, array $files, array $user): array {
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
            return $this->validationError($errors, 422);
        }

        $normalizedFiles = normalizeUploadedFiles($files['images'] ?? null);
        $photoUrls = [];
        try {
            $photoUrls = storeUploadedImages($normalizedFiles, 'reports', 3);
        } catch (InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 422);
        } catch (Throwable $e) {
            return $this->error($e->getMessage(), 500);
        }

        try {
            $report = Report::create($this->pdo, (int) $user['id'], [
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
            return $this->error('Could not save report. Please try again.', 500);
        }

        return $this->json([
            'success' => true,
            'message' => 'Report submitted successfully.',
            'report'  => $report,
        ], 201);
    }

    public function deleteReport(string $idParam, array $user): array {
        if ($idParam === '') {
            return $this->error('Report ID is required.', 400);
        }

        $raw = Report::findRaw($this->pdo, $idParam);
        if (!$raw) {
            return $this->error('Report not found.', 404);
        }

        if (($user['role'] ?? '') === 'student') {
            if ((int) $raw['student_id'] !== (int) $user['id']) {
                return $this->error('Access denied.', 403);
            }
            if (!in_array($raw['status'], ['resolved', 'closed', 'rejected'], true)) {
                return $this->error('Only finished reports can be deleted.', 422);
            }
        }

        try {
            $photoUrls = Report::deleteById($this->pdo, (int) $raw['id']);
            deleteStoredImages($photoUrls);
        } catch (Throwable $e) {
            return $this->error('Could not delete report.', 500);
        }

        return $this->json(['success' => true, 'message' => 'Report deleted successfully.']);
    }

    public function listComments(string $reportIdParam, array $user): array {
        if (!in_array($user['role'] ?? '', self::ALLOWED_ROLES, true)) {
            return $this->error('Access denied.', 403);
        }
        $idParam = trim($reportIdParam);
        if ($idParam === '') {
            return $this->error('Report ID is required.', 400);
        }

        $raw = Report::findRaw($this->pdo, $idParam);
        if (!$raw) {
            return $this->error('Report not found.', 404);
        }
        if (($user['role'] ?? '') === 'student' && (int) $raw['student_id'] !== (int) ($user['id'] ?? 0)) {
            return $this->error('Access denied.', 403);
        }

        $comments = Report::getComments($this->pdo, (int) $raw['id']);
        return $this->json(['success' => true, 'comments' => $comments]);
    }

    public function addComment(string $reportIdParam, string $message, array $user): array {
        if (!in_array($user['role'] ?? '', self::ALLOWED_ROLES, true)) {
            return $this->error('Access denied.', 403);
        }
        $idParam = trim($reportIdParam);
        $trimmed = trim($message);

        if ($idParam === '') {
            return $this->error('Report ID is required.', 400);
        }
        if ($trimmed === '') {
            return $this->error('Comment message cannot be empty.', 422);
        }
        if (mb_strlen($trimmed) > 2000) {
            return $this->error('Comment must be 2000 characters or fewer.', 422);
        }

        $raw = Report::findRaw($this->pdo, $idParam);
        if (!$raw) {
            return $this->error('Report not found.', 404);
        }
        if (($user['role'] ?? '') === 'student' && (int) $raw['student_id'] !== (int) ($user['id'] ?? 0)) {
            return $this->error('Access denied.', 403);
        }

        try {
            $comment = Report::addComment($this->pdo, (int) $raw['id'], (int) $user['id'], $trimmed);
        } catch (Throwable $e) {
            return $this->error('Could not post comment. Please try again.', 500);
        }

        return $this->json(['success' => true, 'comment' => $comment], 201);
    }
}
