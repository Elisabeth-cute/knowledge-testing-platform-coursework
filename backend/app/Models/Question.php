<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use InvalidArgumentException;
use Throwable;

class Question
{
    /**
     * Получает вопросы теста вместе с вариантами и правильными ответами.
     * Метод используется в административной части.
     */
    public static function getByTestId(int $testId): array
    {
        $pdo = Database::getConnection();

        $sql = '
            SELECT
                q.id,
                q.question_text,
                q.question_type,
                q.correct_answer_text,
                q.image_path,
                q.position,
                ao.id AS option_id,
                ao.option_text,
                ao.is_correct,
                ao.position AS option_position
            FROM questions q
            LEFT JOIN answer_options ao
                ON ao.question_id = q.id
            WHERE q.test_id = :test_id
            ORDER BY q.position ASC, ao.position ASC
        ';

        $statement = $pdo->prepare($sql);
        $statement->execute([
            'test_id' => $testId,
        ]);

        $rows = $statement->fetchAll();
        $questions = [];

        foreach ($rows as $row) {
            $questionId = (int) $row['id'];

            if (!isset($questions[$questionId])) {
                $questions[$questionId] = [
                    'id' => $questionId,
                    'question_text' => $row['question_text'],
                    'question_type' => $row['question_type'],
                    'correct_answer_text' => $row['correct_answer_text'],
                    'image_path' => $row['image_path'],
                    'position' => (int) $row['position'],
                    'options' => [],
                ];
            }

            if ($row['option_id'] !== null) {
                $questions[$questionId]['options'][] = [
                    'id' => (int) $row['option_id'],
                    'option_text' => $row['option_text'],
                    'is_correct' => (bool) $row['is_correct'],
                    'position' => (int) $row['option_position'],
                ];
            }
        }

        return array_values($questions);
    }


    /**
     * Получает один вопрос для заполнения формы редактирования.
     */
    public static function findById(int $questionId): ?array
    {
        $pdo = Database::getConnection();

        $questionStatement = $pdo->prepare(
            'SELECT
                id,
                test_id,
                question_text,
                question_type,
                correct_answer_text,
                image_path,
                position
             FROM questions
             WHERE id = :id'
        );

        $questionStatement->execute([
            'id' => $questionId,
        ]);

        $question = $questionStatement->fetch();

        if ($question === false) {
            return null;
        }

        $optionStatement = $pdo->prepare(
            'SELECT
                id,
                option_text,
                is_correct,
                position
             FROM answer_options
             WHERE question_id = :question_id
             ORDER BY position ASC'
        );

        $optionStatement->execute([
            'question_id' => $questionId,
        ]);

        $question['options'] = [];

        foreach ($optionStatement->fetchAll() as $option) {
            $question['options'][] = [
                'id' => (int) $option['id'],
                'option_text' => $option['option_text'],
                'is_correct' => (bool) $option['is_correct'],
                'position' => (int) $option['position'],
            ];
        }

        return $question;
    }


    /**
     * Создаёт вопрос одного из поддерживаемых типов.
     * Для вопросов с вариантами $correctOptionIndexes содержит индексы
     * правильных вариантов в массиве $options.
     */
    public static function create(
        int $testId,
        string $questionText,
        string $questionType,
        array $options = [],
        array $correctOptionIndexes = [],
        ?string $correctAnswerText = null,
        ?string $imagePath = null
    ): int {
        $allowedTypes = [
            'single_choice',
            'multiple_choice',
            'text',
        ];

        if (!in_array($questionType, $allowedTypes, true)) {
            throw new InvalidArgumentException('Неизвестный тип вопроса.');
        }

        if ($questionType === 'text') {
            $correctAnswerText = trim((string) $correctAnswerText);

            if ($correctAnswerText === '') {
                throw new InvalidArgumentException(
                    'Укажите правильный текстовый ответ.'
                );
            }

            if (mb_strlen($correctAnswerText, 'UTF-8') > 500) {
                throw new InvalidArgumentException(
                    'Правильный ответ не должен превышать 500 символов.'
                );
            }

            $options = [];
            $correctOptionIndexes = [];
        } else {
            if (count($options) < 2 || count($options) > 4) {
                throw new InvalidArgumentException(
                    'Количество вариантов должно быть от 2 до 4.'
                );
            }

            $correctOptionIndexes = array_values(
                array_unique(array_map('intval', $correctOptionIndexes))
            );

            $requiredCorrectCount = $questionType === 'single_choice' ? 1 : 2;

            if (count($correctOptionIndexes) < $requiredCorrectCount) {
                throw new InvalidArgumentException(
                    $questionType === 'single_choice'
                        ? 'Выберите один правильный вариант.'
                        : 'Выберите минимум два правильных варианта.'
                );
            }

            if (
                $questionType === 'single_choice'
                && count($correctOptionIndexes) !== 1
            ) {
                throw new InvalidArgumentException(
                    'Для вопроса с одним ответом нужен ровно один правильный вариант.'
                );
            }

            foreach ($correctOptionIndexes as $index) {
                if (!array_key_exists($index, $options)) {
                    throw new InvalidArgumentException(
                        'Выбран некорректный правильный вариант.'
                    );
                }
            }

            $correctAnswerText = null;
        }

        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            self::lockEditableTest($pdo, $testId);

            $positionStatement = $pdo->prepare(
                'SELECT COALESCE(MAX(position), 0) + 1
                 FROM questions
                 WHERE test_id = :test_id'
            );

            $positionStatement->execute([
                'test_id' => $testId,
            ]);

            $questionPosition = (int) $positionStatement->fetchColumn();

            $questionStatement = $pdo->prepare(
                'INSERT INTO questions (
                    test_id,
                    question_text,
                    question_type,
                    correct_answer_text,
                    image_path,
                    position
                )
                VALUES (
                    :test_id,
                    :question_text,
                    :question_type,
                    :correct_answer_text,
                    :image_path,
                    :position
                )'
            );

