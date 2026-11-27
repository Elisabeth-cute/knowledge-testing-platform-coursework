<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Category
{
    public static function getAll(): array
    {
        $pdo = Database::getConnection();

        $statement = $pdo->query(
            'SELECT id, name
             FROM categories
             ORDER BY name ASC'
            );

        return $statement->fetchAll();
    }
}