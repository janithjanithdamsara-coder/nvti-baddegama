/**
 * NVTI Baddegama National Diploma Portal JavaScript
 */

document.addEventListener('DOMContentLoaded', function () {
  // Demo Account Quick Fill Helper
  window.fillLogin = function (email, password) {
    const emailField = document.getElementById('loginEmail');
    const passField = document.getElementById('loginPassword');
    if (emailField && passField) {
      emailField.value = email;
      passField.value = password;
      emailField.classList.add('is-valid');
      passField.classList.add('is-valid');
      setTimeout(() => {
        emailField.classList.remove('is-valid');
        passField.classList.remove('is-valid');
      }, 1500);
    }
  };

  // Client-side file size guard for uploads
  const fileInputs = document.querySelectorAll('input[type="file"]');
  fileInputs.forEach((input) => {
    input.addEventListener('change', function () {
      if (this.files && this.files[0]) {
        const sizeInMb = this.files[0].size / (1024 * 1024);
        if (sizeInMb > 25) {
          alert('Warning: Selected file size is ' + sizeInMb.toFixed(1) + 'MB. Maximum allowed is 25MB.');
          this.value = '';
        }
      }
    });
  });

  // Auto-dismiss non-critical alerts after 9 seconds (pause on hover)
  const autoAlerts = document.querySelectorAll('.alert-dismissible:not(.alert-persistent)');
  autoAlerts.forEach((alert) => {
    let timer = setTimeout(() => {
      const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
      if (bsAlert) bsAlert.close();
    }, 9000);
    alert.addEventListener('mouseenter', () => clearTimeout(timer));
    alert.addEventListener('mouseleave', () => {
      timer = setTimeout(() => {
        const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
        if (bsAlert) bsAlert.close();
      }, 4500);
    });
  });

  // Initialize Lucide Icons
  if (typeof lucide !== 'undefined' && lucide.createIcons) {
    lucide.createIcons();
  }

  // Modern Sidebar Collapse / Expand Toggle
  const appSidebar = document.getElementById('appSidebar') || document.querySelector('.sidebar');

  if (appSidebar) {
    // 1. Mobile Backdrop
    let backdrop = document.querySelector('.app-sidebar-backdrop');
    if (!backdrop) {
      backdrop = document.createElement('div');
      backdrop.className = 'app-sidebar-backdrop';
      document.body.appendChild(backdrop);
    }

    // 2. Floating Expand Button (Always available to un-hide)
    let floatingBtn = document.querySelector('.sidebar-floating-expand-btn');
    if (!floatingBtn) {
      floatingBtn = document.createElement('button');
      floatingBtn.className = 'sidebar-floating-expand-btn';
      floatingBtn.id = 'appSidebarFloatingExpandBtn';
      floatingBtn.type = 'button';
      floatingBtn.innerHTML = '<i data-lucide="panel-left-open" style="width: 16px; height: 16px;"></i><span>Expand Menu</span>';
      document.body.appendChild(floatingBtn);
    }

    function setSidebarState(isCollapsed) {
      if (isCollapsed) {
        appSidebar.classList.add('collapsed');
        document.body.classList.add('has-collapsed-sidebar');
        localStorage.setItem('nvti_sidebar_collapsed', '1');
      } else {
        appSidebar.classList.remove('collapsed');
        document.body.classList.remove('has-collapsed-sidebar');
        localStorage.setItem('nvti_sidebar_collapsed', '0');
      }

      // Update navbar toggle icon with clean fresh element for Lucide (Hamburger on Mobile, Panel on Desktop)
      const toggleBtns = document.querySelectorAll('#appSidebarToggleBtn, .sidebar-topbar-toggle-btn');
      toggleBtns.forEach((btn) => {
        btn.setAttribute('title', isCollapsed ? 'Expand Sidebar' : 'Collapse Sidebar');
        btn.innerHTML = isCollapsed
          ? '<i data-lucide="menu" class="d-lg-none" style="width: 20px; height: 20px;"></i><i data-lucide="panel-left-open" class="sidebar-toggle-icon d-none d-lg-inline-block" style="width: 18px; height: 18px;"></i>'
          : '<i data-lucide="menu" class="d-lg-none" style="width: 20px; height: 20px;"></i><i data-lucide="panel-left-close" class="sidebar-toggle-icon d-none d-lg-inline-block" style="width: 18px; height: 18px;"></i>';
      });

      // Update sidebar inline collapse icon
      const inlineBtns = document.querySelectorAll('#appSidebarInlineToggleBtn, .sidebar-inline-toggle-btn');
      inlineBtns.forEach((btn) => {
        btn.setAttribute('title', isCollapsed ? 'Expand Sidebar' : 'Collapse Sidebar');
        btn.innerHTML = isCollapsed
          ? '<i data-lucide="chevron-right" class="sidebar-inline-toggle-icon" style="width: 16px; height: 16px;"></i>'
          : '<i data-lucide="chevron-left" class="sidebar-inline-toggle-icon" style="width: 16px; height: 16px;"></i>';
      });

      if (floatingBtn) {
        floatingBtn.style.display = (isCollapsed && window.innerWidth >= 992) ? 'inline-flex' : 'none';
      }

      if (typeof lucide !== 'undefined' && lucide.createIcons) {
        lucide.createIcons();
      }
    }

    function closeMobileSidebar() {
      appSidebar.classList.remove('show-mobile');
      backdrop.classList.remove('active');
    }

    // Click handler for toggle buttons & mobile close button
    document.addEventListener('click', function (e) {
      if (e.target.closest('#appSidebarMobileCloseBtn')) {
        e.preventDefault();
        closeMobileSidebar();
        return;
      }

      const targetBtn = e.target.closest('#appSidebarToggleBtn, #appSidebarToggle, #appSidebarFloatingExpandBtn, #appSidebarInlineToggleBtn, .sidebar-topbar-toggle-btn');
      if (targetBtn) {
        e.preventDefault();
        e.stopPropagation();

        if (window.innerWidth < 992) {
          // Mobile drawer toggle
          appSidebar.classList.toggle('show-mobile');
          backdrop.classList.toggle('active', appSidebar.classList.contains('show-mobile'));
        } else {
          // Desktop collapse / expand
          const isNowCollapsed = !appSidebar.classList.contains('collapsed');
          setSidebarState(isNowCollapsed);
        }
      }
    });

    // Close mobile sidebar when clicking any menu link or backdrop
    backdrop.addEventListener('click', closeMobileSidebar);
    appSidebar.querySelectorAll('.sidebar-link').forEach((link) => {
      link.addEventListener('click', function () {
        if (window.innerWidth < 992) {
          closeMobileSidebar();
        }
      });
    });

    // Restore desktop collapsed state on page load
    if (window.innerWidth >= 992) {
      const savedState = localStorage.getItem('nvti_sidebar_collapsed');
      if (savedState === '1') {
        setSidebarState(true);
      } else {
        setSidebarState(false);
      }
    }
  }

  // Global show/hide password eye icon toggle for any [data-toggle-password] button
  document.addEventListener('click', function (e) {
    const toggleBtn = e.target.closest('[data-toggle-password]');
    if (!toggleBtn) return;

    const group = toggleBtn.closest('.input-group');
    const input = group ? group.querySelector('input[type="password"], input[type="text"]') : null;
    if (!input) return;

    const icon = toggleBtn.querySelector('i');
    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    toggleBtn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
    if (icon) {
      icon.classList.toggle('bi-eye', !isHidden);
      icon.classList.toggle('bi-eye-slash', isHidden);
    }
  });

  // Shared Extend / Update Assignment Deadline modal helpers (Admin & Teacher)
  window.openExtendDeadlineModal = function (modalId, asgId, title, currentDeadline) {
    const modalEl = document.getElementById(modalId);
    if (!modalEl) return;
    const idInput = modalEl.querySelector('[data-deadline-id]');
    const titleInput = modalEl.querySelector('[data-deadline-title]');
    const dtInput = modalEl.querySelector('[data-deadline-input]');
    if (idInput) idInput.value = asgId;
    if (titleInput) titleInput.value = title;
    if (dtInput) dtInput.value = currentDeadline || '';
    bootstrap.Modal.getOrCreateInstance(modalEl).show();
  };

  window.applyDeadlineExtension = function (inputSelector, daysToAdd) {
    const dtInput = document.querySelector(inputSelector);
    if (!dtInput) return;
    const parsed = dtInput.value ? new Date(dtInput.value) : new Date();
    const base = (!isNaN(parsed.getTime()) && parsed > new Date()) ? parsed : new Date();
    base.setTime(base.getTime() + daysToAdd * 24 * 60 * 60 * 1000);
    const pad = (n) => String(n).padStart(2, '0');
    dtInput.value = `${base.getFullYear()}-${pad(base.getMonth() + 1)}-${pad(base.getDate())}T${pad(base.getHours())}:${pad(base.getMinutes())}`;
  };

  // Global double-submit lock + loading spinner for all POST forms
  document.addEventListener('submit', function (e) {
    if (e.defaultPrevented) return;
    const form = e.target;
    if (!form || form.tagName !== 'FORM') return;
    if ((form.getAttribute('method') || 'GET').toUpperCase() !== 'POST') return;
    if (form.hasAttribute('data-allow-multi-submit')) return;

    if (form.dataset.submitting === '1') {
      e.preventDefault();
      return;
    }
    form.dataset.submitting = '1';

    const submitter = e.submitter || document.activeElement;
    if (submitter && submitter.form === form && submitter.name) {
      const hidden = document.createElement('input');
      hidden.type = 'hidden';
      hidden.name = submitter.name;
      hidden.value = submitter.value;
      form.appendChild(hidden);
    }

    form.querySelectorAll('button[type="submit"], input[type="submit"], button:not([type])').forEach((btn) => {
      if (btn.disabled) return;
      btn.dataset.originalHtml = btn.innerHTML || btn.value || '';
      btn.disabled = true;
      if (btn === submitter && btn.tagName === 'BUTTON') {
        const hasText = btn.textContent.trim().length > 0;
        btn.innerHTML = hasText
          ? '<span class="spinner-border spinner-border-sm me-1.5" role="status" aria-hidden="true"></span>Please wait...'
          : '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';
      }
    });
  });

  window.addEventListener('pageshow', function (event) {
    if (!event.persisted) return;
    document.querySelectorAll('form[data-submitting="1"]').forEach((form) => {
      delete form.dataset.submitting;
      form.querySelectorAll('button[disabled], input[disabled]').forEach((btn) => {
        btn.disabled = false;
        if (btn.dataset.originalHtml && btn.tagName === 'BUTTON') {
          btn.innerHTML = btn.dataset.originalHtml;
        }
      });
    });
  });

  // =========================================================================
  // Site-Wide Light / Dark Mode Toggle Controller (Light Mode Default)
  // =========================================================================
  function syncThemeToggleButtons(theme) {
    const isDark = theme === 'dark';
    const label = isDark ? 'Switch to Light Mode' : 'Switch to Dark Mode';
    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
      btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
      btn.setAttribute('aria-label', label);
      btn.setAttribute('title', label);
    });
  }

  let themeTransitionTimer = null;
  window.nvtiSetTheme = function (theme, animate) {
    const normalized = theme === 'dark' ? 'dark' : 'light';
    const root = document.documentElement;

    if (animate) {
      root.classList.add('theme-transitioning');
      if (themeTransitionTimer) clearTimeout(themeTransitionTimer);
      themeTransitionTimer = setTimeout(() => {
        root.classList.remove('theme-transitioning');
      }, 240);
    }

    root.setAttribute('data-theme', normalized);
    root.setAttribute('data-bs-theme', normalized);

    try {
      localStorage.setItem('nvti_theme', normalized);
    } catch (e) {}

    syncThemeToggleButtons(normalized);
  };

  window.nvtiToggleTheme = function () {
    const current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    window.nvtiSetTheme(current === 'dark' ? 'light' : 'dark', true);
  };

  // Sync ARIA & tooltips on load
  syncThemeToggleButtons(document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light');

  // Click delegation for all 1-click theme toggle buttons
  document.addEventListener('click', function (e) {
    const toggleBtn = e.target.closest('[data-theme-toggle]');
    if (!toggleBtn) return;
    e.preventDefault();
    window.nvtiToggleTheme();
  });

  // Keep open tabs (e.g., Portal + Public Site) synchronized
  window.addEventListener('storage', function (e) {
    if (e.key !== 'nvti_theme') return;
    const next = e.newValue === 'dark' ? 'dark' : 'light';
    window.nvtiSetTheme(next, false);
  });
});
