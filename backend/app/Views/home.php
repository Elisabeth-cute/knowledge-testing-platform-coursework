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
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Knowly — проверка знаний</title>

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

                <span class="user-greeting">
                    <?= $escape($user['name'] ?? 'Пользователь') ?>
                </span>

                <form action="/logout" method="POST" class="logout-form">
                    <input
                        type="hidden"
                        name="_csrf_token"
                        value="<?= $escape(\App\Core\Csrf::getToken()) ?>"
                    >

                    <button type="submit" class="button button-small button-outline">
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

    <section class="hero">
        <div class="container hero-content">

            <div class="hero-text">

                <span class="eyebrow">
                    KNOWLEDGE TESTING PLATFORM
                </span>

                <h1>
                    Не просто учи.
                    <span>Проверяй, что знаешь.</span>
                </h1>

                <p>
                    Проверяй свои знания в программировании,
                    базах данных и других направлениях.
                    Выбирай тему и находи то, что стоит повторить.
                </p>

                <div class="hero-actions">
                    <a href="#catalog" class="button">
                        Посмотреть направления
                    </a>

                    <a href="#how-it-works" class="text-link">
                        Как это работает →
                    </a>
                </div>

                <p class="hero-caption">
                    Платформа для самостоятельной проверки знаний
                </p>

            </div>

            <aside class="hero-aside">

                <span class="aside-label">ПОДХОД KNOWLY</span>

                <h2>Знания нужно не только получать, но и проверять.</h2>

                <div class="aside-step">
                    <span>01</span>
                    <div>
                        <strong>Выбери направление</strong>
                        <p>Начни с интересующей тебя темы.</p>
                    </div>
                </div>

                <div class="aside-step">
                    <span>02</span>
                    <div>
                        <strong>Ответь на вопросы</strong>
                        <p>Проверь, насколько хорошо знаешь материал.</p>
                    </div>
                </div>

                <div class="aside-step">
                    <span>03</span>
                    <div>
                        <strong>Оцени результат</strong>
                        <p>Пойми, какие темы требуют повторения.</p>
                    </div>
                </div>

            </aside>

        </div>
    </section>

    <section class="catalog" id="catalog">
        <div class="container">

            <div class="section-heading">

                <div>
                    <span class="eyebrow">НАПРАВЛЕНИЯ</span>
                    <h2>Что будем проверять?</h2>
                </div>

                <p>
                    Несколько областей знаний, с которых
                    можно начать знакомство с Knowly.
                </p>

            </div>

            <div class="category-grid">

                <article class="category-card">
                    <div class="category-top">
                        <span class="category-number">01</span>
                        <span class="category-status">Раздел готовится</span>
                    </div>

                    <h3>Программирование</h3>

                    <p>
                        Языки программирования, алгоритмы,
                        структуры данных и принципы разработки.
                    </p>
                </article>

                <article class="category-card">
                    <div class="category-top">
                        <span class="category-number">02</span>
                        <span class="category-status">Раздел готовится</span>
                    </div>

                    <h3>Базы данных</h3>

                    <p>
                        SQL, проектирование баз данных,
                        запросы и управление информацией.
                    </p>
                </article>

                <article class="category-card">
                    <div class="category-top">
                        <span class="category-number">03</span>
                        <span class="category-status">Раздел готовится</span>
                    </div>

                    <h3>Общие знания</h3>

                    <p>
                        Информатика, информационные технологии,
                        логика и цифровая грамотность.
                    </p>
                </article>

            </div>

        </div>
    </section>

    <section class="how-it-works" id="how-it-works">
        <div class="container">

            <div class="section-heading">
                <div>
                    <span class="eyebrow">ПОРЯДОК РАБОТЫ</span>
                    <h2>Всё по существу</h2>
                </div>
            </div>

            <div class="steps-grid">

                <article class="step-card">
                    <span class="step-number">01 / ВЫБОР</span>
                    <h3>Найди нужную тему</h3>
                    <p>
                        Выбери направление и подходящий тест
                        из каталога платформы.
                    </p>
                </article>

                <article class="step-card">
                    <span class="step-number">02 / ПРОВЕРКА</span>
                    <h3>Пройди тестирование</h3>
                    <p>
                        Ответь на вопросы и проверь,
                        насколько хорошо усвоен материал.
                    </p>
                </article>

                <article class="step-card">
                    <span class="step-number">03 / РЕЗУЛЬТАТ</span>
                    <h3>Изучи результат</h3>
                    <p>
                        Посмотри количество правильных ответов
                        и оцени свои знания.
                    </p>
                </article>

            </div>

        </div>
    </section>

    <section class="about" id="about">
        <div class="container about-content">

            <div>
                <span class="eyebrow">О ПРОЕКТЕ</span>
                <h2>Knowly — платформа для работы со знаниями.</h2>
            </div>

            <p>
                Проект предназначен для создания и прохождения
                тестов с последующим сохранением результатов.
                Его задача — сделать самостоятельную проверку
                знаний понятной и доступной.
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
