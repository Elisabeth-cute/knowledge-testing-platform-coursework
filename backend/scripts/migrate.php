<?php

declare(strict_types=1);

use App\Core\Database;

require_once dirname(__DIR__) . '/bootstrap.php';


function executeSqlFile(PDO $pdo, string $filePath): void
{
    $sql = file_get_contents($filePath);

    if ($sql === false) {
        throw new RuntimeException(
            "Не удалось прочитать файл: " . $filePath
        );
    }

    // Разделяем SQL на отдельные команды.
    $statements = explode(';', $sql);

    foreach ($statements as $statement) {
        $statement = trim($statement);

        if ($statement === '') {
            continue;
        }

        $pdo->exec($statement);
    }
}


function markMigrationAsApplied(PDO $pdo, string $migrationName): void
{
    $statement = $pdo->prepare(
        'INSERT INTO schema_migrations (migration_name) VALUES (?)'
    );

    $statement->execute([$migrationName]);
}


try {
    $pdo = Database::getConnection();

    // Создаём журнал выполненных миграций.
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS schema_migrations (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            migration_name VARCHAR(255) NOT NULL UNIQUE,
            applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $migrationDirectory = dirname(__DIR__) . '/database/migrations';
    $migrationFiles = glob($migrationDirectory . '/*.sql');

    if ($migrationFiles === false || count($migrationFiles) === 0) {
        throw new RuntimeException('Файлы миграций не найдены.');
    }

    sort($migrationFiles, SORT_STRING);

    // Проверяем, зарегистрирована ли первая миграция.
    $initialMigration = '001_create_initial_schema.sql';

    $checkInitial = $pdo->prepare(
        'SELECT COUNT(*) FROM schema_migrations WHERE migration_name = ?'
    );

    $checkInitial->execute([$initialMigration]);

    $initialIsRegistered = (int) $checkInitial->fetchColumn() > 0;

    if (!$initialIsRegistered) {
        $requiredTables = [
            'users',
            'tests',
            'questions',
            'answer_options',
            'test_attempts',
            'user_answers'
        ];

        $placeholders = implode(
            ', ',
            array_fill(0, count($requiredTables), '?')
        );

        $query = "
            SELECT COUNT(*)
            FROM information_schema.tables
            WHERE table_schema = DATABASE()
            AND table_name IN ($placeholders)
        ";

        $statement = $pdo->prepare($query);
        $statement->execute($requiredTables);

        $existingTablesCount = (int) $statement->fetchColumn();

        if ($existingTablesCount === count($requiredTables)) {
            // Таблицы уже существуют, поэтому регистрируем 001.
            markMigrationAsApplied($pdo, $initialMigration);

            echo "Первая миграция уже выполнена. Зарегистрировали её.\n";

        } elseif ($existingTablesCount === 0) {
            // База пустая. Выполняем первую миграцию.
            $initialMigrationPath = $migrationDirectory
                . '/' . $initialMigration;

            executeSqlFile($pdo, $initialMigrationPath);

            markMigrationAsApplied($pdo, $initialMigration);

            echo "Применена миграция: $initialMigration\n";

        } else {
            throw new RuntimeException(
                'Обнаружена частично созданная структура БД. '
                . 'Автоматическое продолжение остановлено.'
            );
        }
    }

    // Применяем все миграции, которые ещё не выполнялись.
    foreach ($migrationFiles as $filePath) {
        $migrationName = basename($filePath);

        $checkMigration = $pdo->prepare(
            'SELECT COUNT(*) FROM schema_migrations WHERE migration_name = ?'
        );

        $checkMigration->execute([$migrationName]);

        $alreadyApplied = (int) $checkMigration->fetchColumn() > 0;

        if ($alreadyApplied) {
            continue;
        }

        executeSqlFile($pdo, $filePath);

        markMigrationAsApplied($pdo, $migrationName);

        echo "Применена миграция: $migrationName\n";
    }

    echo "\nВсе миграции выполнены успешно!\n";

} catch (Throwable $exception) {
    echo "Ошибка миграции: " . $exception->getMessage() . "\n";
    exit(1);
}