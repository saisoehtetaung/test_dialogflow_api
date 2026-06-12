// Theme toggle: persist user preference and reflect it before paint to avoid FOUC.
(function () {
    'use strict';

    const STORAGE_KEY = 'theme';
    const root = document.documentElement;

    function getStoredTheme() {
        try {
            return localStorage.getItem(STORAGE_KEY);
        } catch (e) {
            return null;
        }
    }

    function getSystemTheme() {
        return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }

    function applyTheme(theme) {
        if (theme === 'dark') {
            root.classList.add('dark');
        } else {
            root.classList.remove('dark');
        }
        root.style.colorScheme = theme;
    }

    const stored = getStoredTheme();
    const initial = stored === 'dark' || stored === 'light' ? stored : getSystemTheme();
    applyTheme(initial);

    window.addEventListener('storage', (e) => {
        if (e.key === STORAGE_KEY && (e.newValue === 'dark' || e.newValue === 'light')) {
            applyTheme(e.newValue);
            document.dispatchEvent(new CustomEvent('theme:changed', { detail: e.newValue }));
        }
    });

    function bindToggles() {
        document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
            if (btn.dataset.bound === '1') return;
            btn.dataset.bound = '1';
            const setIcon = () => {
                const isDark = root.classList.contains('dark');
                btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
                btn.setAttribute('aria-label', isDark ? 'Switch to light mode' : 'Switch to dark mode');
                btn.setAttribute('title', isDark ? 'Switch to light mode' : 'Switch to dark mode');
                const sun = btn.querySelector('[data-theme-icon="sun"]');
                const moon = btn.querySelector('[data-theme-icon="moon"]');
                if (sun && moon) {
                    sun.classList.toggle('hidden', isDark);
                    moon.classList.toggle('hidden', !isDark);
                }
            };
            setIcon();
            btn.addEventListener('click', () => {
                const next = root.classList.contains('dark') ? 'light' : 'dark';
                applyTheme(next);
                try { localStorage.setItem(STORAGE_KEY, next); } catch (e) {}
                setIcon();
                document.dispatchEvent(new CustomEvent('theme:changed', { detail: next }));
            });
        });
    }

    document.addEventListener('DOMContentLoaded', bindToggles);
    bindToggles();
})();
