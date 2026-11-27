<?php

declare(strict_types=1);

namespace App\Core;

class Database
{
    private static ?\PDO $connection = null;

    public static function getConnection(): \PDO
    {
        if (self::$connection !== null) {
            return self::$connection;
        }

        $host = self::getEnv('DB_HOST');
        $port = self::getEnv('DB_PORT');
        $database = self::getEnv('DB_DATABASE');
        $username = self::getEnv('DB_USERNAME');
        $password = self::getEnv('DB_PASSWORD');

        $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";

        try {
            self::$connection = new \PDO(
                $dsn,
                $username,
                $password,
                [
                    \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                    \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                    \PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );

            return self::$connection;
        } catch (\PDOException $exception) {
            throw new \RuntimeException(
                'Не удалось подключиться к базе данных.',
                0,
                $exception
            );
        }
    }

    private static function getEnv(string $key): string
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

        if (!is_string($value) || $value === '') {
            throw new \RuntimeException(
                "Не задана обязательная переменная окружения: {$key}"
            );
        }

        return $value;
    }
}
