<?php

require_once __DIR__ . '/https.php';

function startCampusSession(): void {
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => isHttpsRequest(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    $driver = strtolower(trim(campusEnvValue('SESSION_DRIVER')));
    if ($driver === 'pgsql') {
        require_once __DIR__ . '/../config/database.php';
        require_once __DIR__ . '/PostgresSessionHandler.php';
        if (!session_set_save_handler(new PostgresSessionHandler(Database::get()), true)) {
            throw new RuntimeException('Could not configure PostgreSQL session storage.');
        }
    } elseif ($driver !== '') {
        throw new RuntimeException('Unsupported SESSION_DRIVER value.');
    }

    session_start();
}
