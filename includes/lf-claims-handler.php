<?php
/**
 * Lost & Found Claims Handler — Thin HTTP entrypoint delegating to LostFoundController
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../controllers/ControllerFactory.php';

header('Content-Type: application/json');

$user   = requireApiAuth();
$pdo    = Database::get();
/** @var LostFoundController $ctrl */
$ctrl   = ControllerFactory::make('lost-found', $pdo);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    switch ($method) {
        case 'GET':
            BaseController::emit($ctrl->listClaims($_GET, $user));
            break;

        case 'POST':
            requireApiRole(['student']);
            BaseController::emit($ctrl->createClaim(LostFound::readRequestInput(), $user));
            break;

        case 'PUT':
        case 'PATCH':
            $input   = LostFound::readRequestInput();
            $idParam = trim((string) ($input['id'] ?? $_GET['id'] ?? ''));
            $rawAct  = (string) ($input['action'] ?? $input['status'] ?? '');
            BaseController::emit($ctrl->handleClaimDecision($idParam, $rawAct, $input, $user));
            break;

        default:
            BaseController::emit($ctrl->methodNotAllowed());
    }
} catch (InvalidArgumentException $e) {
    BaseController::emit(['status' => 422, 'body' => ['success' => false, 'error' => $e->getMessage()]]);
} catch (RuntimeException $e) {
    $code = $e->getCode();
    BaseController::emit([
        'status' => ($code >= 400 && $code < 600) ? $code : 400,
        'body'   => ['success' => false, 'error' => $e->getMessage()],
    ]);
} catch (Throwable $e) {
    BaseController::emit(['status' => 500, 'body' => ['success' => false, 'error' => 'Could not process claim request.']]);
}
