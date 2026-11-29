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
     */
    public static function getSavedAnswers(int $attemptId): array
    {
        $pdo = Database::getConnection();

        $statement = $pdo->prepare(
            'SELECT question_id, answer_option_id
             FROM user_answers
             WHERE attempt_id = :attempt_id'
        );

        $statement->execute([
            'attempt_id' => $attemptId,
        ]);

        $rows = $statement->fetchAll();

        $answers = [];

        foreach ($rows as $row) {
            $answers[(int) $row['question_id']] =
                (int) $row['answer_option_id'];
        }

        return $answers;
    }


    /**
     * Сохраняет или изменяет ответ пользователя.
     */
    public static function saveAnswer(
        int $attemptId,
        int $userId,
        int $questionId,
        int $optionId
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

                if (
                    (int) $attempt['elapsed_seconds']
                    >= $timeLimitSeconds
                ) {
                    throw new RuntimeException(
                        'time_expired'
                    );
                }
            }


            $optionStatement = $pdo->prepare(
                'SELECT ao.is_correct
                 FROM answer_options ao
                 INNER JOIN questions q
                    ON q.id = ao.question_id
                 WHERE ao.id = :option_id
                    AND q.id = :question_id
                    AND q.test_id = :test_id'
            );

            $optionStatement->execute([
                'option_id' => $optionId,
                'question_id' => $questionId,
                'test_id' => $attempt['test_id'],
            ]);

            $option = $optionStatement->fetch();

            if ($option === false) {
                throw new InvalidArgumentException(
                    'Выбранный вариант ответа не существует.'
                );
            }


            $isCorrect = (bool) $option['is_correct'];

            $answerStatement = $pdo->prepare(
                'INSERT INTO user_answers (
                    attempt_id,
                    question_id,
                    answer_option_id,
                    is_correct,
                    answered_at
                )
                VALUES (
                    :attempt_id,
                    :question_id,
                    :answer_option_id,
                    :is_correct,
                    CURRENT_TIMESTAMP
                )
                ON DUPLICATE KEY UPDATE
                    answer_option_id = :updated_option_id,
                    is_correct = :updated_is_correct,
                    answered_at = CURRENT_TIMESTAMP'
            );

            $answerStatement->execute([
                'attempt_id' => $attemptId,
                'question_id' => $questionId,
                'answer_option_id' => $optionId,
                'is_correct' => $isCorrect ? 1 : 0,
                'updated_option_id' => $optionId,
                'updated_is_correct' => $isCorrect ? 1 : 0,
            ]);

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
