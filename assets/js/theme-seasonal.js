/**
 * NVTI Baddegama LMS — Light / Dark Mode Switcher
 */
(function () {
  'use strict';

  const THEME_KEY = 'nvti_theme';

  function applyTheme(theme) {
    const t = theme === 'dark' ? 'dark' : 'light';
    document.documentElement.setAttribute('data-theme', t);
    document.documentElement.setAttribute('data-bs-theme', t);

    const btns = document.querySelectorAll('#nvtiThemeToggle, .nvti-theme-toggle-btn');
    btns.forEach(function (btn) {
      btn.setAttribute('aria-pressed', t === 'dark' ? 'true' : 'false');
      btn.setAttribute('aria-label', t === 'dark' ? 'Switch to light mode' : 'Switch to dark mode');
      btn.setAttribute('title', t === 'dark' ? 'Switch to Light Mode' : 'Switch to Dark Mode');
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    const current = document.documentElement.getAttribute('data-theme') || 'light';
    applyTheme(current);

    document.querySelectorAll('#nvtiThemeToggle, .nvti-theme-toggle-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const now = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
        try { localStorage.setItem(THEME_KEY, now); } catch (e) {}
        applyTheme(now);
      });
    });
  });
})();
