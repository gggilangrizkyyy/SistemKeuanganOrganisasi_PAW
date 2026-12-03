/**
 * Kas HIMATIF — pengelola tema (design.md §2.3)
 * Mode: light | dark | auto (mengikuti prefers-color-scheme)
 * Menyimpan pilihan di localStorage dan memancarkan event "themeChanged".
 */
(function () {
    'use strict';

    var STORAGE_KEY = 'theme';
    var root = document.documentElement;
    var media = window.matchMedia('(prefers-color-scheme: dark)');
    var icons = {
        light: 'bi-sun-fill',
        dark: 'bi-moon-stars-fill',
        auto: 'bi-circle-half'
    };

    function storedMode() {
        try {
            return localStorage.getItem(STORAGE_KEY) || 'auto';
        } catch (error) {
            return 'auto';
        }
    }

    function effectiveTheme(mode) {
        if (mode === 'auto') {
            return media.matches ? 'dark' : 'light';
        }

        return mode === 'dark' ? 'dark' : 'light';
    }

    function apply(mode) {
        var theme = effectiveTheme(mode);

        root.setAttribute('data-bs-theme', theme);

        document.querySelectorAll('[data-theme-icon]').forEach(function (icon) {
            icon.classList.remove('bi-sun-fill', 'bi-moon-stars-fill', 'bi-circle-half');
            icon.classList.add(icons[mode] || icons.auto);
        });

        document.querySelectorAll('[data-theme-value]').forEach(function (button) {
            var isActive = button.getAttribute('data-theme-value') === mode;

            button.classList.toggle('active', isActive);
            button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        });

        document.dispatchEvent(new CustomEvent('themeChanged', {
            detail: { mode: mode, theme: theme }
        }));
    }

    function setMode(mode) {
        try {
            localStorage.setItem(STORAGE_KEY, mode);
        } catch (error) {
            // localStorage dapat diblokir (mode privat); tema tetap diterapkan.
        }

        apply(mode);
    }

    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-theme-value]');

        if (!button) {
            return;
        }

        event.preventDefault();
        setMode(button.getAttribute('data-theme-value'));
    });

    if (typeof media.addEventListener === 'function') {
        media.addEventListener('change', function () {
            if (storedMode() === 'auto') {
                apply('auto');
            }
        });
    }

    apply(storedMode());

    document.addEventListener('DOMContentLoaded', function () {
        apply(storedMode());
    });
})();
