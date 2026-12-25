/* Global Hospitals — Shared Frontend Interactions */
(function () {
  'use strict';

  function initIcons() {
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons();
    }
  }

  function applyTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    localStorage.setItem('hms_theme', theme);
    document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
      btn.setAttribute('title', theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode');
      btn.innerHTML = theme === 'dark'
        ? '<i data-lucide="sun" class="icon-sm"></i>'
        : '<i data-lucide="moon" class="icon-sm"></i>';
    });
    initIcons();
    document.dispatchEvent(new CustomEvent('hms:theme-change', { detail: { theme: theme } }));
  }

  document.addEventListener('DOMContentLoaded', function () {
    // 1. Theme
    var currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
    applyTheme(currentTheme);

    document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
        applyTheme(next);
      });
    });

    // 2. Sidebar Collapse & Mobile Drawer
    var sidebar = document.getElementById('hmsSidebar');
    var backdrop = document.getElementById('hmsSidebarBackdrop');
    if (localStorage.getItem('hms_sidebar_collapsed') === '1' && window.innerWidth >= 992) {
      document.body.classList.add('sidebar-collapsed');
    }

    document.querySelectorAll('[data-sidebar-toggle]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        if (window.innerWidth < 992 && sidebar) {
          sidebar.classList.toggle('mobile-open');
          if (backdrop) backdrop.classList.toggle('show');
        } else {
          document.body.classList.toggle('sidebar-collapsed');
          localStorage.setItem('hms_sidebar_collapsed', document.body.classList.contains('sidebar-collapsed') ? '1' : '0');
        }
      });
    });

    if (backdrop) {
      backdrop.addEventListener('click', function () {
        if (sidebar) sidebar.classList.remove('mobile-open');
        backdrop.classList.remove('show');
      });
    }

    // 3. Password visibility toggles
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var targetId = btn.getAttribute('data-toggle-password');
        var input = document.getElementById(targetId);
        if (!input) return;
        var isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';
        btn.innerHTML = isHidden
          ? '<i data-lucide="eye-off" class="icon-sm"></i>'
          : '<i data-lucide="eye" class="icon-sm"></i>';
        initIcons();
      });
    });

    // 4. Navbar shadow on scroll
    var navbar = document.querySelector('.hms-navbar');
    if (navbar) {
      window.addEventListener('scroll', function () {
        navbar.classList.toggle('scrolled', window.scrollY > 12);
      }, { passive: true });
    }

    // 5. Confirmation links/forms with SweetAlert2
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
      el.addEventListener('click', function (ev) {
        if (!window.Swal) return;
        ev.preventDefault();
        var msg = el.getAttribute('data-confirm') || 'Are you sure you want to proceed?';
        var title = el.getAttribute('data-confirm-title') || 'Confirm Action';
        var href = el.getAttribute('href');
        var formId = el.getAttribute('data-form');
        Swal.fire({
          title: title,
          text: msg,
          icon: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#2563EB',
          cancelButtonColor: '#64748B',
          confirmButtonText: 'Yes, confirm'
        }).then(function (result) {
          if (result.isConfirmed) {
            if (formId) {
              var f = document.getElementById(formId);
              if (f) f.submit();
            } else if (href) {
              window.location.href = href;
            }
          }
        });
      });
    });

    // 6. Initialize Lucide icons
    initIcons();
  });

  window.hmsInitIcons = initIcons;
})();
