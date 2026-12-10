<?php
declare(strict_types=1);

final class Database
{
    private static ?PDO $connection = null;

    private function __construct()
    {
    }

    public static function getConnection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $host = getenv('NEXUS_DB_HOST') ?: '127.0.0.1';
        $port = getenv('NEXUS_DB_PORT') ?: '3306';
        $database = getenv('NEXUS_DB_NAME') ?: 'nexus_command';
        $username = getenv('NEXUS_DB_USER') ?: 'root';
        $password = getenv('NEXUS_DB_PASSWORD') ?: '';

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $host,
            $port,
            $database
        );

        self::$connection = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        self::$connection->exec("SET time_zone = '+00:00'");

        return self::$connection;
    }
}
