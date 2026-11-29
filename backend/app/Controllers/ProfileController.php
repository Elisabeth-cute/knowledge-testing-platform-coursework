<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Attempt;

class ProfileController
{
    public function index(): void
    {
        $user = $_SESSION['user'] ?? null;

        if (!is_array($user) || !isset($user['id'])) {
            header('Location: /login');
            exit;
        }

        $history = Attempt::getHistoryForUser(
            (int) $user['id']
            );

        require dirname(__DIR__) . '/Views/profile/index.php';
    }
}