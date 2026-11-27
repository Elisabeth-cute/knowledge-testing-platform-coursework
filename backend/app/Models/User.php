<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class User
{
    public static function findByEmail(string $email): ?array
    {
        $pdo = Database::getConnection();

        $statement = $pdo->prepare(
            'SELECT id, name, email, password_hash, role
             FROM users
             WHERE email = :email
             LIMIT 1'
        );

        $statement->execute([
            'email' => $email,
        ]);

        $user = $statement->fetch();

        if (!is_array($user)) {
            return null;
        }

        return $user;
    }

    public static function findById(int $id): ?array
    {
        $pdo = Database::getConnection();

        $statement = $pdo->prepare(
            'SELECT id, name, email, role
             FROM users
             WHERE id = :id
             LIMIT 1'
        );

        $statement->execute([
            'id' => $id,
        ]);

        $user = $statement->fetch();

        if (!is_array($user)) {
            return null;
        }

        return $user;
    }

    public static function create(
        string $name,
        string $email,
        string $passwordHash
    ): int {
        $pdo = Database::getConnection();

        $statement = $pdo->prepare(
            'INSERT INTO users (name, email, password_hash)
             VALUES (:name, :email, :password_hash)'
        );

        $statement->execute([
            'name' => $name,
            'email' => $email,
            'password_hash' => $passwordHash,
        ]);

        return (int) $pdo->lastInsertId();
    }
}
