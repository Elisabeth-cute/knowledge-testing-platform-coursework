<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Category;
use App\Models\Test;

class HomeController
{
    public function index(): void
    {
        $search = trim((string) ($_GET['search'] ?? ''));

        $categoryValue = $_GET['category'] ?? '';
        $categoryId = filter_var(
            $categoryValue,
            FILTER_VALIDATE_INT
        );

        if ($categoryId === false || $categoryId <= 0) {
            $categoryId = null;
        }

        $categories = Category::getAll();

        $tests = Test::getPublished(
            $search !== '' ? $search : null,
            $categoryId
        );

        require dirname(__DIR__) . '/Views/home.php';
    }
}
