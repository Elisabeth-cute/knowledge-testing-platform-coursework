<?php

declare(strict_types=1);

// Позволяем встроенному PHP-серверу самостоятельно
// отдавать существующие статические файлы.
$requestPath = parse_url(
    $_SERVER['REQUEST_URI'] ?? '/',
    PHP_URL_PATH
);

$publicRoot = realpath(__DIR__);

$requestedFile = is_string($requestPath)
    ? realpath(__DIR__ . $requestPath)
    : false;

if (
    $requestedFile !== false
    && $publicRoot !== false
    && is_file($requestedFile)
    && str_starts_with(
        $requestedFile,
        $publicRoot . DIRECTORY_SEPARATOR
    )
) {
    return false;
}

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Core\Router;

$router = new Router();

require dirname(__DIR__) . '/routes/web.php';

$router->dispatch(
    $_SERVER['REQUEST_METHOD'] ?? 'GET',
    $_SERVER['REQUEST_URI'] ?? '/'
);
