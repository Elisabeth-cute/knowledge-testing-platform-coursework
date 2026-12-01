<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class Attempt
{
    /**
     * Создаёт новую попытку прохождения теста.
     */
    public static function start(int $userId, int $testId): int
    {
        $pdo = Database::getConnection();

        $pdo->beginTransaction();

        try {
            $testStatement = $pdo->prepare(
                'SELECT id, time_limit_minutes
                 FROM tests
                 WHERE id = :test_id
                    AND status = "published"
                 FOR UPDATE'
            );

            $testStatement->execute([
                'test_id' => $testId,
            ]);

            $test = $testStatement->fetch();

            if ($test === false) {
                throw new InvalidArgumentException(
                    'Опубликованный тест не найден.'
                );
            }


            $countStatement = $pdo->prepare(
                'SELECT COUNT(*)
                 FROM questions
                 WHERE test_id = :test_id'
            );

            $countStatement->execute([
                'test_id' => $testId,
            ]);

            $questionCount = (int) $countStatement->fetchColumn();

            if ($questionCount === 0) {
                throw new RuntimeException(
                    'В тесте нет вопросов.'
                );
            }


            $insertStatement = $pdo->prepare(
                'INSERT INTO test_attempts (
                    user_id,
                    test_id,
                    status,
                    total_questions
                )
                VALUES (
                    :user_id,
                    :test_id,
                    "in_progress",
                    :total_questions
                )'
            );

            $insertStatement->execute([
                'user_id' => $userId,
                'test_id' => $testId,
                'total_questions' => $questionCount,
            ]);

            $attemptId = (int) $pdo->lastInsertId();

            $pdo->commit();

            return $attemptId;

        } catch (Throwable $exception) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $exception;
        }
    }
    /**
     * Получает попытку конкретного пользователя.
     */
    public static function findForUser(
        int $attemptId,
        int $userId
        ): ?array {
            $pdo = Database::getConnection();

            $sql = '
            SELECT
                a.id,
                a.user_id,
                a.test_id,
                a.status,
                a.score,
                a.correct_answers,
                a.total_questions,
                a.started_at,
                a.completed_at,
                t.title,
                t.time_limit_minutes,
                CASE
                    WHEN t.time_limit_minutes IS NULL THEN NULL
                    ELSE GREATEST(
                        CAST(t.time_limit_minutes AS SIGNED) * 60
                        - TIMESTAMPDIFF(
                            SECOND,
                            a.started_at,
                            CURRENT_TIMESTAMP
                        ),
                        0
                    )
                END AS remaining_seconds
            FROM test_attempts a
            INNER JOIN tests t
                ON t.id = a.test_id
            WHERE a.id = :attempt_id
                AND a.user_id = :user_id
        ';

            $statement = $pdo->prepare($sql);

            $statement->execute([
                'attempt_id' => $attemptId,
                'user_id' => $userId,
            ]);

            $attempt = $statement->fetch();

            if ($attempt === false) {
                return null;
            }

            return $attempt;
    }

    /**
     * Получает сохранённые ответы пользователя.
     * Поддерживает старые записи с answer_option_id и новые наборы вариантов.
     */
    public static function getSavedAnswers(int $attemptId): array
    {
        $pdo = Database::getConnection();

        $statement = $pdo->prepare(
            'SELECT id, question_id, answer_option_id, text_answer
             FROM user_answers
             WHERE attempt_id = :attempt_id'
        );

        $statement->execute([
            'attempt_id' => $attemptId,
        ]);

        $answers = [];

        foreach ($statement->fetchAll() as $row) {
            $questionId = (int) $row['question_id'];

            $answers[$questionId] = [
                'user_answer_id' => (int) $row['id'],
                'option_ids' => [],
                'text_answer' => (string) ($row['text_answer'] ?? ''),
            ];

            // Старые и новые одиночные ответы продолжают читаться из основной таблицы.
            if ($row['answer_option_id'] !== null) {
                $answers[$questionId]['option_ids'][] =
                    (int) $row['answer_option_id'];
            }
        }

        $optionsStatement = $pdo->prepare(
            'SELECT
                ua.question_id,
                uao.answer_option_id
             FROM user_answer_options uao
             INNER JOIN user_answers ua
                ON ua.id = uao.user_answer_id
             WHERE ua.attempt_id = :attempt_id'
        );

        $optionsStatement->execute([
            'attempt_id' => $attemptId,
        ]);

        foreach ($optionsStatement->fetchAll() as $row) {
            $questionId = (int) $row['question_id'];

            if (!isset($answers[$questionId])) {
                continue;
            }

            $answers[$questionId]['option_ids'][] =
                (int) $row['answer_option_id'];
        }

        foreach ($answers as &$answer) {
            $answer['option_ids'] = array_values(
                array_unique($answer['option_ids'])
            );
        }
        unset($answer);

        return $answers;
    }


    /**
     * Сохраняет ответ на одиночный, множественный или текстовый вопрос.
     * Для вопросов с вариантами используется массив идентификаторов.
     */
    public static function saveAnswer(
        int $attemptId,
        int $userId,
        int $questionId,
        array $optionIds = [],
        ?string $textAnswer = null
    ): void {
        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            $attemptStatement = $pdo->prepare(
                'SELECT
                    a.id,
                    a.test_id,
                    a.status,
                    t.time_limit_minutes,
                    TIMESTAMPDIFF(
                        SECOND,
                        a.started_at,
                        CURRENT_TIMESTAMP
                    ) AS elapsed_seconds
                 FROM test_attempts a
                 INNER JOIN tests t
                    ON t.id = a.test_id
                 WHERE a.id = :attempt_id
                    AND a.user_id = :user_id
                 FOR UPDATE'
            );

            $attemptStatement->execute([
                'attempt_id' => $attemptId,
                'user_id' => $userId,
            ]);

            $attempt = $attemptStatement->fetch();

            if ($attempt === false) {
                throw new InvalidArgumentException(
                    'Попытка прохождения не найдена.'
                );
            }

            if ($attempt['status'] !== 'in_progress') {
                throw new RuntimeException(
                    'Попытка уже завершена.'
                );
            }

            if ($attempt['time_limit_minutes'] !== null) {
                $timeLimitSeconds =
                    (int) $attempt['time_limit_minutes'] * 60;

                if ((int) $attempt['elapsed_seconds'] >= $timeLimitSeconds) {
                    throw new RuntimeException('time_expired');
                }
            }

            $questionStatement = $pdo->prepare(
                'SELECT question_type, correct_answer_text
                 FROM questions
                 WHERE id = :question_id
                    AND test_id = :test_id'
            );

            $questionStatement->execute([
                'question_id' => $questionId,
                'test_id' => $attempt['test_id'],
            ]);

            $question = $questionStatement->fetch();

            if ($question === false) {
                throw new InvalidArgumentException(
                    'Вопрос не принадлежит этому тесту.'
                );
            }

            $questionType = $question['question_type'];
            $optionIds = array_values(array_unique(array_map('intval', $optionIds)));
            $storedOptionId = null;
            $storedTextAnswer = null;
            $isCorrect = false;

            if ($questionType === 'text') {
                if ($optionIds !== []) {
                    throw new InvalidArgumentException(
                        'Для текстового вопроса нельзя выбирать варианты.'
                    );
                }

                $textAnswer = trim($textAnswer ?? '');

                if (mb_strlen($textAnswer, 'UTF-8') > 500) {
                    throw new InvalidArgumentException(
                        'Ответ не должен превышать 500 символов.'
                    );
                }

                $storedTextAnswer = $textAnswer;

                $correctAnswer = trim(
                    (string) ($question['correct_answer_text'] ?? '')
                );

                if ($textAnswer !== '' && $correctAnswer !== '') {
                    $isCorrect = mb_strtolower($textAnswer, 'UTF-8')
                        === mb_strtolower($correctAnswer, 'UTF-8');
                }
            } elseif (
                $questionType === 'single_choice'
                || $questionType === 'multiple_choice'
            ) {
                if ($textAnswer !== null && trim($textAnswer) !== '') {
                    throw new InvalidArgumentException(
                        'Для этого вопроса нужно выбрать вариант ответа.'
                    );
                }

                if (
                    $questionType === 'single_choice'
                    && count($optionIds) > 1
                ) {
                    throw new InvalidArgumentException(
                        'Для этого вопроса можно выбрать только один вариант.'
                    );
                }

                $optionsStatement = $pdo->prepare(
                    'SELECT id, is_correct
                     FROM answer_options
                     WHERE question_id = :question_id'
                );

                $optionsStatement->execute([
                    'question_id' => $questionId,
                ]);

                $questionOptions = [];
                $correctOptionIds = [];

                foreach ($optionsStatement->fetchAll() as $option) {
                    $optionId = (int) $option['id'];
                    $questionOptions[$optionId] = (bool) $option['is_correct'];

                    if ((bool) $option['is_correct']) {
                        $correctOptionIds[] = $optionId;
                    }
                }

                foreach ($optionIds as $optionId) {
                    if (!array_key_exists($optionId, $questionOptions)) {
                        throw new InvalidArgumentException(
                            'Выбранный вариант ответа не принадлежит вопросу.'
                        );
                    }
                }

                if ($questionType === 'single_choice') {
                    if (count($optionIds) === 1) {
                        $storedOptionId = $optionIds[0];
                        $isCorrect = $questionOptions[$storedOptionId];
                    }
                } else {
                    sort($optionIds);
                    sort($correctOptionIds);

                    $isCorrect = $optionIds !== []
                        && $optionIds === $correctOptionIds;
                }
            } else {
                throw new InvalidArgumentException('Неизвестный тип вопроса.');
            }

            $answerStatement = $pdo->prepare(
                'INSERT INTO user_answers (
                    attempt_id,
                    question_id,
                    answer_option_id,
                    text_answer,
                    is_correct,
                    answered_at
                )
                VALUES (
                    :attempt_id,
                    :question_id,
                    :answer_option_id,
                    :text_answer,
                    :is_correct,
                    CURRENT_TIMESTAMP
                )
                ON DUPLICATE KEY UPDATE
                    answer_option_id = :updated_option_id,
                    text_answer = :updated_text_answer,
                    is_correct = :updated_is_correct,
                    answered_at = CURRENT_TIMESTAMP'
            );

            $answerStatement->execute([
                'attempt_id' => $attemptId,
                'question_id' => $questionId,
                'answer_option_id' => $storedOptionId,
                'text_answer' => $storedTextAnswer,
                'is_correct' => $isCorrect ? 1 : 0,
                'updated_option_id' => $storedOptionId,
                'updated_text_answer' => $storedTextAnswer,
                'updated_is_correct' => $isCorrect ? 1 : 0,
            ]);

            $idStatement = $pdo->prepare(
                'SELECT id
                 FROM user_answers
                 WHERE attempt_id = :attempt_id
                    AND question_id = :question_id'
            );

            $idStatement->execute([
                'attempt_id' => $attemptId,
                'question_id' => $questionId,
            ]);

            $userAnswerId = (int) $idStatement->fetchColumn();

            $deleteOptionsStatement = $pdo->prepare(
                'DELETE FROM user_answer_options
                 WHERE user_answer_id = :user_answer_id'
            );

            $deleteOptionsStatement->execute([
                'user_answer_id' => $userAnswerId,
            ]);

            if ($questionType === 'multiple_choice' && $optionIds !== []) {
                $insertOptionStatement = $pdo->prepare(
                    'INSERT INTO user_answer_options (
                        user_answer_id,
                        answer_option_id
                    )
                    VALUES (
                        :user_answer_id,
                        :answer_option_id
                    )'
                );

                foreach ($optionIds as $optionId) {
                    $insertOptionStatement->execute([
                        'user_answer_id' => $userAnswerId,
                        'answer_option_id' => $optionId,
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
     * Завершает попытку и рассчитывает результат.
     */
    public static function finish(
        int $attemptId,
        int $userId
    ): array {
        $pdo = Database::getConnection();

        $pdo->beginTransaction();

        try {
            $attemptStatement = $pdo->prepare(
                'SELECT
                    id,
                    status,
                    total_questions
                 FROM test_attempts
                 WHERE id = :attempt_id
                    AND user_id = :user_id
                 FOR UPDATE'
            );

            $attemptStatement->execute([
                'attempt_id' => $attemptId,
                'user_id' => $userId,
            ]);

            $attempt = $attemptStatement->fetch();

            if ($attempt === false) {
                throw new InvalidArgumentException(
                    'Попытка прохождения не найдена.'
                );
            }

            if ($attempt['status'] === 'completed') {
                $pdo->commit();

                return self::getResult($attemptId, $userId);
            }


            $correctStatement = $pdo->prepare(
                'SELECT COUNT(*)
                 FROM user_answers
                 WHERE attempt_id = :attempt_id
                    AND is_correct = 1'
            );

            $correctStatement->execute([
                'attempt_id' => $attemptId,
            ]);

            $correctAnswers = (int) $correctStatement->fetchColumn();

            $totalQuestions = (int) $attempt['total_questions'];

            $score = 0.00;

            if ($totalQuestions > 0) {
                $score = round(
                    ($correctAnswers / $totalQuestions) * 100,
                    2
                );
            }


            $updateStatement = $pdo->prepare(
                'UPDATE test_attempts
                 SET
                    status = "completed",
                    score = :score,
                    correct_answers = :correct_answers,
                    completed_at = CURRENT_TIMESTAMP
                 WHERE id = :attempt_id'
            );

            $updateStatement->execute([
                'score' => $score,
                'correct_answers' => $correctAnswers,
                'attempt_id' => $attemptId,
            ]);

            $pdo->commit();

            return self::getResult($attemptId, $userId);

        } catch (Throwable $exception) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $exception;
        }
    }


    /**
     * Получает итоговый результат пользователя.
     */
    public static function getResult(
        int $attemptId,
        int $userId
    ): array {
        $pdo = Database::getConnection();

        $sql = '
            SELECT
                a.id,
                a.test_id,
                a.score,
                a.correct_answers,
                a.total_questions,
                a.started_at,
                a.completed_at,
                t.title
            FROM test_attempts a
            INNER JOIN tests t
                ON t.id = a.test_id
            WHERE a.id = :attempt_id
                AND a.user_id = :user_id
                AND a.status = "completed"
        ';

        $statement = $pdo->prepare($sql);

        $statement->execute([
            'attempt_id' => $attemptId,
            'user_id' => $userId,
        ]);

        $result = $statement->fetch();

        if ($result === false) {
            throw new InvalidArgumentException(
                'Завершённый результат не найден.'
            );
        }

        return $result;
    }

    /**
     * Получает историю завершённых попыток пользователя.
     */
    public static function getHistoryForUser(int $userId): array
    {
        $pdo = Database::getConnection();

        $sql = '
            SELECT
                a.id,
                a.score,
                a.correct_answers,
                a.total_questions,
                a.started_at,
                a.completed_at,
                t.title
            FROM test_attempts a
            INNER JOIN tests t
                ON t.id = a.test_id
            WHERE a.user_id = :user_id
                AND a.status = "completed"
            ORDER BY a.completed_at DESC, a.id DESC
        ';

        $statement = $pdo->prepare($sql);

        $statement->execute([
            'user_id' => $userId,
        ]);

        return $statement->fetchAll();
    }
}
