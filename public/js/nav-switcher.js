/**
 * Role Navigation Switcher — Dynamic DB-Driven Menu Hydration
 *
 * Replaces static hardcoded JS menus by consuming `window.CURRENT_MENU`
 * (rendered from PostgreSQL `menus` table) or fetching `/includes/menus-handler.php`.
 * Also handles accessible submenu toggle behavior for self-referencing parent/child items.
 */
(function () {
  'use strict';

  function getCurrentScript() {
    var parts = window.location.pathname.split('/');
    var last = parts[parts.length - 1] || 'home.php';
    return last.toLowerCase();
  }

  function isNodeActive(node, script) {
    if (!node) return false;
    if (node.active_on) {
      var patterns = String(node.active_on).split(',');
      for (var i = 0; i < patterns.length; i++) {
        if (patterns[i].trim().toLowerCase() === script) {
          return true;
        }
      }
    }
    if (node.href && String(node.href).split('/').pop().toLowerCase() === script) {
      return true;
    }
    if (Array.isArray(node.children)) {
      for (var j = 0; j < node.children.length; j++) {
        if (isNodeActive(node.children[j], script)) {
          return true;
        }
      }
    }
    return false;
  }

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function renderHeaderTree(tree, script) {
    return tree.map(function (node) {
      var href = escapeHtml(node.href || '#');
      var label = escapeHtml(node.label || '');
      var extraCls = node.css_class ? ' ' + escapeHtml(node.css_class) : '';
      var activeAttr = isNodeActive(node, script) ? ' aria-current="page"' : '';
      var children = Array.isArray(node.children) ? node.children : [];

      if (children.length > 0) {
        var subLinks = children.map(function (child) {
          var cHref = escapeHtml(child.href || '#');
          var cLabel = escapeHtml(child.label || '');
          var cActive = isNodeActive(child, script) ? ' aria-current="page"' : '';
          return '<a href="' + cHref + '" class="app-nav__submenu-link" role="menuitem"' + cActive + '>' + cLabel + '</a>';
        }).join('');

        return (
          '<div class="app-nav__item app-nav__item--has-children">' +
            '<a href="' + href + '" class="app-nav__link' + extraCls + '" aria-haspopup="true" aria-expanded="false"' + activeAttr + '>' +
              label + ' <span class="app-nav__caret" aria-hidden="true">&#9662;</span>' +
            '</a>' +
            '<div class="app-nav__submenu" role="menu">' + subLinks + '</div>' +
          '</div>'
        );
      }

      return '<a href="' + href + '" class="app-nav__link' + extraCls + '"' + activeAttr + '>' + label + '</a>';
    }).join('');
  }

  function renderFooterTree(tree, script) {
    return tree.map(function (node) {
      var href = escapeHtml(node.href || '#');
      var label = escapeHtml(node.label || '');
      var activeAttr = isNodeActive(node, script) ? ' aria-current="page"' : '';
      return '<a href="' + href + '" class="app-footer__link"' + activeAttr + '>' + label + '</a>';
    }).join('');
  }

  function ensureRoleBadge(badgeLabel, roleKey) {
    var header = document.querySelector('.app-header__inner');
    var nav = document.getElementById('app-nav') || document.querySelector('.app-nav');
    if (!header) return;

    var existing = document.getElementById('nav-role-badge');
    if (existing) {
      if (badgeLabel && !existing.textContent.trim()) {
        existing.textContent = badgeLabel;
      }
      return;
    }

    var text = badgeLabel || (roleKey === 'student' ? 'STUDENT' : String(roleKey || '').toUpperCase());
    if (!text) return;

    var badge = document.createElement('span');
    badge.id = 'nav-role-badge';
    badge.className = 'app-nav__role-badge';
    badge.style.cssText = 'font-size:11px;font-weight:700;padding:3px 9px;border-radius:6px;background:rgba(184,0,8,0.1);color:#B80008;letter-spacing:0.04em;white-space:nowrap;flex-shrink:0;';
    badge.textContent = text;
    if (nav && nav.parentElement === header) {
      header.insertBefore(badge, nav.nextSibling);
    } else {
      header.appendChild(badge);
    }
  }

  function bindSubmenuInteractions(navEl) {
    if (!navEl || navEl.dataset.submenuBound === '1') return;
    navEl.dataset.submenuBound = '1';

    navEl.addEventListener('click', function (e) {
      var trigger = e.target.closest('.app-nav__item--has-children > .app-nav__link');
      if (!trigger) return;

      var item = trigger.parentElement;
      var isOpen = item.classList.contains('app-nav__item--open');
      if (!isOpen && window.matchMedia('(hover: none)').matches) {
        e.preventDefault();
        closeAllSubmenus(navEl);
        item.classList.add('app-nav__item--open');
        trigger.setAttribute('aria-expanded', 'true');
      }
    });

    document.addEventListener('click', function (e) {
      if (!navEl.contains(e.target)) {
        closeAllSubmenus(navEl);
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        closeAllSubmenus(navEl);
      }
    });
  }

  function closeAllSubmenus(navEl) {
    var openItems = navEl.querySelectorAll('.app-nav__item--open');
    openItems.forEach(function (el) {
      el.classList.remove('app-nav__item--open');
      var link = el.querySelector('.app-nav__link');
      if (link) link.setAttribute('aria-expanded', 'false');
    });
  }

  function applyMenuPayload(menuData) {
    if (!menuData) return;
    var script = getCurrentScript();
    var nav = document.getElementById('app-nav') || document.querySelector('.app-nav');
    var footer = document.querySelector('.app-footer__links');

    if (nav && Array.isArray(menuData.header) && menuData.header.length > 0 && !nav.dataset.ssrMenu) {
      nav.innerHTML = renderHeaderTree(menuData.header, script);
    }
    if (footer && Array.isArray(menuData.footer) && menuData.footer.length > 0 && !footer.dataset.ssrMenu) {
      footer.innerHTML = renderFooterTree(menuData.footer, script);
    }
    if (nav) {
      bindSubmenuInteractions(nav);
    }

    ensureRoleBadge(menuData.badgeLabel, menuData.role);
  }

  function run() {
    var user = window.CURRENT_USER || {};
    var nav = document.getElementById('app-nav') || document.querySelector('.app-nav');
    if (nav) {
      bindSubmenuInteractions(nav);
    }

    if (window.CURRENT_MENU) {
      applyMenuPayload(window.CURRENT_MENU);
      return;
    }

    if (!user.role) return;

    fetch('/includes/menus-handler.php?location=both', { credentials: 'same-origin' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (data) {
        if (!data || !data.success || !Array.isArray(data.items)) return;
        var tree = data.items;
        applyMenuPayload({
          role: data.role || user.role,
          badgeLabel: data.meta && data.meta.badgeLabel ? data.meta.badgeLabel : '',
          header: tree.filter(function (n) { return n.location === 'header' || n.location === 'both'; }),
          footer: tree.filter(function (n) { return n.location === 'footer' || n.location === 'both'; })
        });
      })
      .catch(function () { /* keep SSR fallback intact */ });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', run);
  } else {
    run();
  }
})();
