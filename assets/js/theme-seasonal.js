/**
 * NVTI Baddegama LMS — Smooth Back-to-Top
 */
(function () {
  'use strict';

  function initBackToTop() {
    const btn = document.getElementById('nvtiBackToTop');
    if (!btn) return;

    function toggleVisibility() {
      if (window.scrollY > 260) {
        btn.classList.add('show');
      } else {
        btn.classList.remove('show');
      }
    }

    window.addEventListener('scroll', toggleVisibility, { passive: true });
    toggleVisibility();

    btn.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    try {
      localStorage.removeItem('nvti_theme');
      document.documentElement.removeAttribute('data-theme');
      document.documentElement.removeAttribute('data-bs-theme');
    } catch (e) {}

    initBackToTop();
  });
})();
