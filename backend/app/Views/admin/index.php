<?php

declare(strict_types=1);

$escape = static function ($value): string {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
};

$statusLabels = [
    'draft' => 'Черновик',
    'published' => 'Опубликован',
    'archived' => 'В архиве',
];

?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Управление тестами — Knowly</title>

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

        <div class="header-actions">

            <span class="user-greeting">
                <?= $escape($user['name'] ?? 'Администратор') ?>
            </span>

            <a href="/" class="login-link">
                В каталог
            </a>

        </div>

    </div>

</header>


<main class="admin-page">

    <div class="container">

        <div class="admin-heading">

            <div>

                <span class="eyebrow">
                    KNOWLY / ADMINISTRATION
                </span>

                <h1>Управление тестами</h1>

                <p>
                    Создавай тесты, редактируй их содержание
                    и управляй публикациями.
                </p>

            </div>

            <a href="/admin/tests/create" class="button">
                Создать тест
            </a>

        </div>


        <?php if ($notice !== null): ?>

            <div class="admin-notice">
                <?= $escape($notice) ?>
            </div>

        <?php endif; ?>


        <?php if ($error !== null): ?>

            <div class="admin-publish-error">
                <?= $escape($error) ?>
            </div>

        <?php endif; ?>


        <section class="admin-section">

            <div class="admin-section-heading">

                <h2>Все тесты</h2>

                <span>
                    Всего: <?= count($tests) ?>
                </span>

            </div>


            <?php if (empty($tests)): ?>

                <div class="empty-state">

                    <h3>Тестов пока нет</h3>

                    <p>
                        Здесь будут отображаться созданные тесты.
                    </p>

                </div>

            <?php else: ?>

                <div class="admin-table-wrap">

                    <table class="admin-table">

                        <thead>

                            <tr>
                                <th>Название</th>
                                <th>Категория</th>
                                <th>Вопросы</th>
                                <th>Время</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($tests as $test): ?>

                                <tr>

                                    <td class="admin-test-title">
                                        <?= $escape($test['title']) ?>
                                    </td>

                                    <td>
                                        <?= $escape($test['category_name']) ?>
                                    </td>

                                    <td>
                                        <?= (int) $test['question_count'] ?>
                                    </td>

                                    <td>

                                        <?php if ($test['time_limit_minutes'] !== null): ?>

                                            <?= (int) $test['time_limit_minutes'] ?> мин.

                                        <?php else: ?>

                                            Без ограничения

                                        <?php endif; ?>

                                    </td>

                                    <td>
                                        <?= $escape(
                                            $statusLabels[$test['status']] ?? 'Неизвестно'
                                        ) ?>
                                    </td>

                                    <td>

                                        <div class="admin-actions">

                                            <?php if (
                                                in_array($test['status'], ['draft', 'published'], true)
                                                && (int) $test['attempt_count'] === 0
                                            ): ?>

                                                <a
                                                    href="/admin/tests/questions?id=<?= (int) $test['id'] ?>"
                                                    class="admin-action-link"
                                                >
                                                    Вопросы
                                                </a>

                                            <?php elseif (in_array($test['status'], ['draft', 'published'], true) && (int) $test['attempt_count'] > 0): ?>

                                                <span class="admin-action-locked">
                                                    Вопросы заблокированы: есть попытки
                                                </span>

                                            <?php endif; ?>

                                            <?php if ($test['status'] === 'draft'): ?>

                                                <form
                                                    action="/admin/tests/publish"
                                                    method="POST"
                                                    class="admin-publish-form"
                                                >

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

                                                    <button
                                                        type="submit"
                                                        class="admin-publish-button"
                                                    >
                                                        Опубликовать
                                                    </button>

                                                </form>

                                            <?php endif; ?>

                                            <form
                                                action="/admin/tests/delete"
                                                method="POST"
                                                class="admin-delete-form"
                                                onsubmit="return confirm('Удалить этот тест? Вместе с ним будут удалены вопросы, ответы пользователей и результаты всех попыток. Это действие нельзя отменить.');"
                                            >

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

                                                <button
                                                    type="submit"
                                                    class="admin-delete-button"
                                                >
                                                    Удалить
                                                </button>

                                            </form>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </section>

    </div>

</main>

</body>

</html>
