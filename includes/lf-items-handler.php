<?php
/**
 * Lost & Found Items Handler
 *
 * GET    [?id=... | ?type=lost|found&source=report|inventory&category=...&status=...&search=&mine=1]
 * POST   multipart/form-data or JSON → submit lost/found report or inventory item (+ optional photos)
 * PUT/PATCH { id, ... }              → update inventory/item details (L&F staff/manager/admin)
 * DELETE ?id=... or { id }           → remove item (L&F staff/manager/admin, or own pending report)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../models/LostFound.php';
require_once __DIR__ . '/../utils/storage.php';

header('Content-Type: application/json');

$user   = requireApiAuth();
$pdo    = Database::get();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    switch ($method) {
        case 'GET':
            $idParam = trim((string) ($_GET['id'] ?? ''));
            if ($idParam !== '') {
                if (!ctype_digit($idParam)) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Invalid item ID.']);
                    exit;
                }
                $item = LostFound::findItem($pdo, (int) $idParam);
                if (!$item) {
                    http_response_code(404);
                    echo json_encode(['success' => false, 'error' => 'Item not found.']);
                    exit;
                }
                $privileged = LostFound::isStaffOrManager($user['role'] ?? '');
                if (!$privileged && $item['status'] !== 'approved' && (int) $item['submittedBy'] !== (int) $user['id']) {
                    http_response_code(403);
                    echo json_encode(['success' => false, 'error' => 'Access denied.']);
                    exit;
                }
                echo json_encode(['success' => true, 'item' => $item]);
                exit;
            }

            $filters = [
                'type'     => strtolower(trim((string) ($_GET['type'] ?? ''))),
                'source'   => strtolower(trim((string) ($_GET['source'] ?? ''))),
                'category' => trim((string) ($_GET['category'] ?? '')),
                'status'   => strtolower(trim((string) ($_GET['status'] ?? ''))),
                'search'   => trim((string) ($_GET['search'] ?? '')),
                'mine'     => !empty($_GET['mine']),
            ];

            if ($filters['type'] !== '' && $filters['type'] !== 'all' && !in_array($filters['type'], LostFound::VALID_TYPES, true)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => 'Invalid type filter.']);
                exit;
            }

            if ($filters['status'] !== '' && $filters['status'] !== 'all' && !in_array($filters['status'], LostFound::VALID_ITEM_STATUSES, true)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => 'Invalid status filter.']);
                exit;
            }

            $items = LostFound::listItems($pdo, $filters, $user);
            echo json_encode(['success' => true, 'items' => $items, 'total' => count($items)]);
            break;

        case 'POST':
            requireApiRole(['student', 'lost-found-staff', 'lost-found-manager', 'admin']);
            $input      = LostFound::readRequestInput();
            $privileged = LostFound::isStaffOrManager($user['role'] ?? '');
            $reqSource  = strtolower(trim((string) ($input['source'] ?? 'report')));
            $source     = ($privileged && $reqSource === 'inventory') ? 'inventory' : 'report';

            $validation = LostFound::validateItemPayload($input, $privileged);
            if (!empty($validation['errors'])) {
                http_response_code(422);
                echo json_encode([
                    'success' => false,
                    'error'   => reset($validation['errors']),
                    'errors'  => $validation['errors'],
                ]);
                exit;
            }

            $files = array_merge(
                normalizeUploadedFiles($_FILES['images'] ?? null),
                normalizeUploadedFiles($_FILES['photo'] ?? null)
            );
            $photoUrls = [];
            try {
                $photoUrls = storeUploadedImages($files, 'lost-found', 3);
            } catch (InvalidArgumentException $e) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
                exit;
            }

            $isManagerOrAdmin = in_array($user['role'] ?? '', ['lost-found-manager', 'admin'], true);
            $initialStatus    = ($isManagerOrAdmin && $source === 'inventory') ? 'approved' : 'pending';

            $payload           = $validation['data'];
            $payload['source'] = $source;
            $payload['status'] = $initialStatus;

            try {
                $item = LostFound::createItem($pdo, (int) $user['id'], $payload, $photoUrls);
            } catch (Throwable $e) {
                deleteStoredImages($photoUrls);
                throw $e;
            }

            http_response_code(201);
            echo json_encode([
                'success' => true,
                'message' => $initialStatus === 'approved'
                    ? 'Inventory item added.'
                    : ($source === 'inventory'
                        ? 'Item saved and sent to the manager for approval.'
                        : 'Report submitted and pending staff verification.'),
                'item'    => $item,
            ]);
            break;

        case 'PUT':
        case 'PATCH':
            requireApiRole(['lost-found-staff', 'lost-found-manager', 'admin']);
            $input   = LostFound::readRequestInput();
            $idParam = trim((string) ($input['id'] ?? $_GET['id'] ?? ''));

            if ($idParam === '' || !ctype_digit($idParam)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Valid item ID is required.']);
                exit;
            }

            $validation = LostFound::validateItemPayload($input, true);
            if (!empty($validation['errors'])) {
                http_response_code(422);
                echo json_encode([
                    'success' => false,
                    'error'   => reset($validation['errors']),
                    'errors'  => $validation['errors'],
                ]);
                exit;
            }

            $item = LostFound::updateItem($pdo, (int) $idParam, $validation['data']);
            if (!$item) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Item not found.']);
                exit;
            }

            echo json_encode([
                'success' => true,
                'message' => 'Inventory item updated.',
                'item'    => $item,
            ]);
            break;

        case 'DELETE':
            $input   = LostFound::readRequestInput();
            $idParam = trim((string) ($_GET['id'] ?? $input['id'] ?? ''));

            if ($idParam === '' || !ctype_digit($idParam)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Valid item ID is required.']);
                exit;
            }

            $existing = LostFound::findItem($pdo, (int) $idParam);
            if (!$existing) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Item not found.']);
                exit;
            }

            $privileged = LostFound::isStaffOrManager($user['role'] ?? '');
            if (!$privileged) {
                if ((int) $existing['submittedBy'] !== (int) $user['id'] || $existing['status'] !== 'pending') {
                    http_response_code(403);
                    echo json_encode(['success' => false, 'error' => 'Access denied.']);
                    exit;
                }
            }

            $photoUrls = LostFound::deleteItem($pdo, (int) $idParam);
            deleteStoredImages($photoUrls);

            echo json_encode(['success' => true, 'message' => 'Item removed successfully.']);
            break;

        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'error' => 'Method not allowed.']);
    }
} catch (RuntimeException $e) {
    $code = $e->getCode();
    http_response_code(($code >= 400 && $code < 600) ? $code : 400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Could not process Lost & Found item request.']);
}
