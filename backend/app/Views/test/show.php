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

    <title><?= $escape($test['title']) ?> — Knowly</title>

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
            Вернуться в каталог
        </a>

    </div>

</header>


<main class="test-intro-page">

    <div class="container">

        <section class="test-intro-card">

            <span class="eyebrow">
                <?= $escape($test['category_name']) ?>
            </span>

            <h1>
                <?= $escape($test['title']) ?>
            </h1>

            <p class="test-intro-description">
                <?= $escape(
                    $test['description'] ?? 'Описание теста пока не добавлено.'
                ) ?>
            </p>


            <div class="test-info-grid">

                <div class="test-info-item">

                    <span>Количество вопросов</span>

                    <strong>
                        <?= (int) $test['question_count'] ?>
                    </strong>

                </div>


                <div class="test-info-item">

                    <span>Ограничение времени</span>

                    <strong>

                        <?php if ($test['time_limit_minutes'] !== null): ?>

                            <?= (int) $test['time_limit_minutes'] ?> минут

                        <?php else: ?>

                            Без ограничения

                        <?php endif; ?>

                    </strong>

                </div>

            </div>


            <?php if ($error !== null): ?>

                <div class="auth-error">
                    <?= $escape($error) ?>
                </div>

            <?php endif; ?>


            <div class="test-instructions">

                <h2>Перед началом</h2>

                <p>
                    Внимательно прочитай каждый вопрос и выбери
                    один правильный вариант ответа.
                </p>

                <p>
                    Ты сможешь возвращаться к предыдущим вопросам
                    и изменять свои ответы.
                </p>

                <?php if ($test['time_limit_minutes'] !== null): ?>

                    <p>
                        После истечения времени тест будет автоматически
                        завершён.
                    </p>

                <?php endif; ?>

            </div>


            <?php if ($isAuthenticated): ?>

                <form action="/test/start" method="POST">

                    <input
                        type="hidden"
                        name="_csrf_token"
                        value="<?= $escape($csrfToken) ?>"
                    >

                    <input
                        type="hidden"
                        name="test_id"
                        value="<?= (int) $test['id'] ?>"
                    >

                    <button type="submit" class="button test-start-button">
                        Начать тест
                    </button>

                </form>

            <?php else: ?>

                <a href="/login" class="button test-start-button">
                    Войти, чтобы начать тест
                </a>

            <?php endif; ?>

        </section>

    </div>

</main>

</body>
</html>
