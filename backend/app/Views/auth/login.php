<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Вход — Knowly</title>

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

        <span class="eyebrow">СНОВА РАДЫ ТЕБЯ ВИДЕТЬ</span>

        <h1>Вход в аккаунт</h1>

        <p class="auth-description">
            Войди в свой аккаунт, чтобы продолжить обучение.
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

        <form action="/login" method="POST" class="auth-form">

            <input
                type="hidden"
                name="_csrf_token"
                value="<?= htmlspecialchars(
                    $csrfToken,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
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
                placeholder="Введи свой пароль"
                autocomplete="current-password"
                required
            >

            <button type="submit" class="button auth-submit">
                Войти
            </button>

        </form>

        <p class="auth-switch">
            Ещё нет аккаунта?
            <a href="/register">Зарегистрироваться</a>
        </p>

    </section>
</main>

</body>
</html>
