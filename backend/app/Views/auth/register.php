<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Регистрация — Knowly</title>

    <script src="/assets/js/theme.js"></script>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/auth.css">
</head>
<body class="auth-page">

<header class="header">
    <div class="container header-content">
        <a href="/" class="logo">
            <span class="logo-icon">K</span>
            <span>knowly</span>
        </a>

        <a href="/" class="auth-back-link">
            На главную
        </a>
    </div>
</header>

<main class="auth-main">
    <section class="auth-card">

        <span class="eyebrow">ПРИСОЕДИНЯЙСЯ К KNOWLY</span>

        <h1>Создать аккаунт</h1>

        <p class="auth-description">
            Зарегистрируйся, чтобы проходить тесты
            и отслеживать свои результаты.
        </p>

        <?php if ($error !== null): ?>
            <div class="auth-error" role="alert">
                <?= htmlspecialchars(
                    $error,
                    ENT_QUOTES | ENT_SUBSTITUTE,
                    'UTF-8'
                ) ?>
            </div>
        <?php endif; ?>

        <form action="/register" method="POST" class="auth-form">

            <input
                type="hidden"
                name="_csrf_token"
                value="<?= htmlspecialchars(
                    $csrfToken,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
            >

            <label for="name">Имя</label>

            <input
                type="text"
                id="name"
                name="name"
                placeholder="Как тебя зовут?"
                value="<?= htmlspecialchars(
                    $old['name'] ?? '',
                    ENT_QUOTES | ENT_SUBSTITUTE,
                    'UTF-8'
                ) ?>"
                minlength="2"
                maxlength="100"
                autocomplete="name"
                required
            >

            <label for="email">Электронная почта</label>

            <input
                type="email"
                id="email"
                name="email"
                placeholder="example@mail.com"
                value="<?= htmlspecialchars(
                    $old['email'] ?? '',
                    ENT_QUOTES | ENT_SUBSTITUTE,
                    'UTF-8'
                ) ?>"
                maxlength="190"
                autocomplete="email"
                required
            >

            <label for="password">Пароль</label>

            <input
                type="password"
                id="password"
                name="password"
                placeholder="Минимум 8 символов"
                minlength="8"
                maxlength="72"
                autocomplete="new-password"
                required
            >

            <button type="submit" class="button auth-submit">
                Зарегистрироваться
            </button>

        </form>

        <p class="auth-switch">
            Уже есть аккаунт?
            <a href="/login">Войти</a>
        </p>

    </section>
</main>

</body>
</html>
