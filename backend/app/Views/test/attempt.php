<?php

declare(strict_types=1);

$escape = static function ($value): string {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
};

$totalQuestions = count($questions);
$currentNumber = $questionIndex + 1;

$progress = round(
    ($currentNumber / $totalQuestions) * 100
);

$isLastQuestion = $questionIndex === $totalQuestions - 1;

?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= $escape($attempt['title']) ?> — Knowly</title>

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

        <span class="user-greeting">
            <?= $escape($user['name'] ?? 'Пользователь') ?>
        </span>

    </div>

</header>


<main class="attempt-page">

    <div class="container">

        <section class="attempt-card">

            <div class="attempt-top">

                <div>

                    <span class="eyebrow">
                        KNOWLY / TEST
                    </span>

                    <h1>
                        <?= $escape($attempt['title']) ?>
                    </h1>

                </div>


                <?php if ($remainingSeconds !== null): ?>

                    <div
                        class="attempt-timer"
                        id="attempt-timer"
                        data-remaining="<?= $remainingSeconds ?>"
                    >

                        <span>Осталось времени</span>

                        <strong id="timer-value">
                            --:--
                        </strong>

                    </div>

                <?php endif; ?>

            </div>


            <div class="attempt-progress">

                <div class="attempt-progress-info">

                    <span>
                        Вопрос <?= $currentNumber ?> из <?= $totalQuestions ?>
                    </span>

                    <span>
                        <?= (int) $progress ?>%
                    </span>

                </div>


                <div class="progress-track">

                    <div
                        class="progress-fill"
                        style="width: <?= $progress ?>%;"
                    ></div>

                </div>

            </div>


            <section class="attempt-question">

                <span class="question-number">
                    ВОПРОС <?= $currentNumber ?>
                </span>

                <h2>
                    <?= $escape($currentQuestion['question_text']) ?>
                </h2>

                <?php if (!empty($currentQuestion['image_path'])): ?>
                    <div class="attempt-question-image">
                        <img
                            src="<?= $escape($currentQuestion['image_path']) ?>"
                            alt="Иллюстрация к вопросу"
                        >
                    </div>
                <?php endif; ?>


                <form
                    action="/test/answer"
                    method="POST"
                    class="attempt-form"
                >

                    <input
                        type="hidden"
                        name="_csrf_token"
                        value="<?= $escape($csrfToken) ?>"
                    >

                    <input
                        type="hidden"
                        name="attempt_id"
                        value="<?= (int) $attempt['id'] ?>"
                    >

                    <input
                        type="hidden"
                        name="question_id"
                        value="<?= (int) $currentQuestion['id'] ?>"
                    >

                    <?php if ($currentQuestion['question_type'] === 'text'): ?>

                        <div class="attempt-text-answer-group">

                            <label for="text_answer">
                                Ваш ответ
                            </label>

                            <textarea
                                id="text_answer"
                                class="attempt-text-answer"
                                name="text_answer"
                                rows="4"
                                maxlength="500"
                                placeholder="Введите ответ"
                            ><?= $escape($savedTextAnswer) ?></textarea>

                        </div>

                    <?php else: ?>

                        <?php if ($currentQuestion['question_type'] === 'multiple_choice'): ?>

                            <p class="question-form-description">
                                Выберите все подходящие варианты ответа.
                            </p>

                        <?php endif; ?>

                        <?php foreach ($currentQuestion['options'] as $index => $option): ?>

                            <label class="attempt-option">

                                <input
                                    type="<?= $currentQuestion['question_type'] === 'multiple_choice' ? 'checkbox' : 'radio' ?>"
                                    name="option_ids[]"
                                    value="<?= (int) $option['id'] ?>"
                                    <?= in_array(
                                        (int) $option['id'],
                                        $selectedOptionIds,
                                        true
                                    ) ? 'checked' : '' ?>
                                >

                                <span class="attempt-option-number">
                                    <?= chr(65 + $index) ?>
                                </span>

                                <span class="attempt-option-text">
                                    <?= $escape($option['option_text']) ?>
                                </span>

                            </label>

                        <?php endforeach; ?>

                    <?php endif; ?>


                    <div class="attempt-navigation">

                        <?php if ($questionIndex > 0): ?>

                            <button
                                type="submit"
                                name="next_index"
                                value="<?= $questionIndex - 1 ?>"
                                class="button button-outline"
                            >
                                Назад
                            </button>

                        <?php else: ?>

                            <span></span>

                        <?php endif; ?>


                        <?php if ($isLastQuestion): ?>

                            <button
                                type="submit"
                                name="finish"
                                value="1"
                                class="button"
                            >
                                Завершить тест
                            </button>

                        <?php else: ?>

                            <button
                                type="submit"
                                name="next_index"
                                value="<?= $questionIndex + 1 ?>"
                                class="button"
                            >
                                Далее
                            </button>

                        <?php endif; ?>

                    </div>

                </form>

            </section>

        </section>

    </div>

</main>


<?php if ($remainingSeconds !== null): ?>

    <form
        id="timeout-form"
        action="/test/finish"
        method="POST"
        hidden
    >

        <input
            type="hidden"
            name="_csrf_token"
            value="<?= $escape($csrfToken) ?>"
        >

        <input
            type="hidden"
            name="attempt_id"
            value="<?= (int) $attempt['id'] ?>"
        >

    </form>


    <script>
        const timerElement = document.getElementById('attempt-timer');
        const timerValue = document.getElementById('timer-value');
        const timeoutForm = document.getElementById('timeout-form');

        let remainingSeconds = Number(
            timerElement.dataset.remaining
        );

        function updateTimer() {
            if (remainingSeconds <= 0) {
                clearInterval(timerInterval);
                timeoutForm.submit();
                return;
            }

            const minutes = Math.floor(remainingSeconds / 60);
            const seconds = remainingSeconds % 60;

            timerValue.textContent =
                String(minutes).padStart(2, '0')
                + ':'
                + String(seconds).padStart(2, '0');

            remainingSeconds--;
        }

        updateTimer();

        const timerInterval = setInterval(updateTimer, 1000);
    </script>

<?php endif; ?>

</body>
</html>
