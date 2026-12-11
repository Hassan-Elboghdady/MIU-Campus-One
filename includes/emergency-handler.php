<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');

function emergencyJson(int $code, array $data): never { http_response_code($code); echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); exit; }
function requireEmergencySameOrigin(): void {
    $origin = parse_url($_SERVER['HTTP_ORIGIN'] ?? '');
    $request = parse_url('//' . ($_SERVER['HTTP_HOST'] ?? ''));
    if (!is_array($origin) || !is_array($request) || empty($origin['host']) || empty($request['host'])) emergencyJson(403, ['success'=>false,'error'=>'Contact changes must come from this site.']);
    $originPort = $origin['port'] ?? (($origin['scheme'] ?? '') === 'https' ? 443 : 80);
    $requestPort = $request['port'] ?? ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 443 : 80);
    if (strtolower($origin['host']) !== strtolower($request['host']) || $originPort !== $requestPort || ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'cross-site') emergencyJson(403, ['success'=>false,'error'=>'Contact changes must come from this site.']);
}
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (in_array($method, ['POST','PUT','DELETE'], true)) requireApiRole(['admin']); else requireApiAuth();
if (in_array($method, ['POST','PUT','DELETE'], true)) requireEmergencySameOrigin();
try {
    $pdo = Database::get();
    if ($method === 'GET') {
        $rows = $pdo->query('SELECT id,name,role,phone,building_id,is_active FROM emergency_contacts WHERE is_active=TRUE ORDER BY name')->fetchAll();
        emergencyJson(200, ['success'=>true,'contacts'=>$rows]);
    }
    if ($method === 'DELETE') {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) emergencyJson(400,['success'=>false,'error'=>'Valid contact ID required.']);
        $stmt=$pdo->prepare('UPDATE emergency_contacts SET is_active=FALSE WHERE id=?'); $stmt->execute([$id]);
        if (!$stmt->rowCount()) emergencyJson(404,['success'=>false,'error'=>'Contact not found.']);
        emergencyJson(200,['success'=>true]);
    }
    if (!in_array($method,['POST','PUT'],true)) emergencyJson(405,['success'=>false,'error'=>'Method not allowed.']);
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 700000) emergencyJson(413,['success'=>false,'error'=>'Contact request is too large.']);
    $data=json_decode(file_get_contents('php://input'),true);
    if (!is_array($data)) emergencyJson(400,['success'=>false,'error'=>'Invalid JSON body.']);
    $nameValue=$data['name']??null; $roleValue=$data['role']??null; $phoneValue=$data['phone']??null;
    if (!is_string($nameValue) || !is_string($roleValue) || !is_string($phoneValue)) emergencyJson(422,['success'=>false,'error'=>'Valid name, role, and phone are required.']);
    $name=trim($nameValue); $role=trim($roleValue); $phone=trim($phoneValue);
    $building=$data['building_id']??null;
    if ($name==='' || $role==='' || $phone==='' || mb_strlen($name)>100 || mb_strlen($role)>100 || mb_strlen($phone)>30 || !preg_match('/^[+0-9() .-]{3,30}$/',$phone)) emergencyJson(422,['success'=>false,'error'=>'Valid name, role, and phone are required.']);
    if ($building!==null && filter_var($building,FILTER_VALIDATE_INT)===false) emergencyJson(422,['success'=>false,'error'=>'Invalid building ID.']);
    if ($method==='POST') {
        $stmt=$pdo->prepare('INSERT INTO emergency_contacts (name,role,phone,building_id,is_active) VALUES (?,?,?,?,TRUE) RETURNING id');
        $stmt->execute([$name,$role,$phone,$building]); emergencyJson(201,['success'=>true,'id'=>$stmt->fetchColumn()]);
    }
    $id=filter_var($data['id']??null,FILTER_VALIDATE_INT); if (!$id) emergencyJson(422,['success'=>false,'error'=>'Valid contact ID required.']);
    $active=filter_var($data['is_active']??true,FILTER_VALIDATE_BOOLEAN);
    $stmt=$pdo->prepare('UPDATE emergency_contacts SET name=?,role=?,phone=?,building_id=?,is_active=? WHERE id=?');
    $stmt->execute([$name,$role,$phone,$building,$active?'true':'false',$id]);
    if (!$stmt->rowCount()) emergencyJson(404,['success'=>false,'error'=>'Contact not found.']);
    emergencyJson(200,['success'=>true]);
} catch (Throwable $e) { error_log('Emergency contacts API error: '.$e->getMessage()); emergencyJson(500,['success'=>false,'error'=>'Could not process emergency contact request.']); }
