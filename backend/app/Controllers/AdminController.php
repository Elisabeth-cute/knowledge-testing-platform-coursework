<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Models\Category;
use App\Models\Question;
use App\Models\Test;
use PDOException;

class AdminController
{
    public function __construct()
    {
        if (!isset($_SESSION['user']['id'])) {
            header('Location: /login');
            exit;
        }

        if (($_SESSION['user']['role'] ?? 'user') !== 'admin') {
            http_response_code(403);

            echo '403 — Доступ запрещён. Недостаточно прав.';
            exit;
        }
    }

    public function index(): void
    {
        $user = $_SESSION['user'];
        
        $tests = Test::getAllForAdmin();
        $csrfToken = Csrf::getToken();
        
        $notice = null;
        $error = null;
        
        if (($_GET['published'] ?? '') === '1') {
            $notice = 'Тест успешно опубликован.';
        }
        
        $errorMessages = [
            'no_questions' => 'Добавьте хотя бы один вопрос.',
            'invalid_questions' => 'Проверьте вопросы: у каждого должно быть минимум два варианта и ровно один правильный ответ.',
            'not_draft' => 'Опубликовать можно только черновик.',
            'not_found' => 'Тест не найден.',
            'csrf' => 'Форма устарела. Обновите страницу.',
            'database' => 'Не удалось опубликовать тест. Попробуйте ещё раз.',
        ];
        
        $errorCode = $_GET['error'] ?? '';
        
        if (is_string($errorCode)) {
            $error = $errorMessages[$errorCode] ?? null;
        }
        
        require dirname(__DIR__) . '/Views/admin/index.php';
    }
    
    
    public function showQuestions(): void
    {
        $testId = filter_var(
            $_GET['id'] ?? null,
            FILTER_VALIDATE_INT
            );
        
        if ($testId === false || $testId === null || $testId <= 0) {
            http_response_code(400);
            echo 'Некорректный идентификатор теста.';
            return;
        }
        
        $test = Test::findById($testId);
        
        if ($test === null) {
            http_response_code(404);
            echo 'Тест не найден.';
            return;
        }
        
        if ($test['status'] !== 'draft') {
            http_response_code(403);
            echo 'Редактировать вопросы опубликованного или архивного теста нельзя.';
            return;
        }
        
        $questions = Question::getByTestId($testId);
        
        $old = [
            'question_text' => '',
            'options' => ['', '', '', ''],
            'correct_option' => '0',
        ];
        
        $error = null;
        $csrfToken = Csrf::getToken();
        
        require dirname(__DIR__) . '/Views/admin/questions.php';
    }
    
    
    public function storeQuestion(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            return;
        }
        
        $testId = filter_var(
            $_POST['test_id'] ?? null,
            FILTER_VALIDATE_INT
            );
        
        if ($testId === false || $testId === null || $testId <= 0) {
            http_response_code(400);
            echo 'Некорректный идентификатор теста.';
            return;
        }
        
        $test = Test::findById($testId);
        
        if ($test === null) {
            http_response_code(404);
            echo 'Тест не найден.';
            return;
        }
        
        if ($test['status'] !== 'draft') {
            http_response_code(403);
            echo 'Редактировать опубликованный или архивный тест нельзя.';
            return;
        }
        
        $token = is_string($_POST['_csrf_token'] ?? null)
        ? $_POST['_csrf_token']
        : null;
        
        $rawQuestion = $_POST['question_text'] ?? '';
        
        $questionText = is_string($rawQuestion)
        ? trim($rawQuestion)
        : '';
        
        $rawOptions = $_POST['options'] ?? [];
        
        $oldOptions = ['', '', '', ''];
        
        if (is_array($rawOptions)) {
            foreach ($oldOptions as $index => $value) {
                if (isset($rawOptions[$index]) && is_string($rawOptions[$index])) {
                    $oldOptions[$index] = trim($rawOptions[$index]);
                }
            }
        }
        
        $correctValue = is_string($_POST['correct_option'] ?? null)
        ? $_POST['correct_option']
        : '';
        
        $old = [
            'question_text' => $questionText,
            'options' => $oldOptions,
            'correct_option' => $correctValue,
        ];
        
        $error = null;
        $statusCode = 422;
        
        if (!Csrf::verify($token)) {
            $error = 'Форма устарела. Обновите страницу и попробуйте снова.';
            $statusCode = 419;
        } elseif ($questionText === '') {
            $error = 'Введите текст вопроса.';
        } elseif (mb_strlen($questionText, 'UTF-8') > 2000) {
            $error = 'Текст вопроса слишком длинный.';
        }
        
        $options = [];
        
        if ($error === null) {
            $emptyOptionFound = false;
            
            foreach ($oldOptions as $index => $option) {
                if ($option === '') {
                    $emptyOptionFound = true;
                    continue;
                }
                
                if ($emptyOptionFound) {
                    $error = 'Заполняйте варианты ответов по порядку, без пропусков.';
                    break;
                }
                
                if (mb_strlen($option, 'UTF-8') > 500) {
                    $error = 'Вариант ответа не должен превышать 500 символов.';
                    break;
                }
                
                $options[$index] = $option;
            }
        }
        
        if ($error === null && count($options) < 2) {
            $error = 'Добавьте минимум два варианта ответа.';
        }
        
