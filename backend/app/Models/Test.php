<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Test
{
    public static function getPublished(
        ?string $search = null,
        ?int $categoryId = null
        ): array {
            $pdo = Database::getConnection();

            $sql = '
            SELECT
                t.id,
                t.title,
                t.description,
                t.time_limit_minutes,
                t.created_at,
                c.name AS category_name,
                (
                    SELECT COUNT(*)
                    FROM questions q
                    WHERE q.test_id = t.id
                ) AS question_count

            FROM tests t

            INNER JOIN categories c
                ON c.id = t.category_id

            WHERE t.status = "published"
        ';

            $params = [];

            if ($search !== null && trim($search) !== '') {
                $sql .= ' AND t.title LIKE :search';

                $params['search'] = '%' . trim($search) . '%';
            }

            if ($categoryId !== null) {
                $sql .= ' AND t.category_id = :category_id';

                $params['category_id'] = $categoryId;
            }

            $sql .= ' ORDER BY t.created_at DESC';

            $statement = $pdo->prepare($sql);
            $statement->execute($params);

            return $statement->fetchAll();
    }


    public static function getAllForAdmin(): array
    {
        $pdo = Database::getConnection();

        $sql = '
        SELECT
            t.id,
            t.title,
            t.description,
            t.status,
            t.time_limit_minutes,
            t.created_at,
            c.name AS category_name,
            (
                SELECT COUNT(*)
                FROM questions q
                WHERE q.test_id = t.id
            ) AS question_count
        FROM tests t
        INNER JOIN categories c
            ON c.id = t.category_id
        ORDER BY t.created_at DESC
    ';

        $statement = $pdo->query($sql);

        return $statement->fetchAll();
    }


    public static function create(
        int $createdBy,
        int $categoryId,
        string $title,
        ?string $description,
        ?int $timeLimitMinutes
        ): int {
            $pdo = Database::getConnection();

            $sql = '
        INSERT INTO tests (
            created_by,
            category_id,
            title,
            description,
            time_limit_minutes,
            status
        )
        VALUES (
            :created_by,
            :category_id,
            :title,
            :description,
            :time_limit_minutes,
            "draft"
        )
    ';

            $statement = $pdo->prepare($sql);

            $statement->execute([
                'created_by' => $createdBy,
                'category_id' => $categoryId,
                'title' => $title,
                'description' => $description,
                'time_limit_minutes' => $timeLimitMinutes,
            ]);

            return (int) $pdo->lastInsertId();
    }

    public static function findById(int $id): ?array
    {
        $pdo = Database::getConnection();

        $statement = $pdo->prepare(
            'SELECT id, title, description, status,
                category_id, time_limit_minutes
         FROM tests
         WHERE id = :id'
            );

        $statement->execute([
            'id' => $id,
        ]);

        $test = $statement->fetch();

        if ($test === false) {
            return null;
        }

        return $test;
    }


    public static function publish(int $testId): string
    {
        $pdo = Database::getConnection();

        $pdo->beginTransaction();

        try {
            $testStatement = $pdo->prepare(
                'SELECT id, status
             FROM tests
             WHERE id = :id
             FOR UPDATE'
                );

            $testStatement->execute([
                'id' => $testId,
            ]);

            $test = $testStatement->fetch();

            if ($test === false) {
                $pdo->rollBack();
                return 'not_found';
            }

            if ($test['status'] !== 'draft') {
                $pdo->rollBack();
                return 'not_draft';
            }

            $validationStatement = $pdo->prepare(
                'SELECT
                COUNT(*) AS question_count,
                COALESCE(
                    SUM(
                        CASE
                            WHEN COALESCE(option_stats.option_count, 0) < 2
                                OR COALESCE(option_stats.correct_count, 0) <> 1
                            THEN 1
                            ELSE 0
                        END
                    ),
                    0
                ) AS invalid_question_count
             FROM questions q
             LEFT JOIN (
                SELECT
                    question_id,
                    COUNT(*) AS option_count,
                    SUM(is_correct) AS correct_count
                FROM answer_options
                GROUP BY question_id
             ) option_stats
                ON option_stats.question_id = q.id
             WHERE q.test_id = :test_id'
                );

            $validationStatement->execute([
                'test_id' => $testId,
            ]);

            $validation = $validationStatement->fetch();

            if ((int) $validation['question_count'] === 0) {
                $pdo->rollBack();
                return 'no_questions';
            }

            if ((int) $validation['invalid_question_count'] > 0) {
                $pdo->rollBack();
                return 'invalid_questions';
            }

            $updateStatement = $pdo->prepare(
                'UPDATE tests
             SET status = "published"
             WHERE id = :id'
                );

            $updateStatement->execute([
                'id' => $testId,
            ]);

            $pdo->commit();

            return 'published';

        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $exception;
        }
    }


    public static function findPublishedById(int $id): ?array
    {
        $pdo = Database::getConnection();

        $sql = '
        SELECT
            t.id,
            t.title,
            t.description,
            t.time_limit_minutes,
            t.created_at,
            c.name AS category_name,
            (
                SELECT COUNT(*)
                FROM questions q
                WHERE q.test_id = t.id
            ) AS question_count
        FROM tests t
        INNER JOIN categories c
            ON c.id = t.category_id
        WHERE t.id = :id
            AND t.status = "published"
    ';

        $statement = $pdo->prepare($sql);

        $statement->execute([
            'id' => $id,
        ]);

        $test = $statement->fetch();

        if ($test === false) {
            return null;
        }

        return $test;
    }

}