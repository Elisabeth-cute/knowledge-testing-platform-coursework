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

    <title>Создание теста — Knowly</title>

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

        <a href="/admin" class="login-link">
            Назад к тестам
        </a>

    </div>
</header>


<main class="admin-page">

    <div class="container">

        <div class="admin-heading">

            <div>
                <span class="eyebrow">KNOWLY / ADMINISTRATION</span>

                <h1>Создание теста</h1>

                <p>
                    Заполни основную информацию о новом тесте.
                </p>
            </div>

        </div>


        <section class="admin-form-card">

            <?php if ($error !== null): ?>

                <div class="auth-error">
                    <?= $escape($error) ?>
                </div>

            <?php endif; ?>


            <form
                action="/admin/tests/create"
                method="POST"
                class="admin-form"
            >

                <input
                    type="hidden"
                    name="_csrf_token"
                    value="<?= $escape($csrfToken) ?>"
                >


                <div class="admin-form-group">

                    <label for="title">Название теста</label>

                    <input
                        type="text"
                        id="title"
                        name="title"
                        maxlength="200"
                        value="<?= $escape($old['title']) ?>"
                        placeholder="Например, Основы PHP"
                        required
                    >

                </div>


                <div class="admin-form-group">

                    <label for="description">Описание</label>

                    <textarea
                        id="description"
                        name="description"
                        rows="4"
                        placeholder="Кратко опиши содержание теста"
                    ><?= $escape($old['description']) ?></textarea>

                </div>


                <div class="admin-form-group">

                    <label for="category_id">Категория</label>

                    <select
                        id="category_id"
                        name="category_id"
                        required
                    >

                        <option value="">Выбери категорию</option>

                        <?php foreach ($categories as $category): ?>

                            <option
                                value="<?= (int) $category['id'] ?>"
                                <?= (string) $old['category_id'] === (string) $category['id'] ? 'selected' : '' ?>
                            >
                                <?= $escape($category['name']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <div class="admin-form-group">

                    <label for="time_limit_minutes">
                        Ограничение времени
                    </label>

                    <input
                        type="number"
                        id="time_limit_minutes"
                        name="time_limit_minutes"
                        min="1"
                        step="1"
                        value="<?= $escape($old['time_limit_minutes']) ?>"
                        placeholder="Например, 30"
                    >

                    <span class="admin-form-hint">
                        Оставь пустым, если ограничение не требуется.
                    </span>

                </div>


                <div class="admin-form-actions">

                    <button
                        type="submit"
                        name="after_save"
                        value="admin"
                        class="button button-outline"
                    >
                        Сохранить черновик
                    </button>

                    <button
                        type="submit"
                        name="after_save"
                        value="questions"
                        class="button"
                    >
                        Сохранить и перейти к вопросам
                    </button>

                    <a href="/admin" class="reset-link">
                        Отмена
                    </a>

                </div>

            </form>

        </section>

    </div>

</main>

</body>
</html>
