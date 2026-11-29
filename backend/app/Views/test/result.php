<?php

declare(strict_types=1);

$escape = static function ($value): string {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
};

$score = (float) $result['score'];
$correctAnswers = (int) $result['correct_answers'];
$totalQuestions = (int) $result['total_questions'];

?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Результат теста — Knowly</title>

    <script src="/assets/js/theme.js"></script>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>

<body>

<header class="header">

    <div class="container header-content">

        <a href="/" class="logo">
            <span class="logo-icon">K</span>
            <span>knowly</span>
        </a>

        <a href="/" class="login-link">
            В каталог
        </a>

    </div>

</header>


<main class="result-page">

    <div class="container">

        <section class="result-card">

            <span class="eyebrow">
                KNOWLY / TEST RESULT
            </span>

            <h1>Тест завершён!</h1>

            <p class="result-test-title">
                <?= $escape($result['title']) ?>
            </p>


            <div class="result-score">

                <strong>
                    <?= number_format($score, 2, ',', ' ') ?>%
                </strong>

                <span>
                    Правильных ответов
                </span>

            </div>


            <div class="result-details">

                <div class="result-detail-item">

                    <span>Правильно</span>

                    <strong>
                        <?= $correctAnswers ?>
                    </strong>

                </div>


                <div class="result-detail-item">

                    <span>Всего вопросов</span>

                    <strong>
                        <?= $totalQuestions ?>
                    </strong>

                </div>


                <div class="result-detail-item">

                    <span>Неправильно или без ответа</span>

                    <strong>
                        <?= $totalQuestions - $correctAnswers ?>
                    </strong>

                </div>

            </div>


            <p class="result-message">

                <?php if ($score >= 90): ?>

                    Отличный результат! Ты прекрасно справился.

                <?php elseif ($score >= 70): ?>

                    Хорошая работа! Основная часть материала усвоена.

                <?php elseif ($score >= 50): ?>

                    Неплохой результат. Есть темы, которые стоит повторить.

                <?php else: ?>

                    Стоит ещё раз повторить материал и попробовать снова.

                <?php endif; ?>

            </p>


            <a href="/" class="button result-button">
                Вернуться в каталог
            </a>

        </section>

    </div>

</main>

</body>
</html>
