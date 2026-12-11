<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

function mapResponse(int $status, array $body): never {
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function requireMapSameOrigin(): void {
    $origin = parse_url($_SERVER['HTTP_ORIGIN'] ?? '');
    $request = parse_url('//' . ($_SERVER['HTTP_HOST'] ?? ''));
    if (!is_array($origin) || !is_array($request) || empty($origin['host']) || empty($request['host'])) {
        mapResponse(403, ['success' => false, 'error' => 'Map changes must come from this site.']);
    }
    $originPort = $origin['port'] ?? (($origin['scheme'] ?? '') === 'https' ? 443 : 80);
    $requestPort = $request['port'] ?? ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 443 : 80);
    if (strtolower($origin['host']) !== strtolower($request['host']) || $originPort !== $requestPort || ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'cross-site') {
        mapResponse(403, ['success' => false, 'error' => 'Map changes must come from this site.']);
    }
}

function mapInput(): array {
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 700000) mapResponse(413, ['success' => false, 'error' => 'Map request is too large.']);
    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)) mapResponse(400, ['success' => false, 'error' => 'Invalid JSON body.']);
    return $data;
}

function normalizedPoint(array $data): array {
    $placed = $data['placed'] ?? false;
    if (!is_bool($placed)) mapResponse(422, ['success' => false, 'error' => 'Placement status must be a boolean.']);
    $x = $data['x'] ?? null;
    $y = $data['y'] ?? null;
    if (!$placed) {
        if ($x !== null || $y !== null) mapResponse(422, ['success' => false, 'error' => 'Unplaced locations must have NULL X and Y coordinates.']);
        return [null, null, false];
    }
    if (!is_numeric($x) || !is_numeric($y) || (float)$x < 0 || (float)$x > 1 || (float)$y < 0 || (float)$y > 1) {
        mapResponse(422, ['success' => false, 'error' => 'Placed locations require X and Y coordinates between 0 and 1.']);
    }
    return [(float)$x, (float)$y, true];
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$type = $_GET['type'] ?? 'location';
$isExit = $type === 'exit';
if (!in_array($type, ['location', 'exit'], true)) mapResponse(400, ['success' => false, 'error' => 'Invalid map record type.']);
$table = $isExit ? 'emergency_exits' : 'campus_map_locations';
$id = $_GET['id'] ?? '';
if (in_array($method, ['POST', 'PUT', 'DELETE'], true)) requireApiRole(['admin']);
else requireApiAuth();
if (in_array($method, ['POST', 'PUT', 'DELETE'], true)) requireMapSameOrigin();

try {
    $pdo = Database::get();
    if ($method === 'GET') {
        $rows = $pdo->query("SELECT * FROM {$table} ORDER BY name")->fetchAll();
        foreach ($rows as &$row) { $row['placed'] = filter_var($row['placed'], FILTER_VALIDATE_BOOLEAN); if ($row['x'] !== null) $row['x'] = (float)$row['x']; if ($row['y'] !== null) $row['y'] = (float)$row['y']; $row['imageData'] = $row['image_data'] ?? ''; unset($row['image_data'], $row['building_id'], $row['updated_at']); }
        mapResponse(200, ['success' => true, ($isExit ? 'exits' : 'locations') => $rows]);
    }
    if ($method === 'DELETE') {
        if (!preg_match('/^[a-zA-Z0-9_-]{1,100}$/', $id)) mapResponse(400, ['success' => false, 'error' => 'Invalid record ID.']);
        $stmt = $pdo->prepare("DELETE FROM {$table} WHERE id = ?"); $stmt->execute([$id]);
        if (!$stmt->rowCount()) mapResponse(404, ['success' => false, 'error' => 'Record not found.']);
        mapResponse(200, ['success' => true]);
    }
    if (!in_array($method, ['POST', 'PUT'], true)) mapResponse(405, ['success' => false, 'error' => 'Method not allowed.']);
    $data = mapInput();
    $id = $data['id'] ?? $id;
    if (!is_string($id) || !preg_match('/^[a-zA-Z0-9_-]{1,100}$/', $id)) mapResponse(422, ['success' => false, 'error' => 'Invalid record ID.']);
    $nameValue = $data['name'] ?? null;
    if (!is_string($nameValue)) mapResponse(422, ['success' => false, 'error' => 'Name is required and must be text.']);
    $name = trim($nameValue);
    if ($name === '' || mb_strlen($name) > 150) mapResponse(422, ['success' => false, 'error' => 'Name is required and must be at most 150 characters.']);
    [$x, $y, $placed] = normalizedPoint($data);
    $descriptionValue = $data['description'] ?? '';
    if (!is_string($descriptionValue)) mapResponse(422, ['success' => false, 'error' => 'Description must be text.']);
    $description = trim($descriptionValue);
    if (mb_strlen($description) > 10000) mapResponse(422, ['success' => false, 'error' => 'Description is too long.']);
    $imageData = $data['imageData'] ?? '';
    if (!is_string($imageData) || strlen($imageData) > 600100) mapResponse(422, ['success' => false, 'error' => 'Map photos must be valid JPEG images smaller than 450 KB after resizing.']);
    $imageBytes = $imageData !== '' && preg_match('#^data:image/jpeg;base64,([A-Za-z0-9+/]+={0,2})$#', $imageData, $imageMatch)
        ? base64_decode($imageMatch[1], true)
        : false;
    $imageInfo = $imageBytes !== false ? @getimagesizefromstring($imageBytes) : false;
    if ($imageData !== '' && ($imageBytes === false || strlen($imageBytes) > 450000 || $imageInfo === false || ($imageInfo['mime'] ?? '') !== 'image/jpeg' || $imageInfo[0] > 1000 || $imageInfo[1] > 1000)) {
        mapResponse(422, ['success' => false, 'error' => 'Map photos must be valid JPEG images no larger than 1000 × 1000 pixels or 450 KB after resizing.']);
    }
    if ($isExit) {
        $labelValue = $data['label'] ?? 'Emergency Exit';
        $zoneValue = $data['zone'] ?? 'Campus Perimeter';
        if (!is_string($labelValue) || !is_string($zoneValue)) mapResponse(422, ['success' => false, 'error' => 'Emergency label and zone must be text.']);
        $label = trim($labelValue);
        $zone = trim($zoneValue);
        $status = $data['status'] ?? 'operational'; $category = $data['category'] ?? 'exit';
        if (mb_strlen($label) > 150 || mb_strlen($zone) > 150) mapResponse(422, ['success' => false, 'error' => 'Emergency label and zone must be at most 150 characters.']);
        if (!in_array($status, ['operational','standby'], true) || !in_array($category, ['exit','ambulance'], true)) mapResponse(422, ['success' => false, 'error' => 'Invalid emergency status or category.']);
        if ($method === 'PUT') {
            $stmt = $pdo->prepare('UPDATE emergency_exits SET name=?,label=?,zone=?,description=?,image_data=?,status=?,category=?,x=?,y=?,placed=?,updated_at=NOW() WHERE id=?');
            $stmt->execute([$name,$label,$zone,$description,$imageData,$status,$category,$x,$y,$placed ? 'true' : 'false',$id]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO emergency_exits (id,name,label,zone,description,image_data,status,category,x,y,placed) VALUES (?,?,?,?,?,?,?,?,?,?,?) ON CONFLICT (id) DO NOTHING');
            $stmt->execute([$id,$name,$label,$zone,$description,$imageData,$status,$category,$x,$y,$placed ? 'true' : 'false']);
        }
    } else {
        $category = $data['category'] ?? '';
        if (!in_array($category, ['building','restaurant','supermarket','facility','entrance'], true)) mapResponse(422, ['success' => false, 'error' => 'Invalid campus location category.']);
        if ($method === 'PUT') {
            $stmt = $pdo->prepare('UPDATE campus_map_locations SET name=?,category=?,description=?,image_data=?,x=?,y=?,placed=?,updated_at=NOW() WHERE id=?');
            $stmt->execute([$name,$category,$description,$imageData,$x,$y,$placed ? 'true' : 'false',$id]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO campus_map_locations (id,name,category,description,image_data,x,y,placed) VALUES (?,?,?,?,?,?,?,?) ON CONFLICT (id) DO NOTHING');
            $stmt->execute([$id,$name,$category,$description,$imageData,$x,$y,$placed ? 'true' : 'false']);
        }
    }
    if ($method === 'POST' && $stmt->rowCount() === 0) mapResponse(409, ['success' => false, 'error' => 'Record already exists; it was not overwritten.']);
    if ($method === 'PUT' && $stmt->rowCount() === 0) mapResponse(404, ['success' => false, 'error' => 'Record not found.']);
    mapResponse($method === 'POST' ? 201 : 200, ['success' => true, 'id' => $id]);
} catch (Throwable $e) {
    error_log('Map API error: ' . $e->getMessage());
    mapResponse(500, ['success' => false, 'error' => 'Could not process map request. Apply the reviewed Sprint 5 migration if the map tables are missing.']);
}
