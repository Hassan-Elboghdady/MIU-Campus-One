<?php
/**
 * MapController — MVC Controller for Campus Map Locations, Emergency Exits & Emergency Contacts
 */

require_once __DIR__ . '/BaseController.php';

class MapController extends BaseController {
    private function normalizePoint(array $data): array {
        $placed = $data['placed'] ?? false;
        if (!is_bool($placed)) {
            return [null, null, false, 'Placement status must be a boolean.'];
        }
        $x = $data['x'] ?? null;
        $y = $data['y'] ?? null;
        if (!$placed) {
            if ($x !== null || $y !== null) {
                return [null, null, false, 'Unplaced locations must have NULL X and Y coordinates.'];
            }
            return [null, null, false, null];
        }
        if (!is_numeric($x) || !is_numeric($y) || (float) $x < 0 || (float) $x > 1 || (float) $y < 0 || (float) $y > 1) {
            return [null, null, false, 'Placed locations require X and Y coordinates between 0 and 1.'];
        }
        return [(float) $x, (float) $y, true, null];
    }

    public function listMapRecords(string $type = 'location'): array {
        if (!in_array($type, ['location', 'exit'], true)) {
            return $this->error('Invalid map record type.', 400);
        }
        $isExit = $type === 'exit';
        $table  = $isExit ? 'emergency_exits' : 'campus_map_locations';

        $rows = $this->pdo->query("SELECT * FROM {$table} ORDER BY name")->fetchAll();
        foreach ($rows as &$row) {
            $row['placed'] = filter_var($row['placed'] ?? false, FILTER_VALIDATE_BOOLEAN);
            if ($row['x'] !== null) {
                $row['x'] = (float) $row['x'];
            }
            if ($row['y'] !== null) {
                $row['y'] = (float) $row['y'];
            }
            $row['imageData'] = $row['image_data'] ?? '';
            unset($row['image_data'], $row['building_id'], $row['updated_at']);
        }

        return $this->json([
            'success'                        => true,
            ($isExit ? 'exits' : 'locations') => $rows,
        ]);
    }

    public function saveMapRecord(string $method, string $type, string $idParam, array $data): array {
        if (!in_array($type, ['location', 'exit'], true)) {
            return $this->error('Invalid map record type.', 400);
        }
        if (!in_array($method, ['POST', 'PUT'], true)) {
            return $this->error('Method not allowed.', 405);
        }

        $isExit = $type === 'exit';
        $id     = $data['id'] ?? $idParam;
        if (!is_string($id) || !preg_match('/^[a-zA-Z0-9_-]{1,100}$/', $id)) {
            return $this->error('Invalid record ID.', 422);
        }

        $nameValue = $data['name'] ?? null;
        if (!is_string($nameValue)) {
            return $this->error('Name is required and must be text.', 422);
        }
        $name = trim($nameValue);
        if ($name === '' || mb_strlen($name) > 150) {
            return $this->error('Name is required and must be at most 150 characters.', 422);
        }

        [$x, $y, $placed, $ptError] = $this->normalizePoint($data);
        if ($ptError !== null) {
            return $this->error($ptError, 422);
        }

        $descriptionValue = $data['description'] ?? '';
        if (!is_string($descriptionValue)) {
            return $this->error('Description must be text.', 422);
        }
        $description = trim($descriptionValue);
        if (mb_strlen($description) > 10000) {
            return $this->error('Description is too long.', 422);
        }

        $imageData = $data['imageData'] ?? '';
        if (!is_string($imageData) || strlen($imageData) > 600100) {
            return $this->error('Map photos must be valid JPEG images smaller than 450 KB after resizing.', 422);
        }
        $imageBytes = $imageData !== '' && preg_match('#^data:image/jpeg;base64,([A-Za-z0-9+/]+={0,2})$#', $imageData, $imageMatch)
            ? base64_decode($imageMatch[1], true)
            : false;
        $imageInfo = $imageBytes !== false ? @getimagesizefromstring($imageBytes) : false;
        if ($imageData !== '' && ($imageBytes === false || strlen($imageBytes) > 450000 || $imageInfo === false || ($imageInfo['mime'] ?? '') !== 'image/jpeg' || $imageInfo[0] > 1000 || $imageInfo[1] > 1000)) {
            return $this->error('Map photos must be valid JPEG images no larger than 1000 × 1000 pixels or 450 KB after resizing.', 422);
        }

        if ($isExit) {
            $labelValue = $data['label'] ?? 'Emergency Exit';
            $zoneValue  = $data['zone'] ?? 'Campus Perimeter';
            if (!is_string($labelValue) || !is_string($zoneValue)) {
                return $this->error('Emergency label and zone must be text.', 422);
            }
            $label    = trim($labelValue);
            $zone     = trim($zoneValue);
            $status   = $data['status'] ?? 'operational';
            $category = $data['category'] ?? 'exit';
            if (mb_strlen($label) > 150 || mb_strlen($zone) > 150) {
                return $this->error('Emergency label and zone must be at most 150 characters.', 422);
            }
            if (!in_array($status, ['operational', 'standby'], true) || !in_array($category, ['exit', 'ambulance'], true)) {
                return $this->error('Invalid emergency status or category.', 422);
            }
            if ($method === 'PUT') {
                $stmt = $this->pdo->prepare('UPDATE emergency_exits SET name=?,label=?,zone=?,description=?,image_data=?,status=?,category=?,x=?,y=?,placed=?,updated_at=NOW() WHERE id=?');
                $stmt->execute([$name, $label, $zone, $description, $imageData, $status, $category, $x, $y, $placed ? 'true' : 'false', $id]);
            } else {
                $stmt = $this->pdo->prepare('INSERT INTO emergency_exits (id,name,label,zone,description,image_data,status,category,x,y,placed) VALUES (?,?,?,?,?,?,?,?,?,?,?) ON CONFLICT (id) DO NOTHING');
                $stmt->execute([$id, $name, $label, $zone, $description, $imageData, $status, $category, $x, $y, $placed ? 'true' : 'false']);
            }
        } else {
            $category = $data['category'] ?? '';
            if (!in_array($category, ['building', 'restaurant', 'supermarket', 'facility', 'entrance'], true)) {
                return $this->error('Invalid campus location category.', 422);
            }
            if ($method === 'PUT') {
                $stmt = $this->pdo->prepare('UPDATE campus_map_locations SET name=?,category=?,description=?,image_data=?,x=?,y=?,placed=?,updated_at=NOW() WHERE id=?');
                $stmt->execute([$name, $category, $description, $imageData, $x, $y, $placed ? 'true' : 'false', $id]);
            } else {
                $stmt = $this->pdo->prepare('INSERT INTO campus_map_locations (id,name,category,description,image_data,x,y,placed) VALUES (?,?,?,?,?,?,?,?) ON CONFLICT (id) DO NOTHING');
                $stmt->execute([$id, $name, $category, $description, $imageData, $x, $y, $placed ? 'true' : 'false']);
            }
        }

        if ($method === 'POST' && $stmt->rowCount() === 0) {
            return $this->error('Record already exists; it was not overwritten.', 409);
        }
        if ($method === 'PUT' && $stmt->rowCount() === 0) {
            return $this->error('Record not found.', 404);
        }
        return $this->json(['success' => true, 'id' => $id], $method === 'POST' ? 201 : 200);
    }

