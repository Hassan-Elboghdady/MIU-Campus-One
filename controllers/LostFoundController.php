<?php
/**
 * LostFoundController — MVC Controller for Lost & Found Items, Moderation & Claims
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/LostFound.php';
require_once __DIR__ . '/../utils/storage.php';
require_once __DIR__ . '/../utils/validation.php';

class LostFoundController extends BaseController {
    public function showItem(int $itemId, array $user): array {
        $item = LostFound::findItem($this->pdo, $itemId);
        if (!$item) {
            return $this->error('Item not found.', 404);
        }
        $privileged = LostFound::isStaffOrManager($user['role'] ?? '');
        if (!$privileged && $item['status'] !== 'approved' && (int) $item['submittedBy'] !== (int) ($user['id'] ?? 0)) {
            return $this->error('Access denied.', 403);
        }
        return $this->json(['success' => true, 'item' => $item]);
    }

    public function listItems(array $query, array $user): array {
        $idParam = trim((string) ($query['id'] ?? ''));
        if ($idParam !== '') {
            if (!ctype_digit($idParam)) {
                return $this->error('Invalid item ID.', 400);
            }
            return $this->showItem((int) $idParam, $user);
        }

        $filters = [
            'type'     => strtolower(trim((string) ($query['type'] ?? ''))),
            'source'   => strtolower(trim((string) ($query['source'] ?? ''))),
            'category' => trim((string) ($query['category'] ?? '')),
            'status'   => strtolower(trim((string) ($query['status'] ?? ''))),
            'search'   => trim((string) ($query['search'] ?? '')),
            'mine'     => !empty($query['mine']),
        ];

        if ($filters['type'] !== '' && $filters['type'] !== 'all' && !in_array($filters['type'], LostFound::VALID_TYPES, true)) {
            return $this->error('Invalid type filter.', 422);
        }
        if ($filters['status'] !== '' && $filters['status'] !== 'all' && !in_array($filters['status'], LostFound::VALID_ITEM_STATUSES, true)) {
            return $this->error('Invalid status filter.', 422);
        }

        $items = LostFound::listItems($this->pdo, $filters, $user);
        return $this->json([
            'success' => true,
            'items'   => $items,
            'total'   => count($items),
        ]);
    }

    public function createItem(array $input, array $files, array $user): array {
        $privileged = LostFound::isStaffOrManager($user['role'] ?? '');
        $reqSource  = strtolower(trim((string) ($input['source'] ?? 'report')));
        $source     = ($privileged && $reqSource === 'inventory') ? 'inventory' : 'report';

        $validation = LostFound::validateItemPayload($input, $privileged);
        if (!empty($validation['errors'])) {
            return $this->validationError($validation['errors'], 422);
        }

        $normalized = array_merge(
            normalizeUploadedFiles($files['images'] ?? null),
            normalizeUploadedFiles($files['photo'] ?? null)
        );
        $photoUrls = [];
        try {
            $photoUrls = storeUploadedImages($normalized, 'lost-found', 3);
        } catch (InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 422);
        }

        $isManagerOrAdmin = in_array($user['role'] ?? '', ['lost-found-manager', 'admin'], true);
        $initialStatus    = ($isManagerOrAdmin && $source === 'inventory') ? 'approved' : 'pending';

        $payload           = $validation['data'];
        $payload['source'] = $source;
        $payload['status'] = $initialStatus;

        try {
            $item = LostFound::createItem($this->pdo, (int) $user['id'], $payload, $photoUrls);
        } catch (Throwable $e) {
            deleteStoredImages($photoUrls);
            throw $e;
        }

        return $this->json([
            'success' => true,
            'message' => $initialStatus === 'approved'
                ? 'Inventory item added.'
                : ($source === 'inventory'
                    ? 'Item saved and sent to the manager for approval.'
                    : 'Report submitted and pending staff verification.'),
            'item'    => $item,
        ], 201);
    }

    public function updateItem(int $itemId, array $input): array {
        $validation = LostFound::validateItemPayload($input, true);
        if (!empty($validation['errors'])) {
            return $this->validationError($validation['errors'], 422);
        }

        $item = LostFound::updateItem($this->pdo, $itemId, $validation['data']);
        if (!$item) {
            return $this->error('Item not found.', 404);
        }

        return $this->json([
            'success' => true,
            'message' => 'Inventory item updated.',
            'item'    => $item,
        ]);
    }

    public function deleteItem(int $itemId, array $user): array {
        $existing = LostFound::findItem($this->pdo, $itemId);
        if (!$existing) {
            return $this->error('Item not found.', 404);
        }

        $privileged = LostFound::isStaffOrManager($user['role'] ?? '');
        if (!$privileged) {
            if ((int) $existing['submittedBy'] !== (int) $user['id'] || $existing['status'] !== 'pending') {
                return $this->error('Access denied.', 403);
            }
        }

        $photoUrls = LostFound::deleteItem($this->pdo, $itemId);
        deleteStoredImages($photoUrls);

        return $this->json(['success' => true, 'message' => 'Item removed successfully.']);
    }

    public function moderateItem(string $idParam, string $rawAct, int $moderatorId): array {
        $statusMap = [
            'approve'  => 'approved',
            'approved' => 'approved',
            'reject'   => 'rejected',
            'rejected' => 'rejected',
        ];
        $targetStatus = $statusMap[strtolower(trim($rawAct))] ?? null;

        if ($idParam === '' || !ctype_digit($idParam)) {
            return $this->error('Valid item ID is required.', 400);
        }
        if ($targetStatus === null) {
            return $this->error('Status must be approved or rejected.', 422);
        }

        $item = LostFound::moderateItem($this->pdo, (int) $idParam, $targetStatus, $moderatorId);
        if (!$item) {
            return $this->error('Item not found.', 404);
        }

        return $this->json([
            'success' => true,
            'message' => $targetStatus === 'approved' ? 'Item approved.' : 'Item rejected.',
            'item'    => $item,
        ]);
    }

    public function listClaims(array $query, array $user): array {
        $filters = [
            'status'  => strtolower(trim((string) ($query['status'] ?? ''))),
            'item_id' => trim((string) ($query['item_id'] ?? '')),
        ];
        if ($filters['status'] !== '' && $filters['status'] !== 'all' && !in_array($filters['status'], LostFound::VALID_CLAIM_STATUSES, true)) {
            return $this->error('Invalid claim status filter.', 422);
        }
        $claims = LostFound::listClaims($this->pdo, $filters, $user);
        return $this->json(['success' => true, 'claims' => $claims, 'total' => count($claims)]);
    }

    public function createClaim(array $input, array $user): array {
        $rawItemId     = trim((string) ($input['itemId'] ?? $input['item_id'] ?? ''));
        $studentId     = normalizeStudentId((string) ($input['studentId'] ?? $input['student_id'] ?? $user['student_id'] ?? ''));
        $location      = trim((string) ($input['location'] ?? $input['lost_location'] ?? ''));
        $uniqueDetails = trim((string) ($input['uniqueDetails'] ?? $input['proof'] ?? ''));
        $answerOne     = trim((string) ($input['answerOne'] ?? $input['answer_one'] ?? ''));
        $answerTwo     = trim((string) ($input['answerTwo'] ?? $input['answer_two'] ?? ''));

        $errors = [];
        if ($rawItemId === '' || !ctype_digit($rawItemId)) {
            $errors['itemId'] = 'Please select a valid found item.';
        }
        if (!preg_match('/^\d{4}-\d{5}$/', $studentId)) {
            $errors['studentId'] = 'Student ID must be in the format YYYY-00001 or YYYY/00001.';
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
            return $this->validationError($errors, 422);
        }

        $claim = LostFound::createClaim($this->pdo, (int) $user['id'], [
            'itemId'        => (int) $rawItemId,
            'studentId'     => $studentId,
            'location'      => $location,
            'uniqueDetails' => $uniqueDetails,
            'answerOne'     => $answerOne,
            'answerTwo'     => $answerTwo,
        ]);

        return $this->json([
            'success' => true,
            'message' => 'Claim submitted for verification.',
            'claim'   => $claim,
        ], 201);
    }

    public function handleClaimDecision(string $idParam, string $rawAct, array $input, array $user): array {
        if ($idParam === '' || !ctype_digit($idParam)) {
            return $this->error('Valid claim ID is required.', 400);
        }

        $act = strtolower(trim($rawAct));
        if ($act === 'collect' || $act === 'collected') {
            if (!in_array($user['role'] ?? '', ['lost-found-staff', 'lost-found-manager', 'admin'], true)) {
                return $this->error('Access denied.', 403);
            }
            $studentId  = normalizeStudentId((string) ($input['studentId'] ?? $input['student_id'] ?? ''));
            $pickupCode = trim((string) ($input['pickupCode'] ?? $input['pickup_code'] ?? ''));
            if ($studentId === '' || $pickupCode === '') {
                return $this->error('Student ID and pickup code are required.', 422);
            }
            $claim = LostFound::collectClaim($this->pdo, (int) $idParam, $studentId, $pickupCode, (int) $user['id']);
            return $this->json([
                'success' => true,
                'message' => 'Item marked as collected.',
                'claim'   => $claim,
            ]);
        }

        $decisionMap = [
            'approve'  => 'approved',
            'approved' => 'approved',
            'reject'   => 'rejected',
            'rejected' => 'rejected',
        ];
        $decision = $decisionMap[$act] ?? null;
        if ($decision === null) {
            return $this->error('Action must be approve, reject, or collect.', 422);
        }
        if (!in_array($user['role'] ?? '', ['lost-found-manager', 'admin'], true)) {
            return $this->error('Access denied.', 403);
        }

        $claim = LostFound::reviewClaim($this->pdo, (int) $idParam, $decision, (int) $user['id']);
        return $this->json([
            'success' => true,
            'message' => $decision === 'approved'
                ? 'Claim approved and pickup code issued.'
                : 'Claim rejected.',
            'claim'   => $claim,
        ]);
    }
}
