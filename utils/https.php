<?php
/**
 * HTTPS Detection, Redirect Enforcement & Security Headers Helper
 *
 * Proxy-aware HTTPS helpers supporting direct TLS (HTTPS=on / port 443) and
 * reverse proxies (X-Forwarded-Proto, X-Forwarded-SSL, Cloudflare CF-Visitor).
 * Keeps http://localhost:8000 working out-of-the-box unless FORCE_HTTPS=always.
 */

function campusEnv(string $key, ?array $envOverride = null): string {
    if ($envOverride !== null && array_key_exists($key, $envOverride)) {
        return (string) $envOverride[$key];
    }
    if (isset($_ENV[$key])) {
        return (string) $_ENV[$key];
    }
    $val = getenv($key);
    return $val !== false ? (string) $val : '';
}

function isHttpsRequest(?array $server = null): bool {
    $s = $server ?? $_SERVER;

    $https = strtolower(trim((string) ($s['HTTPS'] ?? '')));
    if ($https !== '' && $https !== 'off') {
        return true;
    }

    if ((int) ($s['SERVER_PORT'] ?? 0) === 443) {
        return true;
    }

    $fwdProto = strtolower(trim((string) ($s['HTTP_X_FORWARDED_PROTO'] ?? '')));
    if ($fwdProto === 'https') {
        return true;
    }

    $fwdSsl = strtolower(trim((string) ($s['HTTP_X_FORWARDED_SSL'] ?? '')));
    if ($fwdSsl === 'on' || $fwdSsl === '1') {
        return true;
    }

    $cfVisitor = (string) ($s['HTTP_CF_VISITOR'] ?? '');
    if ($cfVisitor !== '' && stripos($cfVisitor, '"https"') !== false) {
        return true;
    }

    return strtolower(trim((string) ($s['REQUEST_SCHEME'] ?? ''))) === 'https';
}

function extractRequestHostname(?array $server = null): string {
    $s = $server ?? $_SERVER;
    $rawHost = trim((string) ($s['HTTP_HOST'] ?? $s['SERVER_NAME'] ?? ''));
    if ($rawHost === '') {
        return '';
    }
    if (str_starts_with($rawHost, '[')) {
        $endBracket = strpos($rawHost, ']');
        return $endBracket !== false ? strtolower(substr($rawHost, 1, $endBracket - 1)) : strtolower($rawHost);
    }
    $colon = strpos($rawHost, ':');
    return strtolower($colon !== false ? substr($rawHost, 0, $colon) : $rawHost);
}

function isLocalHostRequest(?array $server = null): bool {
    $host = extractRequestHostname($server);
    if ($host === '') {
        return true;
    }
    if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
        return true;
    }
    return str_ends_with($host, '.local');
}

function buildHttpsRedirectUrl(?array $server = null): ?string {
    $s = $server ?? $_SERVER;
    $host = trim((string) ($s['HTTP_HOST'] ?? ''));
    if ($host === '' || !preg_match('/^[a-zA-Z0-9.\-:\[\]]+$/', $host)) {
        return null;
    }
    $uri = (string) ($s['REQUEST_URI'] ?? '/');
    $uri = str_replace(["\r", "\n"], '', $uri);
    if ($uri === '' || $uri[0] !== '/') {
        $uri = '/' . ltrim($uri, '/');
    }
    return 'https://' . $host . $uri;
}

function shouldEnforceHttps(?array $server = null, ?array $env = null, ?string $sapi = null): bool {
    $runtimeSapi = $sapi ?? PHP_SAPI;
    if ($runtimeSapi === 'cli' || $runtimeSapi === 'phpdbg') {
        return false;
    }
    $s = $server ?? $_SERVER;
    if (isHttpsRequest($s)) {
        return false;
    }

    $force = strtolower(trim(campusEnv('FORCE_HTTPS', $env)));
    if ($force === 'always') {
        return true;
    }
    if (in_array($force, ['1', 'true', 'on', 'yes'], true)) {
        return !isLocalHostRequest($s);
    }
    if (in_array($force, ['0', 'false', 'off', 'no'], true)) {
        return false;
    }

    $appEnv = strtolower(trim(campusEnv('APP_ENV', $env)));
    if ($appEnv === 'production') {
        return !isLocalHostRequest($s);
    }
    return false;
}

function collectHttpsSecurityHeaders(?array $server = null): array {
    $headers = [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options'        => 'SAMEORIGIN',
        'Referrer-Policy'        => 'strict-origin-when-cross-origin',
    ];
    if (isHttpsRequest($server)) {
        $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
    }
    return $headers;
}

function applyHttpsSecurityHeaders(): void {
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }
    foreach (collectHttpsSecurityHeaders($_SERVER) as $name => $value) {
        header("{$name}: {$value}");
    }
}

function enforceHttpsAndSecurityHeaders(): void {
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }
    if (shouldEnforceHttps($_SERVER)) {
        $target = buildHttpsRedirectUrl($_SERVER);
        if ($target !== null) {
            $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
            $status = in_array($method, ['GET', 'HEAD'], true) ? 301 : 308;
            http_response_code($status);
            header('Location: ' . $target);
            exit;
        }
    }
    applyHttpsSecurityHeaders();
}
