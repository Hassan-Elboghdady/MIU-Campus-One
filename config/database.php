<?php

class Database {
    private static $instance = null;
    private $pdo;

    private function __construct() {
        $host     = 'ep-empty-brook-bhc0tyqz.c-10.eu-central-1.aws.neon.tech';
        $port     = '5432';
        $dbname   = 'neondb';
        $user     = 'neondb_owner';
        $password = 'npg_EJ6amG0HjBQu';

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
            http_response_code(500);
            die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
        }
    }

    public static function get(): PDO {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance->pdo;
    }
}

