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
$questionType = $old['question_type'] ?? 'single_choice';
$correctOptions = array_map(
    'strval',
    $old['correct_options'] ?? ['0']
);
$correctAnswerText = $old['correct_answer_text'] ?? '';
$imagePath = $old['image_path'] ?? null;

$typeLabels = [
    'single_choice' => 'Один правильный ответ',
    'multiple_choice' => 'Несколько правильных ответов',
    'text' => 'Текстовый ответ',
];

?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Вопросы теста — Knowly</title>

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

                <?php if ($isPublished): ?>
                    <p class="question-form-description">
                        Тест опубликован. Изменения сразу появятся для новых прохождений.
                        После первой попытки редактирование будет заблокировано.
                    </p>
                <?php endif; ?>

            </div>

        </div>


        <?php if ($notice !== null): ?>
            <div class="admin-notice">
                <?= $escape($notice) ?>
            </div>
        <?php endif; ?>


        <section class="question-form-card">

            <h2><?= $escape($formHeading) ?></h2>

            <p class="question-form-description">
                Выбери тип вопроса, введи текст и укажи правильный ответ.
            </p>


            <?php if ($error !== null): ?>

                <div class="auth-error">
                    <?= $escape($error) ?>
                </div>

            <?php endif; ?>


            <form
                action="<?= $escape($formAction) ?>"
                method="POST"
                class="admin-form"
                enctype="multipart/form-data"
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

                <?php if ($isEditing): ?>
                    <input
                        type="hidden"
                        name="question_id"
                        value="<?= (int) $editingQuestionId ?>"
                    >
                <?php endif; ?>


                <div class="admin-form-group">

                    <label for="question_type">
                        Тип вопроса
                    </label>

                    <select id="question_type" name="question_type" required>
                        <option
                            value="single_choice"
                            <?= $questionType === 'single_choice' ? 'selected' : '' ?>
                        >
                            Один правильный ответ
                        </option>

                        <option
                            value="multiple_choice"
                            <?= $questionType === 'multiple_choice' ? 'selected' : '' ?>
                        >
                            Несколько правильных ответов
                        </option>

                        <option
                            value="text"
                            <?= $questionType === 'text' ? 'selected' : '' ?>
                        >
                            Текстовый ответ
                        </option>
                    </select>

                </div>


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
                    ><?= $escape($old['question_text'] ?? '') ?></textarea>

                </div>


                <div id="choice-options">

                    <div class="question-options-heading">

                        <h3>Варианты ответов</h3>

                        <span id="correct-options-hint">
                            От 2 до 4 вариантов. Отметьте один правильный.
                        </span>

                    </div>


                    <?php for ($index = 0; $index < 4; $index++): ?>

                        <div class="question-option-row">

                            <input
                                class="correct-option-input"
                                type="radio"
                                name="correct_options[]"
                                value="<?= $index ?>"
                                aria-label="Правильный вариант <?= $index + 1 ?>"
                                <?= in_array((string) $index, $correctOptions, true) ? 'checked' : '' ?>
                            >

                            <div class="admin-form-group">

                                <label for="option_<?= $index ?>">
                                    Вариант <?= $index + 1 ?>
                                    <?php if ($index < 2): ?>
                                        (обязательно)
                                    <?php endif; ?>
                                </label>

                                <input
                                    class="question-option-input"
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

                </div>


                <div id="text-answer-group" class="admin-form-group" hidden>

                    <label for="correct_answer_text">
                        Правильный текстовый ответ
                    </label>

                    <input
                        type="text"
                        id="correct_answer_text"
                        name="correct_answer_text"
                        maxlength="500"
                        value="<?= $escape($correctAnswerText) ?>"
                        placeholder="Введите правильный ответ"
                        disabled
                    >

                    <span class="question-form-description">
                        Ответ проверяется автоматически: без учёта регистра,
                        с игнорированием пробелов в начале и конце.
                    </span>

                </div>




                <div class="admin-form-group question-image-group">
                    <label for="question_image">Изображение к вопросу (необязательно)</label>
                    <input
                        type="file"
                        id="question_image"
                        name="question_image"
                        accept="image/jpeg,image/png,image/webp"
                    >
                    <span class="question-form-description">
                        JPG, PNG или WebP. Максимальный размер — 2 МБ.
                    </span>

                    <?php if (!empty($imagePath)): ?>
                        <div class="question-image-preview">
                            <img src="<?= $escape($imagePath) ?>" alt="Изображение вопроса">
                            <label class="question-image-remove">
                                <input type="checkbox" name="remove_question_image" value="1">
                                Удалить текущее изображение
                            </label>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="question-form-actions">

                    <button type="submit" class="button">
                        <?= $escape($submitLabel) ?>
                    </button>

                    <?php if ($isEditing): ?>
                        <a
                            href="/admin/tests/questions?id=<?= (int) $test['id'] ?>"
                            class="reset-link"
                        >
                            Отменить редактирование
                        </a>
                    <?php else: ?>
                        <a href="/admin" class="reset-link">
                            К списку тестов
                        </a>
                    <?php endif; ?>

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

                            <p class="question-form-description">
                                <?= $escape(
                                    $typeLabels[$question['question_type']]
                                    ?? 'Неизвестный тип вопроса'
                                ) ?>
                            </p>

                            <?php if (!empty($question['image_path'])): ?>
                                <div class="question-image-preview question-image-list-preview">
                                    <img
                                        src="<?= $escape($question['image_path']) ?>"
                                        alt="Изображение вопроса <?= $index + 1 ?>"
                                    >
                                </div>
                            <?php endif; ?>

                            <?php if ($question['question_type'] === 'text'): ?>

                                <div class="question-saved-options">
                                    <div class="question-saved-option">
                                        <span>
                                            <?= $escape($question['correct_answer_text']) ?>
                                        </span>

                                        <span class="correct-label">
                                            Правильный ответ
                                        </span>
                                    </div>
                                </div>

                            <?php else: ?>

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

                            <?php endif; ?>

                            <div class="question-form-actions">
                                <a
                                    href="/admin/tests/questions/edit?id=<?= (int) $question['id'] ?>"
                                    class="admin-action-link"
                                >
                                    Редактировать
                                </a>
                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

    </div>

