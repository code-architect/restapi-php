<?php

namespace Core;

use PDO;
use PDOException;

class Database
{
    private static ?PDO $pdo = null;

    public static function connect(): PDO
    {
        if (!self::$pdo) {
            $host    = env('DB_HOST', 'localhost');
            $port    = env('DB_PORT', '3306');
            $dbname  = env('DB_DATABASE', 'myapi_test');
            $user    = env('DB_USERNAME', 'root');
            $pass    = env('DB_PASSWORD', '');
            $charset = env('DB_CHARSET', 'utf8mb4');

            try {
                self::$pdo = new PDO(
                    "mysql:host={$host};port={$port};dbname={$dbname};charset={$charset}",
                    $user,
                    $pass,
                    [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES   => false,
                    ]
                );
            } catch (PDOException $e) {
                http_response_code(500);
                die(json_encode([
                    'success' => false,
                    'message' => 'Database connection failed: ' . $e->getMessage(),
                ]));
            }
        }

        return self::$pdo;
    }
}
