/**
 * NVTI Baddegama LMS — Light/Dark Mode Switcher & Seasonal Effects Engine
 */
(function () {
  'use strict';

  const THEME_KEY = 'nvti_theme';
  const FX_PAUSED_KEY = 'nvti_fx_paused';

  /* =========================================================================
     1. LIGHT / DARK MODE TOGGLE
     ========================================================================= */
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

  function initThemeToggle() {
    const current = document.documentElement.getAttribute('data-theme') || 'light';
    applyTheme(current);

    document.querySelectorAll('#nvtiThemeToggle, .nvti-theme-toggle-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const now = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
        try { localStorage.setItem(THEME_KEY, now); } catch (e) {}
        applyTheme(now);
      });
    });
  }

  /* =========================================================================
     2. SEASONAL PARTICLE ANIMATION ENGINE (CANVAS)
     ========================================================================= */
  let animFrameId = null;
  let particles = [];
  let isPaused = false;

  function setFxPaused(paused) {
    isPaused = !!paused;
    document.documentElement.setAttribute('data-fx-paused', isPaused ? '1' : '0');
    try { localStorage.setItem(FX_PAUSED_KEY, isPaused ? '1' : '0'); } catch (e) {}

    document.querySelectorAll('#nvtiFxToggle, .nvti-fx-toggle-btn').forEach(function (btn) {
      btn.classList.toggle('is-paused', isPaused);
      btn.setAttribute('aria-pressed', isPaused ? 'false' : 'true');
      btn.setAttribute('title', isPaused ? 'Resume Seasonal Effects' : 'Pause Seasonal Effects');
    });
  }

  function initSeasonalCanvas() {
    const body = document.body;
    const season = body ? (body.getAttribute('data-season') || 'none') : 'none';
    const isActive = body ? body.getAttribute('data-season-active') === '1' : false;
    const canvas = document.getElementById('nvtiSeasonalCanvas');

    if (!isActive || season === 'none' || !canvas) {
      return;
    }

    // Respect OS reduced-motion preference or stored user pause
    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let storedPaused = false;
    try { storedPaused = localStorage.getItem(FX_PAUSED_KEY) === '1'; } catch (e) {}
    setFxPaused(storedPaused || prefersReduced);

    document.querySelectorAll('#nvtiFxToggle, .nvti-fx-toggle-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        setFxPaused(!isPaused);
      });
    });

    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    let width = (canvas.width = window.innerWidth);
    let height = (canvas.height = window.innerHeight);

    function handleResize() {
      width = canvas.width = window.innerWidth;
      height = canvas.height = window.innerHeight;
    }
    window.addEventListener('resize', handleResize);

    // Particle counts calibrated for silky performance on mobile & desktop
    const isMobile = width < 768;
    const count = season === 'christmas' ? (isMobile ? 42 : 78)
                : season === 'new_year'  ? (isMobile ? 28 : 48)
                : season === 'avurudu'   ? (isMobile ? 22 : 38)
                : (isMobile ? 22 : 36); // vesak

    const palettes = {
      new_year: ['#fbbf24', '#fde047', '#f8fafc', '#f59e0b', '#e2e8f0'],
      avurudu:  ['#f97316', '#facc15', '#dc2626', '#fb923c', '#fde047'],
      vesak:    ['#facc15', '#38bdf8', '#fb7185', '#fef08a', '#fb923c'],
    };

    particles = [];
    for (let i = 0; i < count; i++) {
      const p = createParticle(season, width, height, palettes, true);
      particles.push(p);
    }

    function createParticle(type, w, h, pal, randomY) {
      const base = {
        x: Math.random() * w,
        y: randomY ? Math.random() * h : (type === 'vesak' ? h + 12 : -12),
        r: 1.8 + Math.random() * 3.2,
        vy: 0.45 + Math.random() * 1.15,
        vx: (Math.random() - 0.5) * 0.5,
        angle: Math.random() * Math.PI * 2,
        spin: (Math.random() - 0.5) * 0.03,
        swayPhase: Math.random() * Math.PI * 2,
        swaySpeed: 0.01 + Math.random() * 0.018,
        alpha: 0.45 + Math.random() * 0.48,
        color: '#ffffff',
      };

      if (type === 'new_year') {
        const arr = pal.new_year;
        base.color = arr[Math.floor(Math.random() * arr.length)];
        base.r = 2.2 + Math.random() * 3.0;
        base.vy = 0.55 + Math.random() * 1.05;
      } else if (type === 'avurudu') {
        const arr = pal.avurudu;
        base.color = arr[Math.floor(Math.random() * arr.length)];
        base.r = 3.2 + Math.random() * 3.6;
        base.vy = 0.5 + Math.random() * 0.85;
      } else if (type === 'vesak') {
        const arr = pal.vesak;
        base.color = arr[Math.floor(Math.random() * arr.length)];
        base.r = 2.4 + Math.random() * 3.2;
        base.vy = -(0.35 + Math.random() * 0.65); // gently float upward like glowing lanterns/embers
      }
      return base;
    }

    function drawFrame() {
      animFrameId = window.requestAnimationFrame(drawFrame);
      if (isPaused || document.hidden) return;

      ctx.clearRect(0, 0, width, height);
      const isDark = document.documentElement.getAttribute('data-theme') === 'dark';

      for (let i = 0; i < particles.length; i++) {
        const p = particles[i];
        p.swayPhase += p.swaySpeed;
        p.angle += p.spin;
        p.x += p.vx + Math.sin(p.swayPhase) * 0.45;
        p.y += p.vy;

        // Wrap around viewport
        if (season === 'vesak') {
          if (p.y < -16) {
            particles[i] = createParticle(season, width, height, palettes, false);
            continue;
          }
        } else if (p.y > height + 16) {
          particles[i] = createParticle(season, width, height, palettes, false);
          continue;
        }
        if (p.x > width + 16) p.x = -12;
        if (p.x < -16) p.x = width + 12;

        ctx.save();
        ctx.globalAlpha = p.alpha;

        if (season === 'christmas') {
          ctx.beginPath();
          ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
          // Crisp white snowflake with gentle cool shadow so it's visible on light cards AND dark hero
          ctx.fillStyle = isDark ? '#ffffff' : 'rgba(255, 255, 255, 0.94)';
          ctx.shadowColor = isDark ? 'rgba(186, 230, 253, 0.7)' : 'rgba(100, 116, 139, 0.45)';
          ctx.shadowBlur = isDark ? 6 : 4;
          ctx.fill();
        } else if (season === 'new_year') {
          ctx.translate(p.x, p.y);
          ctx.rotate(p.angle);
          ctx.fillStyle = p.color;
          ctx.shadowColor = p.color;
          ctx.shadowBlur = 6;
          ctx.fillRect(-p.r, -p.r * 0.45, p.r * 2, p.r * 0.9);
        } else if (season === 'avurudu') {
          // Soft drifting flower petal
          ctx.translate(p.x, p.y);
          ctx.rotate(p.angle);
          ctx.fillStyle = p.color;
          ctx.beginPath();
          ctx.ellipse(0, 0, p.r * 1.25, p.r * 0.65, 0, 0, Math.PI * 2);
          ctx.fill();
        } else if (season === 'vesak') {
          // Soft glowing orb / ember
          ctx.beginPath();
          ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
          ctx.fillStyle = p.color;
          ctx.shadowColor = p.color;
          ctx.shadowBlur = 10;
          ctx.fill();
        }

        ctx.restore();
      }
    }

    drawFrame();
  }

  /* =========================================================================
     3. OPTIONAL SEASONAL GREETING POPUP
     ========================================================================= */
  function initSeasonalPopup() {
    const modal = document.getElementById('nvtiSeasonalPopup');
    if (!modal) return;

    const popupKey = 'nvti_seasonal_popup_' + (modal.getAttribute('data-popup-key') || 'default');
    let dismissed = false;
    try { dismissed = localStorage.getItem(popupKey) === '1'; } catch (e) {}

    if (!dismissed) {
      setTimeout(function () {
        modal.classList.add('show');
      }, 650);
    }

    function dismissPopup() {
      modal.classList.remove('show');
      try { localStorage.setItem(popupKey, '1'); } catch (e) {}
    }

    modal.querySelectorAll('[data-close-seasonal-popup]').forEach(function (el) {
      el.addEventListener('click', dismissPopup);
    });
    modal.addEventListener('click', function (e) {
      if (e.target === modal) dismissPopup();
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    initThemeToggle();
    initSeasonalCanvas();
    initSeasonalPopup();
  });
})();
