<?php
/**
 * LostFound Model — Database queries, validation helpers, moderation,
 * claims, and transactional pickup code workflows for lf_items, lf_item_photos,
 * and lf_claims.
 */
require_once __DIR__ . '/BaseModel.php';

class LostFound extends BaseModel {
    private string $itemCode = '';
    private string $type = 'lost';
    private string $category = 'other';
    private string $title = '';
    private string $status = 'open';
    private string $location = '';

    public function hydrate(array $data): static {
        parent::hydrate($data);
        if (isset($data['item_code'])) $this->itemCode = (string) $data['item_code'];
        if (isset($data['type']))      $this->type     = (string) $data['type'];
        if (isset($data['category']))  $this->category = self::resolveCategory((string) $data['category']);
        if (isset($data['title']))     $this->title    = (string) $data['title'];
        if (isset($data['status']))    $this->status   = (string) $data['status'];
        if (isset($data['location']))  $this->location = (string) $data['location'];
        return $this;
    }

    public function getItemCode(): string { return $this->itemCode; }
    public function getType(): string { return $this->type; }
    public function getCategory(): string { return $this->category; }
    public function getTitle(): string { return $this->title; }
    public function getStatus(): string { return $this->status; }
    public function getLocation(): string { return $this->location; }

    public function getCategoryLabel(): string {
        return self::categoryLabel($this->category);
    }

    public function toArray(): array {
        return [
            'id'        => $this->id,
            'item_code' => $this->itemCode,
            'type'      => $this->type,
            'category'  => $this->category,
            'title'     => $this->title,
            'status'    => $this->status,
            'location'  => $this->location,
        ];
    }
    public const VALID_TYPES = ['lost', 'found'];
    public const VALID_SOURCES = ['report', 'inventory'];
    public const VALID_ITEM_STATUSES = [
        'pending', 'approved', 'rejected', 'claimed', 'handed_over', 'expired',
    ];
    public const VALID_CLAIM_STATUSES = [
        'pending', 'approved', 'rejected', 'collected',
    ];
    public const VALID_CATEGORIES = [
        'electronics', 'clothing', 'documents', 'keys',
        'bags', 'accessories', 'books', 'phone',
        'wallet', 'id_card', 'bag', 'laptop', 'clothes', 'other',
    ];

    private const CATEGORY_ALIASES = [
        'phone'       => 'phone',
        'phones'      => 'phone',
        'mobile'      => 'phone',
        'wallet'      => 'wallet',
        'wallets'     => 'wallet',
        'id card'     => 'id_card',
        'id_card'     => 'id_card',
        'id'          => 'id_card',
        'card'        => 'id_card',
        'keys'        => 'keys',
        'key'         => 'keys',
        'bag'         => 'bag',
        'bags'        => 'bags',
        'backpack'    => 'bag',
        'laptop'      => 'laptop',
        'laptops'     => 'laptop',
        'clothes'     => 'clothes',
        'clothing'    => 'clothing',
        'electronics' => 'electronics',
        'electronic'  => 'electronics',
        'documents'   => 'documents',
        'document'    => 'documents',
        'accessories' => 'accessories',
        'accessory'   => 'accessories',
        'watch'       => 'accessories',
        'glasses'     => 'accessories',
        'books'       => 'books',
        'book'        => 'books',
        'other'       => 'other',
    ];

    private const CATEGORY_LABELS = [
        'phone'       => 'Phone',
        'wallet'      => 'Wallet',
        'id_card'     => 'ID card',
        'keys'        => 'Keys',
        'bag'         => 'Bag',
        'bags'        => 'Bag',
        'laptop'      => 'Laptop',
        'clothes'     => 'Clothes',
        'clothing'    => 'Clothes',
        'electronics' => 'Electronics',
        'documents'   => 'Documents',
        'accessories' => 'Accessories',
        'books'       => 'Books',
        'other'       => 'Other',
    ];

    public static function categoryLabel(string $category): string {
        $key = strtolower(trim($category));
        return self::CATEGORY_LABELS[$key] ?? ucfirst($key);
    }

