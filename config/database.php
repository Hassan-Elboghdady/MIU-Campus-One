<?php

class Database {
    private static $instance = null;
    private $pdo;

    private function __construct() {
        $host = getenv('DB_HOST') ?: '';
        $port = getenv('DB_PORT') ?: '5432';
        $dbname = getenv('DB_NAME') ?: '';
        $user = getenv('DB_USER') ?: '';
        $password = getenv('DB_PASSWORD') ?: '';

        foreach (['DB_HOST' => $host, 'DB_NAME' => $dbname, 'DB_USER' => $user, 'DB_PASSWORD' => $password] as $key => $value) {
            if ($value === '') {
                throw new RuntimeException("Missing required database environment variable: $key");
            }
        }

        $dsn = "pgsql:host=$host;port=$port;dbname=$dbname;sslmode=require";

        // Local PostgreSQL fallback:
        // $host = 'localhost'; $port = '5432'; $dbname = 'campusone'; $user = 'postgres'; $password = 'postgres123';
        // $dsn = "pgsql:host=$host;port=$port;dbname=$dbname";

        try {
            $this->pdo = new PDO($dsn, $user, $password, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            error_log('Database connection failed: ' . $e->getMessage());
            http_response_code(500);
            die(json_encode(['error' => 'Database connection failed.']));
        }
    }

    private function __clone() {}

    public function __wakeup(): void {
        throw new RuntimeException('Cannot unserialize singleton Database instance.');
    }

    public static function getInstance(): self {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function get(): PDO {
        return self::getInstance()->pdo;
    }
}

