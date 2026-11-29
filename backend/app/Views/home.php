<?php

declare(strict_types=1);

$user = $_SESSION['user'] ?? null;
$isAuthenticated = is_array($user) && isset($user['id']);

$escape = static function ($value): string {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
        );
};

$questionWord = static function (int $count): string {
    $lastTwoDigits = $count % 100;
    $lastDigit = $count % 10;

    if ($lastTwoDigits >= 11 && $lastTwoDigits <= 14) {
        return 'вопросов';
    }

    if ($lastDigit === 1) {
        return 'вопрос';
    }

    if ($lastDigit >= 2 && $lastDigit <= 4) {
        return 'вопроса';
    }

    return 'вопросов';
};

?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Каталог тестов — Knowly</title>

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
            <a href="#catalog">Каталог</a>
            <a href="#how-it-works">Как это работает</a>
            <a href="#about">О проекте</a>
        </nav>

        <div class="header-actions">

            <?php if ($isAuthenticated): ?>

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

            <?php else: ?>

                <a href="/login" class="login-link">Войти</a>

                <a href="/register" class="button button-small">
                    Регистрация
                </a>

            <?php endif; ?>

        </div>

    </div>
</header>


<main>

    <section class="catalog-page" id="catalog">

        <div class="container">

            <div class="catalog-heading">

                <span class="eyebrow">KNOWLEDGE TESTING PLATFORM</span>

                <h1>Каталог тестов</h1>

                <p>
                    Выбирай интересующую тему, проверяй свои знания
                    и отслеживай результаты.
                </p>

            </div>


            <form action="/" method="GET" class="catalog-filters">

                <div class="filter-group">

                    <label for="search">Поиск по названию</label>

                    <input
                        type="search"
                        id="search"
                        name="search"
                        value="<?= $escape($search) ?>"
                        placeholder="Например, PHP или SQL"
                    >

                </div>


                <div class="filter-group">

                    <label for="category">Категория</label>

                    <select id="category" name="category">

                        <option value="">Все категории</option>

                        <?php foreach ($categories as $category): ?>

                            <option
                                value="<?= (int) $category['id'] ?>"
                                <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>
                            >
                                <?= $escape($category['name']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <div class="filter-actions">

                    <button type="submit" class="button">
                        Найти
                    </button>

                    <a href="/" class="reset-link">
                        Сбросить
                    </a>

                </div>

            </form>


            <div class="catalog-results">

                <div class="results-heading">

                    <h2>Доступные тесты</h2>

                    <span>
                        Найдено: <?= count($tests) ?>
                    </span>

                </div>


                <?php if (empty($tests)): ?>

                    <div class="empty-state">

                        <h3>Пока здесь нет тестов</h3>

                        <p>
                            Опубликованные тесты появятся в этом разделе.
                            Попробуй изменить параметры поиска.
                        </p>

                    </div>

                <?php else: ?>

                    <div class="test-grid">

                        <?php foreach ($tests as $test): ?>

                            <article class="test-card">

                                <span class="test-category">
                                    <?= $escape($test['category_name']) ?>
                                </span>

                                <h3>
                                    <?= $escape($test['title']) ?>
                                </h3>

                                <p class="test-description">
                                    <?= $escape(
                                        $test['description'] ?: 'Описание пока не добавлено.'
                                    ) ?>
                                </p>

                                <div class="test-meta">

                                    <span>
                                        <?= (int) $test['question_count'] ?>
                                        <?= $questionWord((int) $test['question_count']) ?>
                                    </span>

                                    <?php if ($test['time_limit_minutes'] !== null): ?>

                                        <span>
                                            <?= (int) $test['time_limit_minutes'] ?>
                                            мин.
                                        </span>

                                    <?php endif; ?>

                                </div>

                                <a
                                    href="/test?id=<?= (int) $test['id'] ?>"
                                    class="button test-button"
                                >
                                    Пройти тест
                                </a>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    </section>


    <section class="how-it-works" id="how-it-works">

        <div class="container">

            <div class="section-heading">

                <div>
                    <span class="eyebrow">ПОРЯДОК РАБОТЫ</span>
                    <h2>Как это работает?</h2>
                </div>

            </div>


            <div class="steps-grid">

                <article class="step-card">
                    <span class="step-number">01 / ВЫБОР</span>
                    <h3>Выбери тест</h3>
                    <p>
                        Найди подходящую тему в каталоге платформы.
                    </p>
                </article>

                <article class="step-card">
                    <span class="step-number">02 / ПРОВЕРКА</span>
                    <h3>Ответь на вопросы</h3>
                    <p>
                        Пройди тест и проверь свои знания.
                    </p>
                </article>

                <article class="step-card">
                    <span class="step-number">03 / РЕЗУЛЬТАТ</span>
                    <h3>Изучи результат</h3>
                    <p>
                        Посмотри количество правильных ответов.
                    </p>
                </article>

            </div>

        </div>

    </section>


    <section class="about" id="about">

        <div class="container about-content">

            <div>
                <span class="eyebrow">О ПРОЕКТЕ</span>
                <h2>Knowly — платформа для проверки знаний.</h2>
            </div>

            <p>
                Проект предназначен для создания и прохождения
                тестов с последующим сохранением результатов.
                Он помогает самостоятельно оценивать уровень
                знаний и определять темы, требующие повторения.
            </p>

        </div>

    </section>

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