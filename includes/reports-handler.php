<?php
/**
 * Reports Handler — Thin HTTP entrypoint delegating to ReportController
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../controllers/ControllerFactory.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pdo    = Database::get();
/** @var ReportController $ctrl */
$ctrl = ControllerFactory::make('report', $pdo);

switch ($method) {
    case 'GET':
        $user = requireApiAuth();
        BaseController::emit($ctrl->listReports($_GET, $user));
        break;

    case 'POST':
        $user  = requireApiRole(['student', 'admin']);
        $input = BaseController::readJsonOrPost();
        BaseController::emit($ctrl->createReport($input, $_FILES, $user));
        break;

    case 'DELETE':
        $user    = requireApiRole(['student', 'admin']);
        $input   = json_decode(file_get_contents('php://input'), true) ?? [];
        $idParam = trim((string) ($_GET['id'] ?? $input['id'] ?? ''));
        BaseController::emit($ctrl->deleteReport($idParam, $user));
        break;

    default:
        BaseController::emit($ctrl->methodNotAllowed());
}