    public function deleteMapRecord(string $type, string $id): array {
        if (!in_array($type, ['location', 'exit'], true)) {
            return $this->error('Invalid map record type.', 400);
        }
        if (!preg_match('/^[a-zA-Z0-9_-]{1,100}$/', $id)) {
            return $this->error('Invalid record ID.', 400);
        }
        $table = $type === 'exit' ? 'emergency_exits' : 'campus_map_locations';
        $stmt  = $this->pdo->prepare("DELETE FROM {$table} WHERE id = ?");
        $stmt->execute([$id]);
        if (!$stmt->rowCount()) {
            return $this->error('Record not found.', 404);
        }
        return $this->json(['success' => true]);
    }

    public function listEmergencyContacts(): array {
        $rows = $this->pdo->query('SELECT id, name, role, phone, building_id, is_active FROM emergency_contacts WHERE is_active = TRUE ORDER BY name')->fetchAll();
        return $this->json(['success' => true, 'contacts' => $rows]);
    }

    public function saveEmergencyContact(string $method, array $data): array {
        if (!in_array($method, ['POST', 'PUT'], true)) {
            return $this->error('Method not allowed.', 405);
        }
        $nameValue  = $data['name'] ?? null;
        $roleValue  = $data['role'] ?? null;
        $phoneValue = $data['phone'] ?? null;
        if (!is_string($nameValue) || !is_string($roleValue) || !is_string($phoneValue)) {
            return $this->error('Valid name, role, and phone are required.', 422);
        }
        $name     = trim($nameValue);
        $role     = trim($roleValue);
        $phone    = trim($phoneValue);
        $building = $data['building_id'] ?? null;

        if ($name === '' || $role === '' || $phone === '' || mb_strlen($name) > 100 || mb_strlen($role) > 100 || mb_strlen($phone) > 30 || !preg_match('/^[+0-9() .-]{3,30}$/', $phone)) {
            return $this->error('Valid name, role, and phone are required.', 422);
        }
        if ($building !== null && filter_var($building, FILTER_VALIDATE_INT) === false) {
            return $this->error('Invalid building ID.', 422);
        }

        if ($method === 'POST') {
            $stmt = $this->pdo->prepare('INSERT INTO emergency_contacts (name, role, phone, building_id, is_active) VALUES (?, ?, ?, ?, TRUE) RETURNING id');
            $stmt->execute([$name, $role, $phone, $building]);
            return $this->json(['success' => true, 'id' => $stmt->fetchColumn()], 201);
        }

        $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) {
            return $this->error('Valid contact ID required.', 422);
        }
        $active = filter_var($data['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $stmt   = $this->pdo->prepare('UPDATE emergency_contacts SET name=?, role=?, phone=?, building_id=?, is_active=? WHERE id=?');
        $stmt->execute([$name, $role, $phone, $building, $active ? 'true' : 'false', $id]);
        if (!$stmt->rowCount()) {
            return $this->error('Contact not found.', 404);
        }
        return $this->json(['success' => true]);
    }

    public function deleteEmergencyContact(mixed $idParam): array {
        $id = filter_var($idParam, FILTER_VALIDATE_INT);
        if (!$id) {
            return $this->error('Valid contact ID required.', 400);
        }
        $stmt = $this->pdo->prepare('UPDATE emergency_contacts SET is_active = FALSE WHERE id = ?');
        $stmt->execute([$id]);
        if (!$stmt->rowCount()) {
            return $this->error('Contact not found.', 404);
        }
        return $this->json(['success' => true]);
    }
}
