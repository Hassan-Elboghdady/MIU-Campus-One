<?php
/**
 * Lost & Found Claims Handler
 *
 * GET         [?status=...&item_id=...] → own claims (student) or all claims (L&F staff/manager/admin)
 * POST        { itemId, studentId, location, uniqueDetails, answerOne, answerTwo } → submit claim
 * PUT / PATCH { id, action: 'approve'|'reject'|'collect', studentId?, pickupCode? }
 *             - approve/reject: lost-found-manager / admin (approve generates 6-char pickup_code, marks item handed_over, rejects competing claims in a transaction)
 *             - collect:        lost-found-staff / lost-found-manager / admin (verifies studentId + pickupCode and marks collected)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../models/LostFound.php';

header('Content-Type: application/json');

$user   = requireApiAuth();
$pdo    = Database::get();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    switch ($method) {
        case 'GET':
            $filters = [
                'status'  => strtolower(trim((string) ($_GET['status'] ?? ''))),
                'item_id' => trim((string) ($_GET['item_id'] ?? '')),
            ];
            if ($filters['status'] !== '' && $filters['status'] !== 'all' && !in_array($filters['status'], LostFound::VALID_CLAIM_STATUSES, true)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => 'Invalid claim status filter.']);
                exit;
            }
            $claims = LostFound::listClaims($pdo, $filters, $user);
            echo json_encode(['success' => true, 'claims' => $claims, 'total' => count($claims)]);
            break;

        case 'POST':
            requireApiRole(['student']);
            $input         = LostFound::readRequestInput();
            $rawItemId     = trim((string) ($input['itemId'] ?? $input['item_id'] ?? ''));
            $studentId     = trim((string) ($input['studentId'] ?? $input['student_id'] ?? $user['student_id'] ?? ''));
            $location      = trim((string) ($input['location'] ?? $input['lost_location'] ?? ''));
            $uniqueDetails = trim((string) ($input['uniqueDetails'] ?? $input['proof'] ?? ''));
            $answerOne     = trim((string) ($input['answerOne'] ?? $input['answer_one'] ?? ''));
            $answerTwo     = trim((string) ($input['answerTwo'] ?? $input['answer_two'] ?? ''));

            $errors = [];
            if ($rawItemId === '' || !ctype_digit($rawItemId)) {
                $errors['itemId'] = 'Please select a valid found item.';
            }
            if (!preg_match('/^\d{4}-\d{5}$/', $studentId)) {
                $errors['studentId'] = 'Student ID must be in the format 2022-00001.';
            }
            if ($location === '') {
                $errors['location'] = 'Where you lost the item is required.';
            } elseif (mb_strlen($location) > 200) {
                $errors['location'] = 'Location must be 200 characters or fewer.';
            }
            if ($uniqueDetails === '') {
                $errors['uniqueDetails'] = 'Private identifying details are required.';
            } elseif (mb_strlen($uniqueDetails) > 2000) {
                $errors['uniqueDetails'] = 'Details must be 2000 characters or fewer.';
            }
            if ($answerOne === '') {
                $errors['answerOne'] = 'Please describe what makes the item unique.';
            }
            if ($answerTwo === '') {
                $errors['answerTwo'] = 'Please describe what was inside or attached to it.';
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

            $claim = LostFound::createClaim($pdo, (int) $user['id'], [
                'itemId'        => (int) $rawItemId,
                'studentId'     => $studentId,
                'location'      => $location,
                'uniqueDetails' => $uniqueDetails,
                'answerOne'     => $answerOne,
                'answerTwo'     => $answerTwo,
            ]);

            http_response_code(201);
            echo json_encode([
                'success' => true,
                'message' => 'Claim submitted for verification.',
                'claim'   => $claim,
            ]);
            break;

        case 'PUT':
        case 'PATCH':
            $input   = LostFound::readRequestInput();
            $idParam = trim((string) ($input['id'] ?? $_GET['id'] ?? ''));
            $rawAct  = strtolower(trim((string) ($input['action'] ?? $input['status'] ?? '')));

            if ($idParam === '' || !ctype_digit($idParam)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Valid claim ID is required.']);
                exit;
            }

            if ($rawAct === 'collect' || $rawAct === 'collected') {
                requireApiRole(['lost-found-staff', 'lost-found-manager', 'admin']);
                $studentId  = trim((string) ($input['studentId'] ?? $input['student_id'] ?? ''));
                $pickupCode = trim((string) ($input['pickupCode'] ?? $input['pickup_code'] ?? ''));
                if ($studentId === '' || $pickupCode === '') {
                    http_response_code(422);
                    echo json_encode(['success' => false, 'error' => 'Student ID and pickup code are required.']);
                    exit;
                }
                $claim = LostFound::collectClaim($pdo, (int) $idParam, $studentId, $pickupCode, (int) $user['id']);
                echo json_encode([
                    'success' => true,
                    'message' => 'Item marked as collected.',
                    'claim'   => $claim,
                ]);
                exit;
            }

            $decisionMap = [
                'approve'  => 'approved',
                'approved' => 'approved',
                'reject'   => 'rejected',
                'rejected' => 'rejected',
            ];
            $decision = $decisionMap[$rawAct] ?? null;
            if ($decision === null) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => 'Action must be approve, reject, or collect.']);
                exit;
            }

            requireApiRole(['lost-found-manager', 'admin']);
            $claim = LostFound::reviewClaim($pdo, (int) $idParam, $decision, (int) $user['id']);
            echo json_encode([
                'success' => true,
                'message' => $decision === 'approved'
                    ? 'Claim approved and pickup code issued.'
                    : 'Claim rejected.',
                'claim'   => $claim,
            ]);
            break;

        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'error' => 'Method not allowed.']);
    }
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (RuntimeException $e) {
    $code = $e->getCode();
    http_response_code(($code >= 400 && $code < 600) ? $code : 400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Could not process claim request.']);
}
