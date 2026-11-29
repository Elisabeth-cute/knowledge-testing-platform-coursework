<?php

declare(strict_types=1);

$escape = static function ($value): string {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
        );
};

?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Профиль — Knowly</title>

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

        <nav class="navigation">
            <a href="/">Каталог</a>
        </nav>

        <div class="header-actions">

            <a
                href="/profile"
                class="user-greeting profile-link"
                title="Открыть профиль"
            >
                <?= $escape($user['name'] ?? 'Пользователь') ?>
            </a>

            <form action="/logout" method="POST" class="logout-form">

                <input
                    type="hidden"
                    name="_csrf_token"
                    value="<?= $escape(\App\Core\Csrf::getToken()) ?>"
                >

                <button
                    type="submit"
                    class="button button-small button-outline"
                >
                    Выйти
                </button>

            </form>

        </div>

    </div>
</header>


<main class="profile-page">

    <div class="container">

        <div class="profile-heading">

            <span class="eyebrow">ЛИЧНЫЙ КАБИНЕТ</span>

            <h1>Профиль</h1>

            <p>
                Здесь собрана история пройденных тобой тестов.
            </p>

        </div>


        <section class="history-section">

            <div class="history-section-heading">

                <h2>История прохождений</h2>

                <span>
                    Всего: <?= count($history) ?>
                </span>

            </div>


            <?php if (empty($history)): ?>

                <div class="profile-empty-state">

                    <h3>Пока нет завершённых тестов</h3>

                    <p>
                        Пройди первый тест, и здесь появится
                        информация о твоём результате.
                    </p>

                    <a href="/" class="button">
                        Перейти к каталогу
                    </a>

                </div>

            <?php else: ?>

                <div class="history-list">

                    <?php foreach ($history as $attempt): ?>

                        <?php
                        $score = number_format(
                            (float) $attempt['score'],
                            2,
                            ',',
                            ''
                        );

                        $score = rtrim(rtrim($score, '0'), ',');
                        ?>

                        <article class="history-card">

                            <div class="history-card-main">

                                <h3>
                                    <?= $escape($attempt['title']) ?>
                                </h3>

                                <span class="history-date">
                                    Завершён:
                                    <?= $escape(
                                        date(
                                            'd.m.Y в H:i',
                                            strtotime($attempt['completed_at'])
                                        )
                                    ) ?>
                                </span>

                            </div>


                            <div class="history-card-result">

                                <span class="history-score">
                                    <?= $escape($score) ?>%
                                </span>

                                <span class="history-answers">
                                    Правильных ответов:
                                    <?= (int) $attempt['correct_answers'] ?>
                                    из
                                    <?= (int) $attempt['total_questions'] ?>
                                </span>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

    </div>

</main>


<footer class="footer">

    <div class="container footer-content">

        <a href="/" class="logo">
            <span class="logo-icon">K</span>
            <span>knowly</span>
        </a>

        <span>© 2026 Knowly</span>

    </div>

</footer>

</body>
</html>