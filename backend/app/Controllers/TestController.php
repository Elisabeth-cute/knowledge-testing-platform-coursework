<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Models\Attempt;
use App\Models\Question;
use App\Models\Test;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class TestController
{
    /**
     * Показывает страницу с описанием опубликованного теста.
     */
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


    /**
     * Создаёт новую попытку прохождения теста.
     */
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
                'Location: /test/attempt?id='
                . $attemptId
                . '&question=0'
            );

            exit;

        } catch (InvalidArgumentException $exception) {

            http_response_code(404);
            echo 'Опубликованный тест не найден.';
            return;

        } catch (Throwable $exception) {

            error_log($exception->getMessage());

            header(
                'Location: /test?id='
                . $testId
                . '&error=start'
            );

            exit;
        }
    }


    /**
     * Показывает текущий вопрос теста.
     */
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

        if (
            $attemptId === false
            || $attemptId === null
            || $attemptId <= 0
        ) {
            http_response_code(400);
            echo 'Некорректный идентификатор попытки.';
            return;
        }

        $userId = (int) $_SESSION['user']['id'];

        $attempt = Attempt::findForUser(
            $attemptId,
            $userId
        );

        if ($attempt === null) {
            http_response_code(404);
            echo 'Попытка прохождения не найдена.';
            return;
        }

        if ($attempt['status'] === 'completed') {
            header(
                'Location: /test/result?id=' . $attemptId
            );

            exit;
        }

        $remainingSeconds = $attempt['remaining_seconds'] === null
            ? null
            : (int) $attempt['remaining_seconds'];

        if ($remainingSeconds !== null && $remainingSeconds <= 0) {

            Attempt::finish($attemptId, $userId);

            header(
                'Location: /test/result?id=' . $attemptId
            );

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
        $savedAnswer = $savedAnswers[$currentQuestion['id']] ?? [
            'option_ids' => [],
            'text_answer' => '',
        ];

        $selectedOptionIds = $savedAnswer['option_ids'];
        $savedTextAnswer = $savedAnswer['text_answer'];

        $csrfToken = Csrf::getToken();

        $user = $_SESSION['user'];

        require dirname(__DIR__) . '/Views/test/attempt.php';
    }


    /**
     * Сохраняет ответ и выполняет переход между вопросами.
     */
    public function answer(): void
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

        $attemptId = filter_var(
            $_POST['attempt_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $questionId = filter_var(
            $_POST['question_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $attemptId === false
            || $attemptId === null
            || $attemptId <= 0
            || $questionId === false
            || $questionId === null
            || $questionId <= 0
        ) {
            http_response_code(400);
            echo 'Некорректные данные попытки.';
            return;
        }

        $userId = (int) $_SESSION['user']['id'];

        $attempt = Attempt::findForUser(
            $attemptId,
            $userId
        );

        if ($attempt === null) {
            http_response_code(404);
            echo 'Попытка прохождения не найдена.';
            return;
        }

        if ($attempt['status'] === 'completed') {
            header(
                'Location: /test/result?id=' . $attemptId
            );

            exit;
        }

        $remainingSeconds = $attempt['remaining_seconds'] === null
            ? null
            : (int) $attempt['remaining_seconds'];

        if ($remainingSeconds !== null && $remainingSeconds <= 0) {

            Attempt::finish($attemptId, $userId);

            header(
                'Location: /test/result?id=' . $attemptId
            );

            exit;
        }

        $questions = Question::getForTaking(
            (int) $attempt['test_id']
        );

        $currentIndex = null;

        foreach ($questions as $index => $question) {

            if ((int) $question['id'] === $questionId) {
                $currentIndex = $index;
                break;
            }
        }

        if ($currentIndex === null) {
            http_response_code(400);
            echo 'Вопрос не принадлежит этому тесту.';
            return;
        }

        $rawOptionIds = $_POST['option_ids'] ?? [];

        if (!is_array($rawOptionIds)) {
            http_response_code(400);
            echo 'Некорректный формат выбранных вариантов.';
            return;
        }

        $optionIds = [];

        foreach ($rawOptionIds as $rawOptionId) {
            if (!is_string($rawOptionId) && !is_int($rawOptionId)) {
                http_response_code(400);
                echo 'Некорректный вариант ответа.';
                return;
            }

            $optionId = filter_var(
                (string) $rawOptionId,
                FILTER_VALIDATE_INT
            );

            if ($optionId === false || $optionId <= 0) {
                http_response_code(400);
                echo 'Некорректный вариант ответа.';
                return;
            }

            $optionIds[] = (int) $optionId;
        }

        $rawTextAnswer = $_POST['text_answer'] ?? '';

        if (!is_string($rawTextAnswer)) {
            http_response_code(400);
            echo 'Некорректный текстовый ответ.';
            return;
        }

        try {
            Attempt::saveAnswer(
                $attemptId,
                $userId,
                $questionId,
                $optionIds,
                $rawTextAnswer
            );
        } catch (InvalidArgumentException $exception) {
            http_response_code(400);
            echo 'Выбранный или введённый ответ недействителен.';
            return;
        } catch (RuntimeException $exception) {
            if ($exception->getMessage() === 'time_expired') {
                Attempt::finish($attemptId, $userId);

                header(
                    'Location: /test/result?id=' . $attemptId
                );

                exit;
            }

            http_response_code(409);
            echo 'Не удалось сохранить ответ. Попытка уже завершена.';
            return;
        } catch (Throwable $exception) {
            error_log($exception->getMessage());

            http_response_code(500);
            echo 'Не удалось сохранить ответ.';
            return;
        }

        if (($_POST['finish'] ?? '') === '1') {

            Attempt::finish($attemptId, $userId);

            header(
                'Location: /test/result?id=' . $attemptId
            );

            exit;
        }

        $nextIndex = filter_var(
            $_POST['next_index'] ?? (string) $currentIndex,
            FILTER_VALIDATE_INT
        );

        if ($nextIndex === false) {
            $nextIndex = $currentIndex;
        }

        $nextIndex = max(
            0,
            min((int) $nextIndex, count($questions) - 1)
        );

        header(
            'Location: /test/attempt?id='
            . $attemptId
            . '&question='
            . $nextIndex
        );

        exit;
    }


    /**
     * Завершает попытку прохождения теста.
     */
    public function finish(): void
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

        $attemptId = filter_var(
            $_POST['attempt_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $attemptId === false
            || $attemptId === null
            || $attemptId <= 0
        ) {
            http_response_code(400);
            echo 'Некорректный идентификатор попытки.';
            return;
        }

        $userId = (int) $_SESSION['user']['id'];

        $attempt = Attempt::findForUser(
            $attemptId,
            $userId
        );

        if ($attempt === null) {
            http_response_code(404);
            echo 'Попытка прохождения не найдена.';
            return;
        }

        try {
            Attempt::finish($attemptId, $userId);

            header(
                'Location: /test/result?id=' . $attemptId
            );

            exit;

        } catch (Throwable $exception) {

            error_log($exception->getMessage());

            http_response_code(500);
            echo 'Не удалось завершить тест.';
            return;
        }
    }


    /**
     * Показывает итоговый результат тестирования.
     */
    public function showResult(): void
    {
        if (!isset($_SESSION['user']['id'])) {
            header('Location: /login');
            exit;
        }

        $attemptId = filter_var(
            $_GET['id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $attemptId === false
            || $attemptId === null
            || $attemptId <= 0
        ) {
            http_response_code(400);
            echo 'Некорректный идентификатор результата.';
            return;
        }

        try {
            $result = Attempt::getResult(
                $attemptId,
                (int) $_SESSION['user']['id']
            );

        } catch (InvalidArgumentException $exception) {

            http_response_code(404);
            echo 'Результат не найден.';
            return;
        }

        require dirname(__DIR__) . '/Views/test/result.php';
    }
}
