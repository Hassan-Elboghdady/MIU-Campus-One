<?php
/**
 * Emergency Contacts Handler — Thin HTTP entrypoint delegating to MapController
 */

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/ControllerFactory.php';

header('Content-Type: application/json; charset=utf-8');

$flags  = JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE;
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if (in_array($method, ['POST', 'PUT', 'DELETE'], true)) {
    requireApiRole(['admin']);
} else {
    requireApiAuth();
}

try {
    $pdo = Database::get();
    /** @var MapController $ctrl */
    $ctrl = ControllerFactory::make('map', $pdo);

    if (in_array($method, ['POST', 'PUT', 'DELETE'], true)) {
        if ($originErr = $ctrl->validateSameOrigin($_SERVER, 'Contact changes must come from this site.')) {
            BaseController::emit($originErr, $flags);
            exit;
        }
    }

    if ($method === 'GET') {
        BaseController::emit($ctrl->listEmergencyContacts(), $flags);
        exit;
    }

    if ($method === 'DELETE') {
        BaseController::emit($ctrl->deleteEmergencyContact($_GET['id'] ?? null), $flags);
        exit;
    }

    if (!in_array($method, ['POST', 'PUT'], true)) {
        BaseController::emit($ctrl->methodNotAllowed(), $flags);
        exit;
    }

    if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 700000) {
        BaseController::emit(['status' => 413, 'body' => ['success' => false, 'error' => 'Contact request is too large.']], $flags);
        exit;
    }

    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)) {
        BaseController::emit(['status' => 400, 'body' => ['success' => false, 'error' => 'Invalid JSON body.']], $flags);
        exit;
    }

    BaseController::emit($ctrl->saveEmergencyContact($method, $data), $flags);
} catch (Throwable $e) {
    error_log('Emergency contacts API error: ' . $e->getMessage());
    BaseController::emit([
        'status' => 500,
        'body'   => ['success' => false, 'error' => 'Could not process emergency contact request.'],
    ], $flags);
}