            $questionStatement->execute([
                'test_id' => $testId,
                'question_text' => $questionText,
                'question_type' => $questionType,
                'correct_answer_text' => $correctAnswerText,
                'image_path' => $imagePath,
                'position' => $questionPosition,
            ]);

            $questionId = (int) $pdo->lastInsertId();

            if ($questionType !== 'text') {
                $optionStatement = $pdo->prepare(
                    'INSERT INTO answer_options (
                        question_id,
                        option_text,
                        is_correct,
                        position
                    )
                    VALUES (
                        :question_id,
                        :option_text,
                        :is_correct,
                        :position
                    )'
                );

                foreach (array_values($options) as $index => $option) {
                    $optionStatement->execute([
                        'question_id' => $questionId,
                        'option_text' => $option,
                        'is_correct' => in_array(
                            $index,
                            $correctOptionIndexes,
                            true
                        ) ? 1 : 0,
                        'position' => $index + 1,
                    ]);
                }
            }

            $pdo->commit();

            return $questionId;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $exception;
        }
    }


    /**
     * Обновляет существующий вопрос и полностью заменяет его варианты.
     * Вызывается только для тестов без попыток прохождения.
     */
    public static function update(
        int $questionId,
        int $testId,
        string $questionText,
        string $questionType,
        array $options = [],
        array $correctOptionIndexes = [],
        ?string $correctAnswerText = null,
        ?string $imagePath = null
    ): void {
        $allowedTypes = [
            'single_choice',
            'multiple_choice',
            'text',
        ];

        if (!in_array($questionType, $allowedTypes, true)) {
            throw new InvalidArgumentException('Неизвестный тип вопроса.');
        }

        if ($questionType === 'text') {
            $correctAnswerText = trim((string) $correctAnswerText);

            if ($correctAnswerText === '') {
                throw new InvalidArgumentException(
                    'Укажите правильный текстовый ответ.'
                );
            }

            if (mb_strlen($correctAnswerText, 'UTF-8') > 500) {
                throw new InvalidArgumentException(
                    'Правильный ответ не должен превышать 500 символов.'
                );
            }

            $options = [];
            $correctOptionIndexes = [];
        } else {
            if (count($options) < 2 || count($options) > 4) {
                throw new InvalidArgumentException(
                    'Количество вариантов должно быть от 2 до 4.'
                );
            }

            $correctOptionIndexes = array_values(
                array_unique(array_map('intval', $correctOptionIndexes))
            );

            $requiredCorrectCount = $questionType === 'single_choice' ? 1 : 2;

            if (count($correctOptionIndexes) < $requiredCorrectCount) {
                throw new InvalidArgumentException(
                    $questionType === 'single_choice'
                        ? 'Выберите один правильный вариант.'
                        : 'Выберите минимум два правильных варианта.'
                );
            }

            if (
                $questionType === 'single_choice'
                && count($correctOptionIndexes) !== 1
            ) {
                throw new InvalidArgumentException(
                    'Для вопроса с одним ответом нужен ровно один правильный вариант.'
                );
            }

            foreach ($correctOptionIndexes as $index) {
                if (!array_key_exists($index, $options)) {
                    throw new InvalidArgumentException(
                        'Выбран некорректный правильный вариант.'
                    );
                }
            }

            $correctAnswerText = null;
        }

        foreach ($options as $option) {
            if (!is_string($option) || trim($option) === '') {
                throw new InvalidArgumentException(
                    'Все варианты ответа должны быть заполнены.'
                );
            }

            if (mb_strlen($option, 'UTF-8') > 500) {
                throw new InvalidArgumentException(
                    'Вариант ответа не должен превышать 500 символов.'
                );
            }
        }

        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            self::lockEditableTest($pdo, $testId);

            $findStatement = $pdo->prepare(
                'SELECT id
                 FROM questions
                 WHERE id = :question_id
                    AND test_id = :test_id
                 FOR UPDATE'
            );

            $findStatement->execute([
                'question_id' => $questionId,
                'test_id' => $testId,
            ]);

            if ($findStatement->fetch() === false) {
                throw new InvalidArgumentException('Вопрос не найден в этом тесте.');
            }

            $updateStatement = $pdo->prepare(
                'UPDATE questions
                 SET question_text = :question_text,
                     question_type = :question_type,
                     correct_answer_text = :correct_answer_text,
                     image_path = :image_path
                 WHERE id = :question_id
                    AND test_id = :test_id'
            );

            $updateStatement->execute([
                'question_text' => $questionText,
                'question_type' => $questionType,
                'correct_answer_text' => $correctAnswerText,
                'image_path' => $imagePath,
                'question_id' => $questionId,
                'test_id' => $testId,
            ]);

            $deleteOptionsStatement = $pdo->prepare(
                'DELETE FROM answer_options WHERE question_id = :question_id'
            );

            $deleteOptionsStatement->execute([
                'question_id' => $questionId,
            ]);

            if ($questionType !== 'text') {
                $optionStatement = $pdo->prepare(
                    'INSERT INTO answer_options (
                        question_id,
                        option_text,
                        is_correct,
                        position
                    )
                    VALUES (
                        :question_id,
                        :option_text,
                        :is_correct,
                        :position
                    )'
                );

                foreach (array_values($options) as $index => $option) {
                    $optionStatement->execute([
                        'question_id' => $questionId,
                        'option_text' => $option,
                        'is_correct' => in_array(
                            $index,
                            $correctOptionIndexes,
                            true
                        ) ? 1 : 0,
                        'position' => $index + 1,
                    ]);
                }
            }

            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $exception;
        }
    }


    /**
     * Оставлен для совместимости со старым способом создания вопроса.
     */
    public static function createWithOptions(
        int $testId,
        string $questionText,
        array $options,
        int $correctOptionIndex
    ): int {
        return self::create(
            $testId,
            $questionText,
            'single_choice',
            $options,
            [$correctOptionIndex]
        );
    }


    /**
     * Блокирует строку теста и повторно проверяет возможность изменения.
     * Это не позволяет одновременно начать прохождение и изменить вопросы.
     */
    private static function lockEditableTest(\PDO $pdo, int $testId): void
    {
        $testStatement = $pdo->prepare(
            'SELECT status
             FROM tests
             WHERE id = :test_id
             FOR UPDATE'
        );

        $testStatement->execute([
            'test_id' => $testId,
        ]);

        $test = $testStatement->fetch();

        if (
            $test === false
            || !in_array($test['status'], ['draft', 'published'], true)
        ) {
            throw new InvalidArgumentException(
                'Тест не найден или его редактирование недоступно.'
            );
        }

        $attemptStatement = $pdo->prepare(
            'SELECT COUNT(*)
             FROM test_attempts
             WHERE test_id = :test_id'
        );

        $attemptStatement->execute([
            'test_id' => $testId,
        ]);

        if ((int) $attemptStatement->fetchColumn() > 0) {
            throw new InvalidArgumentException(
                'Нельзя менять вопросы после начала прохождения теста.'
            );
        }
    }


    /**
     * Получает вопросы для прохождения без признаков правильных ответов.
     */
    public static function getForTaking(int $testId): array
    {
        $pdo = Database::getConnection();

        $sql = '
            SELECT
                q.id,
                q.question_text,
                q.question_type,
                q.image_path,
                q.position,
                ao.id AS option_id,
                ao.option_text,
                ao.position AS option_position
            FROM questions q
            LEFT JOIN answer_options ao
                ON ao.question_id = q.id
            WHERE q.test_id = :test_id
            ORDER BY q.position ASC, ao.position ASC
        ';

        $statement = $pdo->prepare($sql);
        $statement->execute([
            'test_id' => $testId,
        ]);

        $rows = $statement->fetchAll();
        $questions = [];

        foreach ($rows as $row) {
            $questionId = (int) $row['id'];

            if (!isset($questions[$questionId])) {
                $questions[$questionId] = [
                    'id' => $questionId,
                    'question_text' => $row['question_text'],
                    'question_type' => $row['question_type'],
                    'image_path' => $row['image_path'],
                    'position' => (int) $row['position'],
                    'options' => [],
                ];
            }

            if ($row['option_id'] !== null) {
                $questions[$questionId]['options'][] = [
                    'id' => (int) $row['option_id'],
                    'option_text' => $row['option_text'],
                    'position' => (int) $row['option_position'],
                ];
            }
        }

        return array_values($questions);
    }
}
