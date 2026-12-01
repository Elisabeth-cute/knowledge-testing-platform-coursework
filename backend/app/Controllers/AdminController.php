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

        if (($_GET['deleted'] ?? '') === '1') {
            $notice = 'Тест, вопросы и связанные результаты прохождения удалены.';
        }

        $errorMessages = [
            'no_questions' => 'Добавьте хотя бы один вопрос.',
            'invalid_questions' => 'Проверьте вопросы: для выбора должно быть от 2 до 4 вариантов и нужное количество правильных ответов; у текстового вопроса должен быть указан правильный ответ.',
            'not_draft' => 'Опубликовать можно только черновик.',
            'not_found' => 'Тест не найден.',
            'csrf' => 'Форма устарела. Обновите страницу.',
            'database' => 'Не удалось опубликовать тест. Попробуйте ещё раз.',
            'delete_database' => 'Не удалось удалить тест. Попробуйте ещё раз.',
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

        if (!Test::canEditQuestions($testId)) {
            http_response_code(403);
            echo 'Редактирование недоступно: тест архивирован или по нему уже есть попытки прохождения.';
            return;
        }

        $old = [
            'question_text' => '',
            'question_type' => 'single_choice',
            'options' => ['', '', '', ''],
            'correct_options' => ['0'],
            'correct_answer_text' => '',
        ];

        $this->renderQuestionEditor($test, $old, null, 200, null);
    }


    public function showEditQuestion(): void
    {
        $questionId = filter_var(
            $_GET['id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($questionId === false || $questionId === null || $questionId <= 0) {
            http_response_code(400);
            echo 'Некорректный идентификатор вопроса.';
            return;
        }

        $question = Question::findById($questionId);

        if ($question === null) {
            http_response_code(404);
            echo 'Вопрос не найден.';
            return;
        }

        $testId = (int) $question['test_id'];
        $test = Test::findById($testId);

        if ($test === null) {
            http_response_code(404);
            echo 'Тест не найден.';
            return;
        }

        if (!Test::canEditQuestions($testId)) {
            http_response_code(403);
            echo 'Редактирование недоступно: по тесту уже есть попытки прохождения.';
            return;
        }

        $options = ['', '', '', ''];
        $correctOptions = [];

        foreach ($question['options'] as $index => $option) {
            if ($index >= 4) {
                break;
            }

            $options[$index] = $option['option_text'];

            if ($option['is_correct']) {
                $correctOptions[] = (string) $index;
            }
        }

        $old = [
            'question_text' => $question['question_text'],
            'question_type' => $question['question_type'],
            'options' => $options,
            'correct_options' => $correctOptions,
            'correct_answer_text' => $question['correct_answer_text'] ?? '',
        ];

        $this->renderQuestionEditor(
            $test,
            $old,
            null,
            200,
            $questionId
        );
    }


    public function storeQuestion(): void
    {
        $this->saveQuestion(false);
    }


    public function updateQuestion(): void
    {
        $this->saveQuestion(true);
    }


    private function saveQuestion(bool $isUpdate): void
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

        $questionId = null;

        if ($isUpdate) {
            $questionId = filter_var(
                $_POST['question_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if ($questionId === false || $questionId === null || $questionId <= 0) {
                http_response_code(400);
                echo 'Некорректный идентификатор вопроса.';
                return;
            }
        }

        $test = Test::findById($testId);

        if ($test === null) {
            http_response_code(404);
            echo 'Тест не найден.';
            return;
        }

        if (!Test::canEditQuestions($testId)) {
            http_response_code(403);
            echo 'Редактирование недоступно: по тесту уже есть попытки прохождения.';
            return;
        }

        if ($isUpdate) {
            $existingQuestion = Question::findById($questionId);

            if (
                $existingQuestion === null
                || (int) $existingQuestion['test_id'] !== $testId
            ) {
                http_response_code(404);
                echo 'Вопрос не найден в выбранном тесте.';
                return;
            }
        }

        $token = is_string($_POST['_csrf_token'] ?? null)
            ? $_POST['_csrf_token']
            : null;

        $rawQuestion = $_POST['question_text'] ?? '';
        $questionText = is_string($rawQuestion) ? trim($rawQuestion) : '';

        $questionType = is_string($_POST['question_type'] ?? null)
            ? $_POST['question_type']
            : 'single_choice';

        $allowedTypes = [
            'single_choice',
            'multiple_choice',
            'text',
        ];

        $rawOptions = $_POST['options'] ?? [];
        $oldOptions = ['', '', '', ''];

        if (is_array($rawOptions)) {
            foreach ($oldOptions as $index => $value) {
                if (isset($rawOptions[$index]) && is_string($rawOptions[$index])) {
                    $oldOptions[$index] = trim($rawOptions[$index]);
                }
            }
        }

        $rawCorrectOptions = $_POST['correct_options'] ?? [];
        $correctOptionValues = [];

        if (is_array($rawCorrectOptions)) {
            foreach ($rawCorrectOptions as $value) {
                if (is_string($value) || is_int($value)) {
                    $correctOptionValues[] = (string) $value;
                }
            }
        }

        $rawCorrectAnswer = $_POST['correct_answer_text'] ?? '';
        $correctAnswerText = is_string($rawCorrectAnswer)
            ? trim($rawCorrectAnswer)
            : '';

        $old = [
            'question_text' => $questionText,
            'question_type' => $questionType,
            'options' => $oldOptions,
            'correct_options' => $correctOptionValues,
            'correct_answer_text' => $correctAnswerText,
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
        } elseif (!in_array($questionType, $allowedTypes, true)) {
            $error = 'Выберите корректный тип вопроса.';
        }

        $options = [];
        $correctOptionIndexes = [];

        if ($error === null && $questionType !== 'text') {
            $emptyOptionFound = false;

            foreach ($oldOptions as $option) {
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

                $options[] = $option;
            }

            if ($error === null && count($options) < 2) {
                $error = 'Добавьте минимум два варианта ответа.';
            }

            if ($error === null) {
                foreach ($correctOptionValues as $value) {
                    $parsedIndex = filter_var($value, FILTER_VALIDATE_INT);

                    if ($parsedIndex === false || $parsedIndex < 0) {
                        $error = 'Отметьте правильные варианты ответа.';
                        break;
                    }

                    $correctOptionIndexes[] = (int) $parsedIndex;
                }
            }

            $correctOptionIndexes = array_values(
                array_unique($correctOptionIndexes)
            );

            if ($error === null) {
                foreach ($correctOptionIndexes as $index) {
                    if (!array_key_exists($index, $options)) {
                        $error = 'Правильный вариант должен быть заполнен.';
                        break;
                    }
                }
            }

            if ($error === null && $questionType === 'single_choice') {
                if (count($correctOptionIndexes) !== 1) {
                    $error = 'Для вопроса с одним ответом отметьте ровно один вариант.';
                }
            }

            if ($error === null && $questionType === 'multiple_choice') {
                if (count($correctOptionIndexes) < 2) {
                    $error = 'Для вопроса с несколькими ответами отметьте минимум два варианта.';
                }
            }
        }

        if ($error === null && $questionType === 'text') {
            if ($correctAnswerText === '') {
                $error = 'Введите правильный текстовый ответ.';
            } elseif (mb_strlen($correctAnswerText, 'UTF-8') > 500) {
                $error = 'Правильный ответ не должен превышать 500 символов.';
            }
        }

        if ($error !== null) {
            $this->renderQuestionEditor(
                $test,
                $old,
                $error,
                $statusCode,
                $questionId
            );
            return;
        }

        try {
            if ($isUpdate) {
                Question::update(
                    $questionId,
                    $testId,
                    $questionText,
                    $questionType,
                    $options,
                    $correctOptionIndexes,
                    $questionType === 'text' ? $correctAnswerText : null
                );
            } else {
                Question::create(
                    $testId,
                    $questionText,
                    $questionType,
                    $options,
                    $correctOptionIndexes,
                    $questionType === 'text' ? $correctAnswerText : null
                );
            }
        } catch (\Throwable $exception) {
            error_log($exception->getMessage());

            $this->renderQuestionEditor(
                $test,
                $old,
                'Не удалось сохранить вопрос. Попробуйте ещё раз.',
                500,
                $questionId
            );
            return;
        }

        $savedParameter = $isUpdate ? 'updated=1' : 'saved=1';

        header(
            'Location: /admin/tests/questions?id='
            . $testId
            . '&'
            . $savedParameter
        );
        exit;
    }


    private function renderQuestionEditor(
        array $test,
        array $old,
        ?string $error,
        int $statusCode,
        ?int $editingQuestionId
    ): void {
        http_response_code($statusCode);

        $testId = (int) $test['id'];
        $questions = Question::getByTestId($testId);
        $csrfToken = Csrf::getToken();
        $isEditing = $editingQuestionId !== null;
        $isPublished = $test['status'] === 'published';

        $formAction = $isEditing
            ? '/admin/tests/questions/update'
            : '/admin/tests/questions';

        $formHeading = $isEditing
            ? 'Редактировать вопрос'
            : 'Добавить вопрос';

        $submitLabel = $isEditing
            ? 'Сохранить изменения'
            : 'Сохранить вопрос';

        $notice = null;

        if (($_GET['saved'] ?? '') === '1') {
            $notice = 'Вопрос успешно добавлен.';
        } elseif (($_GET['updated'] ?? '') === '1') {
            $notice = 'Изменения вопроса сохранены.';
        }

        require dirname(__DIR__) . '/Views/admin/questions.php';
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
            $testId = Test::create(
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

        $afterSave = is_string($_POST['after_save'] ?? null)
            ? $_POST['after_save']
            : 'admin';

        if ($afterSave === 'questions') {
            header('Location: /admin/tests/questions?id=' . $testId);
            exit;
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


    public function deleteTest(): void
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
            $deleted = Test::delete($testId);
        } catch (\Throwable $exception) {
            error_log($exception->getMessage());

            header('Location: /admin?error=delete_database');
            exit;
        }

        if (!$deleted) {
            header('Location: /admin?error=not_found');
            exit;
        }

        header('Location: /admin?deleted=1');
        exit;
    }

}
