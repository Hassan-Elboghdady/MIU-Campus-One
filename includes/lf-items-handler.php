<?php
/**
 * Lost & Found Items Handler — Thin HTTP entrypoint delegating to LostFoundController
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
            BaseController::emit($ctrl->listItems($_GET, $user));
            break;

        case 'POST':
            requireApiRole(['student', 'lost-found-staff', 'lost-found-manager', 'admin']);
            BaseController::emit($ctrl->createItem(LostFound::readRequestInput(), $_FILES, $user));
            break;

        case 'PUT':
        case 'PATCH':
            requireApiRole(['lost-found-staff', 'lost-found-manager', 'admin']);
            $input   = LostFound::readRequestInput();
            $idParam = trim((string) ($input['id'] ?? $_GET['id'] ?? ''));
            if ($idParam === '' || !ctype_digit($idParam)) {
                BaseController::emit(['status' => 400, 'body' => ['success' => false, 'error' => 'Valid item ID is required.']]);
                exit;
            }
            BaseController::emit($ctrl->updateItem((int) $idParam, $input));
            break;

        case 'DELETE':
            $input   = LostFound::readRequestInput();
            $idParam = trim((string) ($_GET['id'] ?? $input['id'] ?? ''));
            if ($idParam === '' || !ctype_digit($idParam)) {
                BaseController::emit(['status' => 400, 'body' => ['success' => false, 'error' => 'Valid item ID is required.']]);
                exit;
            }
            BaseController::emit($ctrl->deleteItem((int) $idParam, $user));
            break;

        default:
            BaseController::emit($ctrl->methodNotAllowed());
    }
} catch (RuntimeException $e) {
    $code = $e->getCode();
    BaseController::emit([
        'status' => ($code >= 400 && $code < 600) ? $code : 400,
        'body'   => ['success' => false, 'error' => $e->getMessage()],
    ]);
} catch (Throwable $e) {
    BaseController::emit([
        'status' => 500,
        'body'   => ['success' => false, 'error' => 'Could not process Lost & Found item request.'],
    ]);
}
