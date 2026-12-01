<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\HomeController;
use App\Controllers\AdminController;
use App\Controllers\TestController;
use App\Controllers\ProfileController;

$router->get('/', [HomeController::class, 'index']);

$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);

$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);

$router->post('/logout', [AuthController::class, 'logout']);

$router->get('/admin', [AdminController::class, 'index']);

$router->get(
    '/admin/tests/create',
    [AdminController::class, 'showCreateForm']
    );

$router->post(
    '/admin/tests/create',
    [AdminController::class, 'storeTest']
    );

$router->get(
    '/admin/tests/questions',
    [AdminController::class, 'showQuestions']
    );

$router->get(
    '/admin/tests/questions/edit',
    [AdminController::class, 'showEditQuestion']
    );

$router->post(
    '/admin/tests/questions',
    [AdminController::class, 'storeQuestion']
    );

$router->post(
    '/admin/tests/questions/update',
    [AdminController::class, 'updateQuestion']
    );

$router->post(
    '/admin/tests/publish',
    [AdminController::class, 'publishTest']
    );

$router->post(
    '/admin/tests/delete',
    [AdminController::class, 'deleteTest']
    );

$router->get(
    '/test',
    [TestController::class, 'show']
    );

$router->post(
    '/test/start',
    [TestController::class, 'start']
    );

$router->get(
    '/test/attempt',
    [TestController::class, 'showAttempt']
    );

$router->post(
    '/test/answer',
    [TestController::class, 'answer']
    );

$router->post(
    '/test/finish',
    [TestController::class, 'finish']
    );

$router->get(
    '/test/result',
    [TestController::class, 'showResult']
    );

$router->get(
    '/profile',
    [ProfileController::class, 'index']
    );