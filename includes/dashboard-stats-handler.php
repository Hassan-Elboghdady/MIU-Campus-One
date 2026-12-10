<?php
/**
 * Dashboard Stats Handler — Live KPI counters for Manager, Staff, and Admin dashboards.
 *
 * GET → { success: true, stats: { total, pending, inProgress, onHold, resolved, emergency, unassigned, openChangeRequests, ... } }
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../models/Task.php';

header('Content-Type: application/json');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$user = requireApiRole(['staff', 'technician', 'manager', 'admin']);
$pdo  = Database::get();

try {
    $stats = Task::getDashboardStats($pdo, $user);
    echo json_encode(['success' => true, 'stats' => $stats]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Could not load dashboard statistics.']);
}
