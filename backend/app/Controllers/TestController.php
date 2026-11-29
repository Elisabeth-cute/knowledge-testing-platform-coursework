<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Models\Attempt;
use App\Models\Test;
use InvalidArgumentException;
use Throwable;
use App\Models\Question;

class TestController
{
    public function show(): void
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

        $test = Test::findPublishedById($testId);

        if ($test === null) {
            http_response_code(404);
            echo 'Опубликованный тест не найден.';
            return;
        }

        $isAuthenticated = isset($_SESSION['user']['id']);
        $csrfToken = Csrf::getToken();

        $error = null;

        if (($_GET['error'] ?? '') === 'start') {
            $error = 'Не удалось начать тест. Попробуйте ещё раз.';
        }

        require dirname(__DIR__) . '/Views/test/show.php';
    }


    public function start(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            return;
        }

        if (!isset($_SESSION['user']['id'])) {
            header('Location: /login');
            exit;
        }

        $token = is_string($_POST['_csrf_token'] ?? null)
            ? $_POST['_csrf_token']
            : null;

        if (!Csrf::verify($token)) {
            http_response_code(419);
            echo 'Форма устарела. Обновите страницу.';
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

        try {
            $attemptId = Attempt::start(
                (int) $_SESSION['user']['id'],
                $testId
            );

            header(
                'Location: /test/attempt?id=' . $attemptId . '&question=0'
            );

            exit;

        } catch (InvalidArgumentException $exception) {
            http_response_code(404);
            echo 'Не удалось найти опубликованный тест.';
            return;

        } catch (Throwable $exception) {
            error_log($exception->getMessage());

            header('/test?id=' . $testId . '&error=start');
            exit;
        }
    }
    
    
    public function showAttempt(): void
    {
        if (!isset($_SESSION['user']['id'])) {
            header('Location: /login');
            exit;
        }
        
        $attemptId = filter_var(
            $_GET['id'] ?? null,
            FILTER_VALIDATE_INT
            );
        
        if ($attemptId === false || $attemptId === null || $attemptId <= 0) {
            http_response_code(400);
            echo 'Некорректный идентификатор попытки.';
            return;
        }
        
        $userId = (int) $_SESSION['user']['id'];
        
        $attempt = Attempt::findForUser($attemptId, $userId);
        
        if ($attempt === null) {
            http_response_code(404);
            echo 'Попытка прохождения не найдена.';
            return;
        }
        
        if ($attempt['status'] === 'completed') {
            header('Location: /test/result?id=' . $attemptId);
            exit;
        }
        
        $remainingSeconds = $attempt['remaining_seconds'] === null
        ? null
        : (int) $attempt['remaining_seconds'];
        
        if ($remainingSeconds !== null && $remainingSeconds <= 0) {
            Attempt::finish($attemptId, $userId);
            
            header('Location: /test/result?id=' . $attemptId);
            exit;
        }
        
        $questions = Question::getForTaking(
            (int) $attempt['test_id']
            );
        
        if (empty($questions)) {
            http_response_code(500);
            echo 'В тесте отсутствуют вопросы.';
            return;
        }
        
        $questionIndex = filter_var(
            $_GET['question'] ?? '0',
            FILTER_VALIDATE_INT
            );
        
        if ($questionIndex === false || $questionIndex === null) {
            $questionIndex = 0;
        }
        
        $questionIndex = max(
            0,
            min((int) $questionIndex, count($questions) - 1)
            );
        
        $currentQuestion = $questions[$questionIndex];
        
        $savedAnswers = Attempt::getSavedAnswers($attemptId);
        
        $selectedOptionId = $savedAnswers[$currentQuestion['id']] ?? null;
        
        $csrfToken = Csrf::getToken();
        
        $user = $_SESSION['user'];
        
        require dirname(__DIR__) . '/Views/test/attempt.php';
    }
    
}
