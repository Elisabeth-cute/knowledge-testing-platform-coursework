<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use InvalidArgumentException;
use Throwable;

class Question
{
    public static function getByTestId(int $testId): array
    {
        $pdo = Database::getConnection();

        $sql = '
            SELECT
                q.id,
                q.question_text,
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
                    'position' => (int) $row['position'],
                    'options' => [],
                ];
            }

            if ($row['option_id'] !== null) {
                $questions[$questionId]['options'][] = [
                    'id' => (int) $row['option_id'],
                    'option_text' => $row['option_text'],
                    'is_correct' => (bool) $row['is_correct'],
                ];
            }
        }

        return array_values($questions);
    }


    public static function createWithOptions(
        int $testId,
        string $questionText,
        array $options,
        int $correctOptionIndex
    ): int {

        if (count($options) < 2 || count($options) > 4) {
            throw new InvalidArgumentException(
                'Количество вариантов должно быть от 2 до 4.'
            );
        }

        if (
            $correctOptionIndex < 0
            || $correctOptionIndex >= count($options)
        ) {
            throw new InvalidArgumentException(
                'Необходимо выбрать правильный вариант ответа.'
            );
        }

        $pdo = Database::getConnection();

        $pdo->beginTransaction();

        try {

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
                    position
                )
                VALUES (
                    :test_id,
                    :question_text,
                    :position
                )'
            );

            $questionStatement->execute([
                'test_id' => $testId,
                'question_text' => $questionText,
                'position' => $questionPosition,
            ]);

            $questionId = (int) $pdo->lastInsertId();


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

            foreach ($options as $index => $option) {

                $optionStatement->execute([
                    'question_id' => $questionId,
                    'option_text' => $option,
                    'is_correct' => $index === $correctOptionIndex ? 1 : 0,
                    'position' => $index + 1,
                ]);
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
    
    
    public static function getForTaking(int $testId): array
    {
        $pdo = Database::getConnection();
        
        $sql = '
        SELECT
            q.id,
            q.question_text,
            q.position,
            ao.id AS option_id,
            ao.option_text,
            ao.position AS option_position
        FROM questions q
        INNER JOIN answer_options ao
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
                    'position' => (int) $row['position'],
                    'options' => [],
                ];
            }
            
            $questions[$questionId]['options'][] = [
                'id' => (int) $row['option_id'],
                'option_text' => $row['option_text'],
                'position' => (int) $row['option_position'],
            ];
        }
        
        return array_values($questions);
    }
    
}
