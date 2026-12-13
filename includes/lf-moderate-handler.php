<?php
/**
 * Lost & Found Moderation Handler — Thin HTTP entrypoint delegating to LostFoundController
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../controllers/ControllerFactory.php';

header('Content-Type: application/json');

$user   = requireApiRole(['lost-found-staff', 'lost-found-manager', 'admin']);
$pdo    = Database::get();
/** @var LostFoundController $ctrl */
$ctrl   = ControllerFactory::make('lost-found', $pdo);
$method = $_SERVER['REQUEST_METHOD'] ?? 'PATCH';

if (!in_array($method, ['PATCH', 'PUT', 'POST'], true)) {
    BaseController::emit($ctrl->methodNotAllowed());
    exit;
}

$input   = LostFound::readRequestInput();
$idParam = trim((string) ($input['id'] ?? $_GET['id'] ?? ''));
$rawAct  = (string) ($input['status'] ?? $input['action'] ?? '');

try {
    BaseController::emit($ctrl->moderateItem($idParam, $rawAct, (int) $user['id']));
} catch (InvalidArgumentException $e) {
    BaseController::emit(['status' => 422, 'body' => ['success' => false, 'error' => $e->getMessage()]]);
} catch (RuntimeException $e) {
    $code = $e->getCode();
    BaseController::emit([
        'status' => ($code >= 400 && $code < 600) ? $code : 400,
        'body'   => ['success' => false, 'error' => $e->getMessage()],
    ]);
} catch (Throwable $e) {
    BaseController::emit(['status' => 500, 'body' => ['success' => false, 'error' => 'Could not moderate item.']]);
}
