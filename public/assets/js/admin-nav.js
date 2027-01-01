/**
 * CLIVES Catering – Smooth Slide Navigation for Admin Portal
 * Loads admin sections via fetch() and slides content in without full-page reloads.
 */

(function () {
  'use strict';

  var contentEl = document.querySelector('.admin-content');
  var titleEl = document.querySelector('.admin-topbar-title');
  var sidebarEl = document.getElementById('admin-sidebar');

  if (!contentEl || !window.fetch || !window.history || !window.DOMParser) {
    return;
  }

  function updateActiveSidebarLink(targetUrl) {
    var path = new URL(targetUrl, window.location.href).pathname;
    document.querySelectorAll('.sidebar-nav a.sidebar-link').forEach(function (link) {
      var linkPath = new URL(link.href, window.location.href).pathname;
      link.classList.toggle('is-active', linkPath === path);
    });
  }

  function rebindPasswordToggles() {
    contentEl.querySelectorAll('[data-toggle-password]').forEach(function (button) {
      button.addEventListener('click', function () {
        var targetId = button.getAttribute('data-toggle-password');
        var input = document.getElementById(targetId);
        if (!input) return;
        var isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';
        button.textContent = isHidden ? 'Hide' : 'Show';
        button.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
      });
    });
  }

  function navigateWithSlide(url, pushState) {
    contentEl.classList.remove('is-sliding-in');
    contentEl.classList.add('is-sliding-out');

    fetch(url, {
      method: 'GET',
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
      .then(function (response) {
        if (response.redirected) {
          window.location.href = response.url;
          return null;
        }
        if (!response.ok) {
          throw new Error('Navigation failed');
        }
        return response.text();
      })
      .then(function (html) {
        if (!html) return;

        var doc = new DOMParser().parseFromString(html, 'text/html');
        var nextContent = doc.querySelector('.admin-content');
        var nextTitle = doc.querySelector('.admin-topbar-title');

        if (!nextContent) {
          window.location.href = url;
          return;
        }

        if (doc.title) {
          document.title = doc.title;
        }
        if (titleEl && nextTitle) {
          titleEl.textContent = nextTitle.textContent;
        }

        contentEl.innerHTML = nextContent.innerHTML;
        contentEl.classList.remove('is-sliding-out');
        void contentEl.offsetWidth; // trigger reflow for slide-in animation
        contentEl.classList.add('is-sliding-in');

        if (pushState) {
          window.history.pushState({ url: url }, '', url);
        }

        updateActiveSidebarLink(url);
        rebindPasswordToggles();

        if (sidebarEl) {
          sidebarEl.classList.remove('is-open');
        }
        window.scrollTo({ top: 0, behavior: 'smooth' });
      })
      .catch(function () {
        window.location.href = url;
      });
  }

  document.addEventListener('click', function (event) {
    var link = event.target.closest('a');
    if (!link) return;

    // Only intercept internal admin links (not Public Site, external links, or downloads)
    var isAdminNav = link.closest('.sidebar-nav') || link.closest('.admin-content');
    if (!isAdminNav) return;
    if (link.target === '_blank' || link.hasAttribute('download')) return;

    var href = link.getAttribute('href');
    if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:')) return;

    var targetUrl = new URL(link.href, window.location.href);
    if (targetUrl.origin !== window.location.origin) return;
    if (!targetUrl.pathname.includes('/admin/')) return;
    if (targetUrl.pathname.endsWith('/logout.php') || targetUrl.pathname.endsWith('/download-gov-doc.php')) return;

    event.preventDefault();
    navigateWithSlide(targetUrl.href, true);
  });

  window.addEventListener('popstate', function () {
    navigateWithSlide(window.location.href, false);
  });

  document.addEventListener('submit', function (event) {
    var form = event.target.closest('.global-search-form');
    if (!form) return;
    var input = form.querySelector('input[name="q"]');
    var q = input ? input.value.trim() : '';
    event.preventDefault();
    var target = new URL('search.php', window.location.href);
    if (q !== '') {
      target.searchParams.set('q', q);
    }
    navigateWithSlide(target.href, true);
  });
})();
