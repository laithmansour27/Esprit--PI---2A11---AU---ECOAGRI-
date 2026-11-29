<?php
declare(strict_types=1);

/** Unique PDO connection for the application. */
final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            $db = config('db', []);
            $host = $db['host'] ?? 'localhost';
            $name = $db['name'] ?? '';
            $charset = $db['charset'] ?? 'utf8mb4';
            $dsn = "mysql:host={$host};dbname={$name};charset={$charset}";

            self::$pdo = new PDO(
                $dsn,
                (string) ($db['user'] ?? ''),
                (string) ($db['pass'] ?? ''),
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        }

        return self::$pdo;
    }
}
