<?php

declare(strict_types=1);

use App\Core\Database;

require_once dirname(__DIR__) . '/bootstrap.php';

try {
    $pdo = Database::getConnection();

    $statement = $pdo->query(
        'SELECT VERSION() AS version, DATABASE() AS database_name'
    );

    $result = $statement->fetch();

    echo "Подключение через Database.php успешно!\n";
    echo "MySQL version: " . $result['version'] . "\n";
    echo "Database: " . $result['database_name'] . "\n";

} catch (Throwable $exception) {
    echo "Ошибка: " . $exception->getMessage() . "\n";
    exit(1);
}
