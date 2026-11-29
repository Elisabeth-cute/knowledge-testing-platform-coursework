<?php

declare(strict_types=1);

$escape = static function ($value): string {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
};

$options = $old['options'] ?? ['', '', '', ''];
$correctOption = (string) ($old['correct_option'] ?? '0');

?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Вопросы теста — Knowly</title>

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
            К управлению тестами
        </a>

    </div>
</header>


<main class="admin-page">

    <div class="container">

        <div class="admin-heading">

            <div>

                <span class="eyebrow">KNOWLY / QUESTION EDITOR</span>

                <h1>Вопросы теста</h1>

                <p>
                    <?= $escape($test['title']) ?>
                </p>

            </div>

        </div>


        <section class="question-form-card">

            <h2>Добавить вопрос</h2>

            <p class="question-form-description">
                Напиши вопрос, добавь варианты ответа
                и отметь правильный.
            </p>


            <?php if ($error !== null): ?>

                <div class="auth-error">
                    <?= $escape($error) ?>
                </div>

            <?php endif; ?>


            <form
                action="/admin/tests/questions"
                method="POST"
                class="admin-form"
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


                <div class="admin-form-group">

                    <label for="question_text">
                        Текст вопроса
                    </label>

                    <textarea
                        id="question_text"
                        name="question_text"
                        rows="4"
                        maxlength="2000"
                        placeholder="Введите текст вопроса"
                        required
                    ><?= $escape($old['question_text']) ?></textarea>

                </div>


                <div class="question-options-heading">

                    <h3>Варианты ответов</h3>

                    <span>
                        От 2 до 4 вариантов. Выбери один правильный.
                    </span>

                </div>


                <?php for ($index = 0; $index < 4; $index++): ?>

                    <div class="question-option-row">

                        <input
                            type="radio"
                            name="correct_option"
                            value="<?= $index ?>"
                            aria-label="Правильный вариант <?= $index + 1 ?>"
                            <?= $correctOption === (string) $index ? 'checked' : '' ?>
                            <?= $index < 2 ? 'required' : '' ?>
                        >

                        <div class="admin-form-group">

                            <label for="option_<?= $index ?>">
                                Вариант <?= $index + 1 ?>
                                <?php if ($index < 2): ?>
                                    (обязательно)
                                <?php endif; ?>
                            </label>

                            <input
                                type="text"
                                id="option_<?= $index ?>"
                                name="options[<?= $index ?>]"
                                maxlength="500"
                                value="<?= $escape($options[$index] ?? '') ?>"
                                placeholder="Введите вариант ответа"
                                <?= $index < 2 ? 'required' : '' ?>
                            >

                        </div>

                    </div>

                <?php endfor; ?>


                <div class="question-form-actions">

                    <button type="submit" class="button">
                        Сохранить вопрос
                    </button>

                    <a href="/admin" class="reset-link">
                        К списку тестов
                    </a>

                </div>

            </form>

        </section>


        <section class="question-list-section">

            <div class="admin-section-heading">

                <h2>Добавленные вопросы</h2>

                <span>
                    Всего: <?= count($questions) ?>
                </span>

            </div>


            <?php if (empty($questions)): ?>

                <div class="empty-state">

                    <h3>Вопросов пока нет</h3>

                    <p>
                        Добавленные вопросы будут отображаться здесь.
                    </p>

                </div>

            <?php else: ?>

                <div class="question-list">

                    <?php foreach ($questions as $index => $question): ?>

                        <article class="question-item">

                            <span class="question-number">
                                ВОПРОС <?= $index + 1 ?>
                            </span>

                            <h3>
                                <?= $escape($question['question_text']) ?>
                            </h3>

                            <div class="question-saved-options">

                                <?php foreach ($question['options'] as $option): ?>

                                    <div class="question-saved-option">

                                        <span>
                                            <?= $escape($option['option_text']) ?>
                                        </span>

                                        <?php if ($option['is_correct']): ?>

                                            <span class="correct-label">
                                                Правильный ответ
                                            </span>

                                        <?php endif; ?>

                                    </div>

                                <?php endforeach; ?>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

    </div>

</main>

</body>
</html>
