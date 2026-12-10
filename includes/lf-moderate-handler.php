<?php
/**
 * Lost & Found Moderation Handler
 *
 * PATCH / PUT / POST { id, status: 'approved'|'rejected' } (or action: 'approve'|'reject')
 * Restricted to lost-found-staff, lost-found-manager, admin.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../models/LostFound.php';

header('Content-Type: application/json');

$user   = requireApiRole(['lost-found-staff', 'lost-found-manager', 'admin']);
$pdo    = Database::get();
$method = $_SERVER['REQUEST_METHOD'] ?? 'PATCH';

if (!in_array($method, ['PATCH', 'PUT', 'POST'], true)) {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed.']);
    exit;
}

$input   = LostFound::readRequestInput();
$idParam = trim((string) ($input['id'] ?? $_GET['id'] ?? ''));
$rawAct  = strtolower(trim((string) ($input['status'] ?? $input['action'] ?? '')));

$statusMap = [
    'approve'  => 'approved',
    'approved' => 'approved',
    'reject'   => 'rejected',
    'rejected' => 'rejected',
];
$targetStatus = $statusMap[$rawAct] ?? null;

if ($idParam === '' || !ctype_digit($idParam)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Valid item ID is required.']);
    exit;
}

if ($targetStatus === null) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => 'Status must be approved or rejected.']);
    exit;
}

try {
    $item = LostFound::moderateItem($pdo, (int) $idParam, $targetStatus, (int) $user['id']);
    echo json_encode([
        'success' => true,
        'message' => $targetStatus === 'approved' ? 'Item approved.' : 'Item rejected.',
        'item'    => $item,
    ]);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (RuntimeException $e) {
    $code = $e->getCode();
    http_response_code(($code >= 400 && $code < 600) ? $code : 400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Could not moderate item.']);
}