</main>


<script>
    const questionTypeSelect = document.getElementById('question_type');
    const choiceOptions = document.getElementById('choice-options');
    const textAnswerGroup = document.getElementById('text-answer-group');
    const correctAnswerInput = document.getElementById('correct_answer_text');
    const correctOptionsHint = document.getElementById('correct-options-hint');
    const correctOptionInputs = document.querySelectorAll('.correct-option-input');
    const optionInputs = document.querySelectorAll('.question-option-input');

    function updateQuestionTypeFields() {
        const questionType = questionTypeSelect.value;
        const isTextQuestion = questionType === 'text';
        const isMultipleChoice = questionType === 'multiple_choice';

        choiceOptions.hidden = isTextQuestion;
        textAnswerGroup.hidden = !isTextQuestion;

        correctAnswerInput.disabled = !isTextQuestion;
        correctAnswerInput.required = isTextQuestion;

        correctOptionsHint.textContent = isMultipleChoice
            ? 'От 2 до 4 вариантов. Отметьте минимум два правильных.'
            : 'От 2 до 4 вариантов. Отметьте один правильный.';

        correctOptionInputs.forEach((input) => {
            input.type = isMultipleChoice ? 'checkbox' : 'radio';
            input.disabled = isTextQuestion;
        });

        optionInputs.forEach((input, index) => {
            input.disabled = isTextQuestion;
            input.required = !isTextQuestion && index < 2;
        });
    }

    questionTypeSelect.addEventListener('change', updateQuestionTypeFields);
    updateQuestionTypeFields();
</script>

</body>
</html>
