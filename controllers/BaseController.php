<?php
/**
 * Abstract BaseController — Shared MVC Controller Infrastructure
 *
 * Centralizes PDO dependency injection, same-origin validation (HTTPS-aware),
 * structured HTTP/JSON response envelopes (testable in PHPUnit without exit()),
 * and JSON response emission.
 */

require_once __DIR__ . '/../utils/https.php';

abstract class BaseController {
    protected PDO $pdo;

    public function __construct(?PDO $pdo = null) {
        if ($pdo === null) {
            require_once __DIR__ . '/../config/database.php';
            $pdo = Database::get();
        }
        $this->pdo = $pdo;
    }

    public function getPdo(): PDO {
        return $this->pdo;
    }

    protected function json(array $payload, int $status = 200): array {
        return ['status' => $status, 'body' => $payload];
    }

    protected function error(string $message, int $status = 400, array $extra = []): array {
        return $this->json(array_merge(['success' => false, 'error' => $message], $extra), $status);
    }

    protected function validationError(array $errors, int $status = 422): array {
        $first = reset($errors) ?: 'Validation failed.';
        return $this->json([
            'success' => false,
            'error'   => $first,
            'errors'  => $errors,
        ], $status);
    }

    public function methodNotAllowed(): array {
        return $this->error('Method not allowed.', 405);
    }

    /**
     * Validate same-origin request headers for state-changing endpoints.
     * Supports direct HTTPS as well as TLS reverse proxies via isHttpsRequest().
     */
    public function validateSameOrigin(?array $server = null, string $errorMessage = 'Request must originate from this site.'): ?array {
        $s = $server ?? $_SERVER;
        $origin  = parse_url((string) ($s['HTTP_ORIGIN'] ?? ''));
        $request = parse_url('//' . (string) ($s['HTTP_HOST'] ?? ''));

        if (!is_array($origin) || !is_array($request) || empty($origin['host']) || empty($request['host'])) {
            return $this->error($errorMessage, 403);
        }

        $originPort  = $origin['port'] ?? (($origin['scheme'] ?? '') === 'https' ? 443 : 80);
        $requestPort = $request['port'] ?? (isHttpsRequest($s) ? 443 : 80);

        if (
            strtolower((string) $origin['host']) !== strtolower((string) $request['host'])
            || $originPort !== $requestPort
            || ($s['HTTP_SEC_FETCH_SITE'] ?? '') === 'cross-site'
        ) {
            return $this->error($errorMessage, 403);
        }

        return null;
    }

    /**
     * Send HTTP headers and JSON body for live requests.
     */
    public static function emit(array $response, int $flags = 0): void {
        http_response_code((int) ($response['status'] ?? 200));
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode($response['body'] ?? [], $flags);
    }

    /**
     * Parse JSON request body or fall back to $_POST.
     */
    public static function readJsonOrPost(): array {
        $raw = file_get_contents('php://input');
        if ($raw !== false && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return $_POST;
    }
}
