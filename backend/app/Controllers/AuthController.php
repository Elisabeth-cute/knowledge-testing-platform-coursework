<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Models\User;
use PDOException;

class AuthController
{
    public function showRegister(): void
    {
        if ($this->isAuthenticated()) {
            $this->redirect('/');
        }

        $this->renderRegister(null, [], 200);
    }

    public function register(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            return;
        }

        $name = is_string($_POST['name'] ?? null)
            ? trim($_POST['name'])
            : '';

        $email = is_string($_POST['email'] ?? null)
            ? strtolower(trim($_POST['email']))
            : '';

        $password = is_string($_POST['password'] ?? null)
            ? $_POST['password']
            : '';

        $old = [
            'name' => $name,
            'email' => $email,
        ];

        $token = is_string($_POST['_csrf_token'] ?? null)
            ? $_POST['_csrf_token']
            : null;

        if (!Csrf::verify($token)) {
            $this->renderRegister(
                'Форма устарела. Обновите страницу и попробуйте снова.',
                $old,
                419
            );

            return;
        }

        if (mb_strlen($name, 'UTF-8') < 2) {
            $this->renderRegister(
                'Имя должно содержать не менее двух символов.',
                $old,
                422
            );

            return;
        }

        if (mb_strlen($name, 'UTF-8') > 100) {
            $this->renderRegister(
                'Имя не должно превышать 100 символов.',
                $old,
                422
            );

            return;
        }

        if (
            !filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($email) > 190
        ) {
            $this->renderRegister(
                'Введите корректный адрес электронной почты.',
                $old,
                422
            );

            return;
        }

        if (strlen($password) < 8) {
            $this->renderRegister(
                'Пароль должен содержать не менее 8 байт.',
                $old,
                422
            );

            return;
        }

        if (strlen($password) > 72) {
            $this->renderRegister(
                'Пароль слишком длинный. Максимум — 72 байта.',
                $old,
                422
            );

            return;
        }

        if (User::findByEmail($email) !== null) {
            $this->renderRegister(
                'Пользователь с такой почтой уже зарегистрирован.',
                $old,
                422
            );

            return;
        }

        $passwordHash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        try {
            $userId = User::create(
                $name,
                $email,
                $passwordHash
            );
        } catch (PDOException $exception) {
            error_log($exception->getMessage());

            if ($exception->getCode() === '23000') {
                $this->renderRegister(
                    'Пользователь с такой почтой уже зарегистрирован.',
                    $old,
                    422
                );

                return;
            }

            $this->renderRegister(
                'Не удалось создать аккаунт. Попробуйте позже.',
                $old,
                500
            );

            return;
        }

        session_regenerate_id(true);
        unset($_SESSION['csrf_token']);

        $_SESSION['user'] = [
            'id' => $userId,
            'name' => $name,
            'email' => $email,
            'role' => 'user',
        ];

        $this->redirect('/');
    }

    public function showLogin(): void
    {
        if ($this->isAuthenticated()) {
            $this->redirect('/');
        }

        $this->renderLogin(null, [], 200);
    }

    public function login(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            return;
        }

        $email = is_string($_POST['email'] ?? null)
            ? strtolower(trim($_POST['email']))
            : '';

        $password = is_string($_POST['password'] ?? null)
            ? $_POST['password']
            : '';

        $old = [
            'email' => $email,
        ];

        $token = is_string($_POST['_csrf_token'] ?? null)
            ? $_POST['_csrf_token']
            : null;

        if (!Csrf::verify($token)) {
            $this->renderLogin(
                'Форма устарела. Обновите страницу и попробуйте снова.',
                $old,
                419
            );

            return;
        }

        $user = User::findByEmail($email);

        if (
            $user === null
            || !password_verify($password, $user['password_hash'])
        ) {
            $this->renderLogin(
                'Неверный адрес электронной почты или пароль.',
                $old,
                422
            );

            return;
        }

        session_regenerate_id(true);
        unset($_SESSION['csrf_token']);

        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];

        $this->redirect('/');
    }

    public function logout(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            return;
        }

        $token = is_string($_POST['_csrf_token'] ?? null)
            ? $_POST['_csrf_token']
            : null;

        if (!Csrf::verify($token)) {
            http_response_code(419);
            echo 'Недействительный CSRF-токен.';
            return;
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $cookieParams = session_get_cookie_params();

            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $cookieParams['path'],
                'domain' => $cookieParams['domain'],
                'secure' => $cookieParams['secure'],
                'httponly' => $cookieParams['httponly'],
                'samesite' => 'Lax',
            ]);
        }

        session_destroy();

        $this->redirect('/');
    }

    private function renderRegister(
        ?string $error,
        array $old,
        int $statusCode
    ): void {
        http_response_code($statusCode);

        $csrfToken = Csrf::getToken();

        require dirname(__DIR__) . '/Views/auth/register.php';
    }

    private function renderLogin(
        ?string $error,
        array $old,
        int $statusCode
    ): void {
        http_response_code($statusCode);

        $csrfToken = Csrf::getToken();

        require dirname(__DIR__) . '/Views/auth/login.php';
    }

    private function isAuthenticated(): bool
    {
        return isset($_SESSION['user']['id']);
    }

    private function redirect(string $path): void
    {
        header('Location: ' . $path);
        exit;
    }
}
