(() => {
    'use strict';

    const storageKey = 'knowly-theme';
    const root = document.documentElement;
    const availableThemes = ['light', 'dark'];

    let currentTheme = 'light';

    // Загружаем сохранённую тему.
    try {
        const savedTheme = localStorage.getItem(storageKey);

        if (availableThemes.includes(savedTheme)) {
            currentTheme = savedTheme;
        }
    } catch (error) {
        currentTheme = 'light';
    }

    // Применяем тему при загрузке страницы.
    root.dataset.theme = currentTheme;

    // Обновляем внешний вид и атрибуты кнопки.
    function updateThemeButton(button) {
        const isDark = currentTheme === 'dark';

        button.textContent = isDark ? '☀' : '☾';

        button.setAttribute(
            'aria-label',
            isDark ? 'Включить светлую тему' : 'Включить тёмную тему'
        );

        button.setAttribute(
            'title',
            isDark ? 'Светлая тема' : 'Тёмная тема'
        );

        button.setAttribute('aria-pressed', String(isDark));
    }

    // Создаём переключатель темы в шапке сайта.
    function initThemeSwitcher() {
        const header = document.querySelector('.header-content');

        if (!header || header.querySelector('.theme-toggle')) {
            return;
        }

        const button = document.createElement('button');

        button.type = 'button';
        button.className = 'theme-toggle';

        updateThemeButton(button);

        const headerActions = header.querySelector('.header-actions');

        // Если в шапке уже есть блок с действиями,
        // добавляем переключатель перед остальными кнопками.
        if (headerActions) {
            headerActions.insertBefore(
                button,
                headerActions.firstElementChild
            );
        } else {
            // На страницах авторизации объединяем
            // переключатель и ссылку в один блок справа.
            const rightControl = header.querySelector(
                '.user-greeting, .login-link, .auth-back-link'
            );

            if (rightControl) {
                const actions = document.createElement('div');

                actions.className = 'header-actions';

                header.insertBefore(actions, rightControl);

                actions.appendChild(button);
                actions.appendChild(rightControl);
            } else {
                header.appendChild(button);
            }
        }

        // Переключаем тему при нажатии.
        button.addEventListener('click', () => {
            currentTheme = currentTheme === 'light'
                ? 'dark'
                : 'light';

            root.dataset.theme = currentTheme;

            // Сохраняем выбор пользователя.
            try {
                localStorage.setItem(storageKey, currentTheme);
            } catch (error) {
                // Выбранная тема останется активной до закрытия страницы.
            }

            updateThemeButton(button);
        });
    }

    document.addEventListener('DOMContentLoaded', initThemeSwitcher);
})();