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
}