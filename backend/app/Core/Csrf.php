<?php

declare(strict_types=1);

namespace App\Core;

class Csrf
{
    public static function getToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    public static function verify(?string $token): bool
    {
        if (
            !isset($_SESSION['csrf_token'])
            || !is_string($token)
        ) {
            return false;
        }

        return hash_equals($_SESSION['csrf_token'], $token);
    }
}
