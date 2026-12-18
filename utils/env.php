<?php

function loadCampusEnv(): array {
    static $values = null;
    if ($values !== null) {
        return $values;
    }
    $values = [];

    $envFile = dirname(__DIR__) . '/.env';
    if (!is_file($envFile)) {
        return $values;
    }

    $lines = file($envFile, FILE_IGNORE_NEW_LINES);
    if ($lines === false) {
        throw new RuntimeException('Unable to read the local .env file.');
    }

    foreach ($lines as $index => $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') {
            continue;
        }

        $separator = strpos($line, '=');
        if ($separator === false) {
            throw new RuntimeException('Invalid .env entry on line ' . ($index + 1) . '.');
        }

        $key = trim(substr($line, 0, $separator));
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key)) {
            throw new RuntimeException('Invalid .env variable name on line ' . ($index + 1) . '.');
        }

        if (getenv($key) !== false || array_key_exists($key, $_ENV)) {
            continue;
        }

        $value = trim(substr($line, $separator + 1));
        if (strlen($value) >= 2 && (
            ($value[0] === '"' && substr($value, -1) === '"') ||
            ($value[0] === "'" && substr($value, -1) === "'")
        )) {
            $value = substr($value, 1, -1);
        }

        $values[$key] = $value;
    }

    return $values;
}

function campusEnvValue(string $key): string {
    if (array_key_exists($key, $_ENV)) {
        return (string) $_ENV[$key];
    }
    $value = getenv($key);
    if ($value !== false) {
        return (string) $value;
    }
    return (string) (loadCampusEnv()[$key] ?? '');
}
