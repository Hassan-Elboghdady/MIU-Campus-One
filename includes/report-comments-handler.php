<?php
/**
 * Report Comments Handler — Thin HTTP entrypoint delegating to ReportController
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../controllers/ControllerFactory.php';

header('Content-Type: application/json');

$user   = requireApiAuth();
$pdo    = Database::get();
/** @var ReportController $ctrl */
$ctrl   = ControllerFactory::make('report', $pdo);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

switch ($method) {
    case 'GET':
        $reportIdParam = (string) ($_GET['report_id'] ?? $_GET['reportId'] ?? $_GET['id'] ?? '');
        BaseController::emit($ctrl->listComments($reportIdParam, $user));
        break;

    case 'POST':
        $input         = BaseController::readJsonOrPost();
        $reportIdParam = (string) ($input['report_id'] ?? $input['reportId'] ?? '');
        $message       = (string) ($input['message'] ?? '');
        BaseController::emit($ctrl->addComment($reportIdParam, $message, $user));
        break;

    default:
        BaseController::emit($ctrl->methodNotAllowed());
}
