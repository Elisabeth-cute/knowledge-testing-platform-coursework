(() => {
    'use strict';

    const storageKey = 'knowly-theme';
    const root = document.documentElement;
    const availableThemes = ['light', 'dark'];

    let currentTheme = 'light';

    try {
        const savedTheme = localStorage.getItem(storageKey);

        if (availableThemes.includes(savedTheme)) {
            currentTheme = savedTheme;
        }
    } catch (error) {
        currentTheme = 'light';
    }

    root.dataset.theme = currentTheme;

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

        if (headerActions) {
            headerActions.insertBefore(
                button,
                headerActions.firstElementChild
            );
        } else {
            const rightControl = header.querySelector(
                '.user-greeting, .login-link, .auth-back-link'
            );

            if (rightControl) {
                header.insertBefore(button, rightControl);
            } else {
                header.appendChild(button);
            }
        }

        button.addEventListener('click', () => {
            currentTheme = currentTheme === 'light'
                ? 'dark'
                : 'light';

            root.dataset.theme = currentTheme;

            try {
                localStorage.setItem(storageKey, currentTheme);
            } catch (error) {
                // Выбор останется активным до закрытия страницы.
            }

            updateThemeButton(button);
        });
    }

    document.addEventListener('DOMContentLoaded', initThemeSwitcher);
})();