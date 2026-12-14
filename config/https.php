<?php
/**
 * HTTPS / TLS Configuration Reference
 */

require_once __DIR__ . '/../utils/https.php';

function getHttpsConfig(?array $env = null): array {
    return [
        'forceHttps'  => campusEnv('FORCE_HTTPS', $env) ?: 'false',
        'appEnv'      => campusEnv('APP_ENV', $env) ?: 'local',
        'sslCertPath' => campusEnv('SSL_CERT_PATH', $env) ?: __DIR__ . '/../certs/campusone.crt',
        'sslKeyPath'  => campusEnv('SSL_KEY_PATH', $env) ?: __DIR__ . '/../certs/campusone.key',
        'hstsMaxAge'  => 31536000,
    ];
}