        $correctOptionIndex = filter_var(
            $correctValue,
            FILTER_VALIDATE_INT
            );
        
        if (
            $error === null
            && (
                $correctOptionIndex === false
                || !isset($options[$correctOptionIndex])
                )
            ) {
                $error = 'Выберите правильный вариант ответа.';
            }
            
            if ($error !== null) {
                http_response_code($statusCode);
                
                $questions = Question::getByTestId($testId);
                $csrfToken = Csrf::getToken();
                
                require dirname(__DIR__) . '/Views/admin/questions.php';
                return;
            }
            
            try {
                Question::createWithOptions(
                    $testId,
                    $questionText,
                    array_values($options),
                    (int) $correctOptionIndex
                    );
            } catch (\Throwable $exception) {
                error_log($exception->getMessage());
                
                http_response_code(500);
                
                $error = 'Не удалось сохранить вопрос. Попробуйте ещё раз.';
                $questions = Question::getByTestId($testId);
                $csrfToken = Csrf::getToken();
                
                require dirname(__DIR__) . '/Views/admin/questions.php';
                return;
            }
            
            header('Location: /admin/tests/questions?id=' . $testId);
            exit;
    }
    
    public function showCreateForm(): void
    {
        $old = [
            'title' => '',
            'description' => '',
            'category_id' => '',
            'time_limit_minutes' => '',
        ];
        
        $this->renderCreateForm(null, $old, 200);
    }
    
    
    public function storeTest(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            return;
        }
        
        $title = is_string($_POST['title'] ?? null)
        ? trim($_POST['title'])
        : '';
        
        $description = is_string($_POST['description'] ?? null)
        ? trim($_POST['description'])
        : '';
        
        $categoryValue = is_string($_POST['category_id'] ?? null)
        ? $_POST['category_id']
        : '';
        
        $timeLimitValue = is_string($_POST['time_limit_minutes'] ?? null)
        ? trim($_POST['time_limit_minutes'])
        : '';
        
        $old = [
            'title' => $title,
            'description' => $description,
            'category_id' => $categoryValue,
            'time_limit_minutes' => $timeLimitValue,
        ];
        
        $token = is_string($_POST['_csrf_token'] ?? null)
        ? $_POST['_csrf_token']
        : null;
        
        if (!Csrf::verify($token)) {
            $this->renderCreateForm(
                'Форма устарела. Обновите страницу и попробуйте снова.',
                $old,
                419
                );
            
            return;
        }
        
        if ($title === '' || mb_strlen($title, 'UTF-8') > 200) {
            $this->renderCreateForm(
                'Название обязательно и не должно превышать 200 символов.',
                $old,
                422
                );
            
            return;
        }
        
        $categoryId = filter_var(
            $categoryValue,
            FILTER_VALIDATE_INT
            );
        
        $categories = Category::getAll();
        $categoryExists = false;
        
        if ($categoryId !== false && $categoryId > 0) {
            foreach ($categories as $category) {
                if ((int) $category['id'] === $categoryId) {
                    $categoryExists = true;
                    break;
                }
            }
        }
        
        if (!$categoryExists) {
            $this->renderCreateForm(
                'Выберите существующую категорию.',
                $old,
                422
                );
            
            return;
        }
        
        $timeLimitMinutes = null;
        
        if ($timeLimitValue !== '') {
            $timeLimit = filter_var(
                $timeLimitValue,
                FILTER_VALIDATE_INT
                );
            
            if ($timeLimit === false || $timeLimit <= 0) {
                $this->renderCreateForm(
                    'Ограничение времени должно быть положительным целым числом.',
                    $old,
                    422
                    );
                
                return;
            }
            
            $timeLimitMinutes = $timeLimit;
        }
        
        try {
            Test::create(
                (int) $_SESSION['user']['id'],
                $categoryId,
                $title,
                $description !== '' ? $description : null,
                $timeLimitMinutes
                );
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            
            $this->renderCreateForm(
                'Не удалось сохранить тест. Попробуйте ещё раз.',
                $old,
                500
                );
            
            return;
        }
        
        header('Location: /admin');
        exit;
    }
    
    
    private function renderCreateForm(
        ?string $error,
        array $old,
        int $statusCode
        ): void {
            http_response_code($statusCode);
            
            $categories = Category::getAll();
            $csrfToken = Csrf::getToken();
            
            require dirname(__DIR__) . '/Views/admin/create-test.php';
    }
    
    
    public function publishTest(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            return;
        }
        
        $token = is_string($_POST['_csrf_token'] ?? null)
        ? $_POST['_csrf_token']
        : null;
        
        if (!Csrf::verify($token)) {
            header('Location: /admin?error=csrf');
            exit;
        }
        
        $testId = filter_var(
            $_POST['test_id'] ?? null,
            FILTER_VALIDATE_INT
            );
        
        if ($testId === false || $testId === null || $testId <= 0) {
            header('Location: /admin?error=not_found');
            exit;
        }
        
        try {
            $result = Test::publish($testId);
        } catch (\Throwable $exception) {
            error_log($exception->getMessage());
            
            header('Location: /admin?error=database');
            exit;
        }
        
        if ($result === 'published') {
            header('Location: /admin?published=1');
            exit;
        }
        
        header('Location: /admin?error=' . $result);
        exit;
    }
    
}