    public static function resolveCategory(string $rawCategory, bool $allowFallbackOther = false): ?string {
        $key = strtolower(trim(preg_replace('/\s+/', ' ', $rawCategory)));
        if ($key === '') {
            return null;
        }
        if (isset(self::CATEGORY_ALIASES[$key])) {
            return self::CATEGORY_ALIASES[$key];
        }
        return $allowFallbackOther ? 'other' : null;
    }

    public static function generatePickupCode(int $length = 6): string {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $maxIndex = strlen($alphabet) - 1;
        $code     = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= $alphabet[random_int(0, $maxIndex)];
        }
        return $code;
    }

    /**
     * Fetch photos grouped by item_id.
     *
     * @param int[] $itemIds
     * @return array<int, string[]>
     */
    private static function getPhotosByItemIds(PDO $pdo, array $itemIds): array {
        if (empty($itemIds)) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($itemIds), '?'));
        $stmt = $pdo->prepare("SELECT item_id, url FROM lf_item_photos WHERE item_id IN ({$placeholders}) ORDER BY id ASC");
        $stmt->execute(array_values($itemIds));

        $grouped = [];
        foreach ($stmt->fetchAll() as $row) {
            $grouped[(int) $row['item_id']][] = $row['url'];
        }
        return $grouped;
    }

    private static function formatItem(array $row, array $photos): array {
        $date = $row['event_date'] ?: substr((string) $row['created_at'], 0, 10);
        return [
            'id'               => (int) $row['id'],
            'submittedBy'      => (int) $row['submitted_by'],
            'submitterName'    => $row['submitter_name'] ?? 'Unknown',
            'submitterEmail'   => $row['submitter_email'] ?? '',
            'submitterRole'    => $row['submitter_role'] ?? 'student',
            'type'             => $row['item_type'],
            'source'           => $row['source'] ?? 'report',
            'title'            => $row['title'],
            'name'             => $row['title'],
            'description'      => $row['description'],
            'details'          => $row['description'],
            'category'         => $row['category'],
            'categoryLabel'    => self::categoryLabel((string) $row['category']),
            'color'            => $row['color'] ?? '',
            'building'         => $row['building'],
            'location'         => $row['building'],
            'floorNumber'      => $row['floor_number'] ?? '',
            'roomNumber'       => $row['room_number'] ?? '',
            'date'             => $date,
            'eventDate'        => $row['event_date'],
            'handedToSecurity' => (bool) $row['handed_to_security'],
            'status'           => $row['status'],
            'moderatedBy'      => $row['moderated_by'] !== null ? (int) $row['moderated_by'] : null,
            'moderatorName'    => $row['moderator_name'] ?? null,
            'moderatedAt'      => $row['moderated_at'],
            'photos'           => $photos,
            'createdAt'        => $row['created_at'],
            'updatedAt'        => $row['updated_at'],
        ];
    }

    private static function formatClaim(array $row): array {
        return [
            'id'            => (int) $row['id'],
            'itemId'        => (int) $row['item_id'],
            'itemName'      => $row['item_title'] ?? 'Inventory item',
            'itemType'      => $row['item_type'] ?? 'found',
            'itemCategory'  => self::categoryLabel((string) ($row['item_category'] ?? 'other')),
            'itemLocation'  => $row['item_building'] ?? 'Lost & Found room',
            'itemStatus'    => $row['item_status'] ?? 'pending',
            'claimantId'    => (int) $row['claimant_id'],
            'studentName'   => $row['claimant_name'] ?? 'Unknown student',
            'studentEmail'  => $row['claimant_email'] ?? '',
            'studentId'     => $row['student_id_number'] ?: ($row['claimant_student_id'] ?? ''),
            'location'      => $row['lost_location'] ?? '',
            'uniqueDetails' => $row['proof'],
            'proof'         => $row['proof'],
            'answerOne'     => $row['answer_one'] ?? '',
            'answerTwo'     => $row['answer_two'] ?? '',
            'answers'       => [$row['answer_one'] ?? '', $row['answer_two'] ?? ''],
            'status'        => $row['status'],
            'pickupCode'    => $row['pickup_code'],
            'codeExpiresAt' => $row['code_expires_at'],
            'reviewedBy'    => $row['reviewed_by'] !== null ? (int) $row['reviewed_by'] : null,
            'reviewerName'  => $row['reviewer_name'] ?? null,
            'reviewedAt'    => $row['reviewed_at'],
            'collectedBy'   => $row['collected_by'] !== null ? (int) $row['collected_by'] : null,
            'collectorName' => $row['collector_name'] ?? null,
            'collectedAt'   => $row['collected_at'],
            'createdAt'     => $row['created_at'],
        ];
    }

    public static function readRequestInput(): array {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (stripos($contentType, 'application/json') !== false) {
            return json_decode(file_get_contents('php://input'), true) ?? [];
        }
        $raw = file_get_contents('php://input');
        if ($raw !== '' && $raw !== false) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return $_POST;
    }

    /**
     * Validate and normalize item payload shared across POST and PUT requests.
     *
     * @return array{data?: array<string, mixed>, errors?: array<string, string>}
     */
    public static function validateItemPayload(array $input, bool $allowFallbackCategory = false): array {
        $title       = trim((string) ($input['title'] ?? $input['itemName'] ?? $input['name'] ?? ''));
        $type        = strtolower(trim((string) ($input['type'] ?? $input['item_type'] ?? 'lost')));
        $rawCategory = (string) ($input['category'] ?? '');
        $color       = trim((string) ($input['color'] ?? ''));
        $building    = trim((string) ($input['building'] ?? $input['location'] ?? ''));
        $floor       = trim((string) ($input['floor'] ?? $input['floor_number'] ?? ''));
        $room        = trim((string) ($input['room'] ?? $input['room_number'] ?? ''));
        $eventDate   = trim((string) ($input['date'] ?? $input['event_date'] ?? ''));
        $description = trim((string) ($input['description'] ?? $input['details'] ?? ''));
        $rawSec      = $input['security'] ?? $input['handedToSecurity'] ?? $input['handed_to_security'] ?? false;
        $handedToSec = in_array($rawSec, [true, 1, '1', 'yes', 'true', 'on'], true);

        $errors = [];
        if ($title === '') {
            $errors['title'] = 'Item name is required.';
        } elseif (mb_strlen($title) > 200) {
            $errors['title'] = 'Item name must be 200 characters or fewer.';
        }

        if (!in_array($type, self::VALID_TYPES, true)) {
            $errors['type'] = 'Item type must be lost or found.';
        }

        $category = self::resolveCategory($rawCategory, $allowFallbackCategory);
        if ($category === null) {
            $errors['category'] = 'Please select a valid category.';
        }

        if ($color !== '' && mb_strlen($color) > 60) {
            $errors['color'] = 'Color must be 60 characters or fewer.';
        }

        if ($building === '') {
            $errors['building'] = 'Building or location is required.';
        } elseif (mb_strlen($building) > 100) {
            $errors['building'] = 'Building or location must be 100 characters or fewer.';
        }

        if ($floor !== '' && mb_strlen($floor) > 10) {
            $errors['floor'] = 'Floor number must be 10 characters or fewer.';
        }

        if ($room !== '' && mb_strlen($room) > 20) {
            $errors['room'] = 'Room number must be 20 characters or fewer.';
        }

        if ($eventDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $eventDate)) {
            $errors['date'] = 'Date must be in YYYY-MM-DD format.';
        }

        if (mb_strlen($description) > 2000) {
            $errors['description'] = 'Description must be 2000 characters or fewer.';
        }

        if (!empty($errors)) {
            return ['errors' => $errors];
        }

        return [
            'data' => [
                'title'            => $title,
                'type'             => $type,
                'category'         => $category,
                'color'            => $color,
                'building'         => $building,
                'floor'            => $floor,
                'room'             => $room,
                'eventDate'        => $eventDate,
                'description'      => $description,
                'handedToSecurity' => $handedToSec,
            ],
        ];
    }

    public static function isStaffOrManager(string $role): bool {
        return in_array($role, ['lost-found-staff', 'lost-found-manager', 'admin'], true);
    }

    public static function listItems(PDO $pdo, array $filters, array $user): array {
        $where  = [];
        $params = [];
        $privileged = self::isStaffOrManager($user['role'] ?? '');

        if (!$privileged) {
            if (!empty($filters['mine'])) {
                $where[]  = 'i.submitted_by = ?';
                $params[] = (int) $user['id'];
            } else {
                $where[] = "i.status = 'approved'";
            }
        } elseif (!empty($filters['status']) && $filters['status'] !== 'all') {
            $where[]  = 'i.status = ?';
            $params[] = $filters['status'];
        }

        if (!empty($filters['type']) && $filters['type'] !== 'all') {
            $where[]  = 'i.item_type = ?';
            $params[] = $filters['type'];
        }

        if (!empty($filters['source']) && $filters['source'] !== 'all') {
            $where[]  = 'i.source = ?';
            $params[] = $filters['source'];
        }

        if (!empty($filters['category']) && $filters['category'] !== 'all') {
            $cat = self::resolveCategory((string) $filters['category']);
            if ($cat !== null) {
                $where[]  = 'i.category = ?';
                $params[] = $cat;
            }
        }

        if (!empty($filters['search'])) {
            $term     = '%' . $filters['search'] . '%';
            $where[]  = '(i.title ILIKE ? OR i.description ILIKE ? OR i.building ILIKE ? OR i.color ILIKE ?)';
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        $sql = "
            SELECT i.*,
                   u.name AS submitter_name,
                   u.email AS submitter_email,
                   u.role AS submitter_role,
                   m.name AS moderator_name
              FROM lf_items i
              JOIN users u ON u.id = i.submitted_by
              LEFT JOIN users m ON m.id = i.moderated_by
        ";
        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY i.created_at DESC, i.id DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $ids = array_map(fn($r) => (int) $r['id'], $rows);
        $photosByItem = self::getPhotosByItemIds($pdo, $ids);

        return array_map(
            fn($row) => self::formatItem($row, $photosByItem[(int) $row['id']] ?? []),
            $rows
        );
    }

    public static function findItem(PDO $pdo, int $id): ?array {
        $stmt = $pdo->prepare("
            SELECT i.*,
                   u.name AS submitter_name,
                   u.email AS submitter_email,
                   u.role AS submitter_role,
                   m.name AS moderator_name
              FROM lf_items i
              JOIN users u ON u.id = i.submitted_by
              LEFT JOIN users m ON m.id = i.moderated_by
             WHERE i.id = ?
        ");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $photosByItem = self::getPhotosByItemIds($pdo, [$id]);
        return self::formatItem($row, $photosByItem[$id] ?? []);
    }

    public static function createItem(PDO $pdo, int $userId, array $data, array $photoUrls = []): array {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("
                INSERT INTO lf_items (
                    submitted_by, item_type, source, title, description, category, color,
                    building, floor_number, room_number, event_date, handed_to_security,
                    status, moderated_by, moderated_at
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?,
                    ?, ?, ?
                )
                RETURNING id
            ");

            $isPreApproved = ($data['status'] ?? 'pending') === 'approved';
            $stmt->execute([
                $userId,
                $data['type'],
                $data['source'],
                $data['title'],
                $data['description'],
                $data['category'],
                $data['color'] !== '' ? $data['color'] : null,
                $data['building'],
                $data['floor'] !== '' ? $data['floor'] : null,
                $data['room'] !== '' ? $data['room'] : null,
                $data['eventDate'] !== '' ? $data['eventDate'] : null,
                !empty($data['handedToSecurity']) ? 'true' : 'false',
                $data['status'] ?? 'pending',
                $isPreApproved ? $userId : null,
                $isPreApproved ? date('Y-m-d H:i:s') : null,
            ]);

            $itemId = (int) $stmt->fetchColumn();

            if (!empty($photoUrls)) {
                $photoStmt = $pdo->prepare("INSERT INTO lf_item_photos (item_id, url) VALUES (?, ?)");
                foreach ($photoUrls as $url) {
                    $photoStmt->execute([$itemId, $url]);
                }
            }

            $pdo->commit();
            return self::findItem($pdo, $itemId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function updateItem(PDO $pdo, int $itemId, array $data): ?array {
        $existing = self::findItem($pdo, $itemId);
        if (!$existing) {
            return null;
        }

        $stmt = $pdo->prepare("
            UPDATE lf_items
               SET item_type = ?,
                   title = ?,
                   description = ?,
                   category = ?,
                   color = ?,
                   building = ?,
                   floor_number = ?,
                   room_number = ?,
                   event_date = ?,
                   handed_to_security = ?,
                   updated_at = NOW()
             WHERE id = ?
        ");
        $stmt->execute([
            $data['type'],
            $data['title'],
            $data['description'],
            $data['category'],
            $data['color'] !== '' ? $data['color'] : null,
            $data['building'],
            $data['floor'] !== '' ? $data['floor'] : null,
            $data['room'] !== '' ? $data['room'] : null,
            $data['eventDate'] !== '' ? $data['eventDate'] : null,
            !empty($data['handedToSecurity']) ? 'true' : 'false',
            $itemId,
        ]);

        return self::findItem($pdo, $itemId);
    }

    public static function moderateItem(PDO $pdo, int $itemId, string $status, int $moderatorId): array {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT id, title, submitted_by, status FROM lf_items WHERE id = ? FOR UPDATE");
            $stmt->execute([$itemId]);
            $row = $stmt->fetch();
            if (!$row) {
                throw new RuntimeException('Item not found.', 404);
            }
            if ($row['status'] === 'handed_over') {
                throw new InvalidArgumentException('Cannot moderate an item that has already been handed over.');
            }

            $upd = $pdo->prepare("
                UPDATE lf_items
                   SET status = ?,
                       moderated_by = ?,
                       moderated_at = NOW(),
                       updated_at = NOW()
                 WHERE id = ?
            ");
            $upd->execute([$status, $moderatorId, $itemId]);

            if ($status === 'rejected') {
                // Reject any pending claims if item is marked not verified / rejected
                $pdo->prepare("
                    UPDATE lf_claims
                       SET status = 'rejected',
                           reviewed_by = ?,
                           reviewed_at = NOW()
                     WHERE item_id = ? AND status = 'pending'
                ")->execute([$moderatorId, $itemId]);
            }

            if ((int) $row['submitted_by'] !== $moderatorId) {
                $notifTitle = $status === 'approved' ? 'Lost & Found item approved' : 'Lost & Found item rejected';
                $notifMsg   = $status === 'approved'
                    ? "Your Lost & Found listing \"{$row['title']}\" has been approved and is now visible."
                    : "Your Lost & Found listing \"{$row['title']}\" was not approved.";
                $pdo->prepare("
                    INSERT INTO notifications (user_id, title, message, type, link)
                    VALUES (?, ?, ?, ?, ?)
                ")->execute([
                    (int) $row['submitted_by'],
                    $notifTitle,
                    $notifMsg,
                    $status === 'approved' ? 'lf_item_approved' : 'lf_item_rejected',
                    '/views/lost-and-found.php',
                ]);
            }

            $pdo->commit();
            return self::findItem($pdo, $itemId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function deleteItem(PDO $pdo, int $itemId): array {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT id, status FROM lf_items WHERE id = ? FOR UPDATE");
            $stmt->execute([$itemId]);
            $row = $stmt->fetch();
            if (!$row) {
                throw new RuntimeException('Item not found.', 404);
            }

            $photoStmt = $pdo->prepare("SELECT url FROM lf_item_photos WHERE item_id = ?");
            $photoStmt->execute([$itemId]);
            $photoUrls = $photoStmt->fetchAll(PDO::FETCH_COLUMN);

            $pdo->prepare("DELETE FROM lf_claims WHERE item_id = ?")->execute([$itemId]);
            $pdo->prepare("DELETE FROM lf_items WHERE id = ?")->execute([$itemId]);

            $pdo->commit();
            return $photoUrls;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function listClaims(PDO $pdo, array $filters, array $user): array {
        $where  = [];
        $params = [];

        if (!self::isStaffOrManager($user['role'] ?? '')) {
            $where[]  = 'c.claimant_id = ?';
            $params[] = (int) $user['id'];
        }

        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $where[]  = 'c.status = ?';
            $params[] = $filters['status'];
        }

        if (!empty($filters['item_id']) && ctype_digit((string) $filters['item_id'])) {
            $where[]  = 'c.item_id = ?';
            $params[] = (int) $filters['item_id'];
        }

        $sql = "
            SELECT c.*,
                   i.title AS item_title,
                   i.item_type,
                   i.category AS item_category,
                   i.building AS item_building,
                   i.status AS item_status,
                   u.name AS claimant_name,
                   u.email AS claimant_email,
                   u.student_id AS claimant_student_id,
                   r.name AS reviewer_name,
                   col.name AS collector_name
              FROM lf_claims c
              JOIN lf_items i ON i.id = c.item_id
              JOIN users u ON u.id = c.claimant_id
              LEFT JOIN users r ON r.id = c.reviewed_by
              LEFT JOIN users col ON col.id = c.collected_by
        ";
        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY c.created_at DESC, c.id DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return array_map([self::class, 'formatClaim'], $stmt->fetchAll());
    }

    public static function findClaim(PDO $pdo, int $claimId): ?array {
        $stmt = $pdo->prepare("
            SELECT c.*,
                   i.title AS item_title,
                   i.item_type,
                   i.category AS item_category,
                   i.building AS item_building,
                   i.status AS item_status,
                   u.name AS claimant_name,
                   u.email AS claimant_email,
                   u.student_id AS claimant_student_id,
                   r.name AS reviewer_name,
                   col.name AS collector_name
              FROM lf_claims c
              JOIN lf_items i ON i.id = c.item_id
              JOIN users u ON u.id = c.claimant_id
              LEFT JOIN users r ON r.id = c.reviewed_by
              LEFT JOIN users col ON col.id = c.collected_by
             WHERE c.id = ?
        ");
        $stmt->execute([$claimId]);
        $row = $stmt->fetch();
        return $row ? self::formatClaim($row) : null;
    }

    public static function createClaim(PDO $pdo, int $claimantId, array $data): array {
        $pdo->beginTransaction();
        try {
            $itemStmt = $pdo->prepare("SELECT id, title, item_type, status FROM lf_items WHERE id = ? FOR UPDATE");
            $itemStmt->execute([$data['itemId']]);
            $item = $itemStmt->fetch();

            if (!$item) {
                throw new RuntimeException('Selected item was not found.', 404);
            }
            if ($item['item_type'] !== 'found') {
                throw new InvalidArgumentException('Only found items can be claimed.');
            }
            if ($item['status'] !== 'approved') {
                throw new InvalidArgumentException('This item is not currently available for claiming.');
            }

            $dupStmt = $pdo->prepare("
                SELECT id FROM lf_claims
                 WHERE item_id = ? AND claimant_id = ? AND status IN ('pending', 'approved')
                 LIMIT 1
            ");
            $dupStmt->execute([$data['itemId'], $claimantId]);
            if ($dupStmt->fetch()) {
                throw new InvalidArgumentException('You already have an active claim for this item.');
            }

            $ins = $pdo->prepare("
                INSERT INTO lf_claims (
                    item_id, claimant_id, student_id_number, lost_location,
                    proof, answer_one, answer_two, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
                RETURNING id
            ");
            $ins->execute([
                $data['itemId'],
                $claimantId,
                $data['studentId'],
                $data['location'],
                $data['uniqueDetails'],
                $data['answerOne'],
                $data['answerTwo'],
            ]);

            $claimId = (int) $ins->fetchColumn();
            $pdo->commit();
            return self::findClaim($pdo, $claimId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function reviewClaim(PDO $pdo, int $claimId, string $decision, int $managerId): array {
        $pdo->beginTransaction();
        try {
            $claimStmt = $pdo->prepare("
                SELECT c.id, c.item_id, c.claimant_id, c.status,
                       i.title AS item_title, i.status AS item_status
                  FROM lf_claims c
                  JOIN lf_items i ON i.id = c.item_id
                 WHERE c.id = ?
                 FOR UPDATE OF c, i
            ");
            $claimStmt->execute([$claimId]);
            $claim = $claimStmt->fetch();

            if (!$claim) {
                throw new RuntimeException('Claim not found.', 404);
            }
            if ($claim['status'] !== 'pending') {
                throw new InvalidArgumentException('Only pending claims can be reviewed.');
            }

            if ($decision === 'approved') {
                if ($claim['item_status'] !== 'approved') {
                    throw new InvalidArgumentException('Approval blocked: the item must be approved in inventory and not yet handed over.');
                }

                $pickupCode = self::generatePickupCode(6);
                $expiresAt  = date('Y-m-d H:i:s', time() + 48 * 3600);

                // Approve winning claim & issue 6-char pickup code
                $pdo->prepare("
                    UPDATE lf_claims
                       SET status = 'approved',
                           pickup_code = ?,
                           code_expires_at = ?,
                           reviewed_by = ?,
                           reviewed_at = NOW()
                     WHERE id = ?
                ")->execute([$pickupCode, $expiresAt, $managerId, $claimId]);

                // Mark item as handed_over
                $pdo->prepare("
                    UPDATE lf_items
                       SET status = 'handed_over',
                           updated_at = NOW()
                     WHERE id = ?
                ")->execute([(int) $claim['item_id']]);

                // Fetch competing pending claims before rejecting them so we can notify claimants
                $compStmt = $pdo->prepare("
                    SELECT id, claimant_id FROM lf_claims
                     WHERE item_id = ? AND id <> ? AND status = 'pending'
                ");
                $compStmt->execute([(int) $claim['item_id'], $claimId]);
                $competing = $compStmt->fetchAll();

                // Reject competing claims on the same item
                $pdo->prepare("
                    UPDATE lf_claims
                       SET status = 'rejected',
                           reviewed_by = ?,
                           reviewed_at = NOW()
                     WHERE item_id = ? AND id <> ? AND status = 'pending'
                ")->execute([$managerId, (int) $claim['item_id'], $claimId]);

                $notifStmt = $pdo->prepare("
                    INSERT INTO notifications (user_id, title, message, type, link)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $notifStmt->execute([
                    (int) $claim['claimant_id'],
                    'Claim approved — pickup code issued',
                    "Your claim for \"{$claim['item_title']}\" was approved. Pickup code: {$pickupCode}. Bring your student ID within 48 hours.",
                    'claim_approved',
                    '/views/lost-and-found.php#my-claims',
                ]);

                foreach ($competing as $other) {
                    $notifStmt->execute([
                        (int) $other['claimant_id'],
                        'Claim not approved',
                        "Another claimant was verified for \"{$claim['item_title']}\".",
                        'claim_rejected',
                        '/views/lost-and-found.php#my-claims',
                    ]);
                }
            } else {
                $pdo->prepare("
                    UPDATE lf_claims
                       SET status = 'rejected',
                           reviewed_by = ?,
                           reviewed_at = NOW()
                     WHERE id = ?
                ")->execute([$managerId, $claimId]);

                $pdo->prepare("
                    INSERT INTO notifications (user_id, title, message, type, link)
                    VALUES (?, ?, ?, ?, ?)
                ")->execute([
                    (int) $claim['claimant_id'],
                    'Claim not approved',
                    "Your claim for \"{$claim['item_title']}\" was not approved. Please contact Lost & Found staff for details.",
                    'claim_rejected',
                    '/views/lost-and-found.php#my-claims',
                ]);
            }

            $pdo->commit();
            return self::findClaim($pdo, $claimId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function collectClaim(PDO $pdo, int $claimId, string $studentId, string $pickupCode, int $staffId): array {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("
                SELECT c.*, i.title AS item_title
                  FROM lf_claims c
                  JOIN lf_items i ON i.id = c.item_id
                 WHERE c.id = ?
                 FOR UPDATE OF c
            ");
            $stmt->execute([$claimId]);
            $claim = $stmt->fetch();

            if (!$claim) {
                throw new RuntimeException('Claim not found.', 404);
            }
            if ($claim['status'] !== 'approved') {
                throw new InvalidArgumentException('Only approved claims with a pickup code can be marked collected.');
            }
            if (trim($studentId) !== trim((string) $claim['student_id_number'])) {
                throw new InvalidArgumentException('Student ID does not match.');
            }
            if (strtoupper(trim($pickupCode)) !== strtoupper(trim((string) $claim['pickup_code']))) {
                throw new InvalidArgumentException('Pickup code does not match.');
            }
            if (!empty($claim['code_expires_at']) && strtotime((string) $claim['code_expires_at']) < time()) {
                throw new InvalidArgumentException('This pickup code has expired.');
            }

            $pdo->prepare("
                UPDATE lf_claims
                   SET status = 'collected',
                       collected_by = ?,
                       collected_at = NOW()
                 WHERE id = ?
            ")->execute([$staffId, $claimId]);

            $pdo->prepare("
                UPDATE lf_items
                   SET status = 'handed_over',
                       updated_at = NOW()
                 WHERE id = ?
            ")->execute([(int) $claim['item_id']]);

            $pdo->commit();
            return self::findClaim($pdo, $claimId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
