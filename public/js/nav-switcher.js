/* nav-switcher.js
   Dynamically rewrites <nav class="app-nav"> (header) AND
   <nav class="app-footer__links"> (footer) based on the signed-in user's role.
   Admin is left unchanged. Works on file:// — pure IIFE, no ES modules.
*/
(function () {
  'use strict';

  var s = null;
  try { s = JSON.parse(localStorage.getItem('campusone_session')); } catch (e) {}
  if (!s || !s.role) return;

  var NAV_SETS = {
    manager: {
      badge: { text: 'Manager', cls: 'role-badge--manager' },
      links: [
        { href: 'manager-dashboard.php', label: 'Overview',      activeOn: ['manager-dashboard.php'] },
        { href: 'maintenance-team.php',  label: 'Team',          activeOn: ['maintenance-team.php']  },
        { href: 'map.php',               label: 'Campus Map',    activeOn: ['map.php']               },
        { href: 'emergency.php',         label: 'Emergency Map', activeOn: ['emergency.php']         }
      ]
    },
    supervisor: {
      badge: { text: 'Manager', cls: 'role-badge--manager' },
      links: [
        { href: 'manager-dashboard.php', label: 'Overview',      activeOn: ['manager-dashboard.php'] },
        { href: 'maintenance-team.php',  label: 'Team',          activeOn: ['maintenance-team.php']  },
        { href: 'map.php',               label: 'Campus Map',    activeOn: ['map.php']               },
        { href: 'emergency.php',         label: 'Emergency Map', activeOn: ['emergency.php']         }
      ]
    },
    staff: {
      badge: { text: 'Staff', cls: 'role-badge--staff' },
      links: [
        { href: 'staff-dashboard.php',   label: 'Dashboard',     activeOn: ['staff-dashboard.php']              },
        { href: 'my-tasks.php',          label: 'My Tasks',      activeOn: ['my-tasks.php','task-details.php'] },
        { href: 'map.php',               label: 'Campus Map',    activeOn: ['map.php']                          },
        { href: 'emergency.php',         label: 'Emergency Map', activeOn: ['emergency.php']                    }
      ]
    },
    technician: {
      badge: { text: 'Staff', cls: 'role-badge--staff' },
      links: [
        { href: 'staff-dashboard.php',   label: 'Dashboard',     activeOn: ['staff-dashboard.php']              },
        { href: 'my-tasks.php',          label: 'My Tasks',      activeOn: ['my-tasks.php','task-details.php'] },
        { href: 'map.php',               label: 'Campus Map',    activeOn: ['map.php']                          },
        { href: 'emergency.php',         label: 'Emergency Map', activeOn: ['emergency.php']                    }
      ]
    },
    'lost-found-staff': {
      badge: { text: 'L&F Staff', cls: 'role-badge--lf' },
      links: [
        { href: 'staff-lost-found.php',  label: 'L&F Dashboard', activeOn: ['staff-lost-found.php'] },
        { href: 'lost-and-found.php',    label: 'Lost & Found',  activeOn: ['lost-and-found.php']   },
        { href: 'map.php',               label: 'Campus Map',    activeOn: ['map.php']              },
        { href: 'emergency.php',         label: 'Emergency Map', activeOn: ['emergency.php']        }
      ]
    },
    student: {
      badge: null,
      links: [
        { href: 'home.php',           label: 'Home',          activeOn: ['home.php','index.php'] },
        { href: 'report.php',         label: 'Report Issue',  activeOn: ['report.php']            },
        { href: 'my-reports.php',     label: 'My Reports',    activeOn: ['my-reports.php']        },
        { href: 'lost-and-found.php', label: 'Lost & Found',  activeOn: ['lost-and-found.php']    },
        { href: 'map.php',            label: 'Campus Map',    activeOn: ['map.php']               },
        { href: 'emergency.php',      label: 'Emergency Map', activeOn: ['emergency.php']         }
      ]
    }
  };

  var role = s.role;
  if (role === 'admin') {
    var adminBadge = document.getElementById('nav-role-badge');
    if (adminBadge) {
      adminBadge.className = 'role-badge role-badge--admin';
      adminBadge.textContent = 'Admin';
    }
    return; /* Admin keeps its own navigation */
  }

  var def = NAV_SETS[role];
  if (!def) return;

  var page = (window.location.pathname.split('/').pop()) || 'index.php';

  function buildLinks(forFooter) {
    return def.links.map(function (lnk) {
      var isActive = lnk.activeOn.indexOf(page) !== -1;
      if (forFooter) {
        return '<a href="' + lnk.href + '"' + (isActive ? ' aria-current="page"' : '') + '>' + lnk.label + '</a>';
      }
      return '<a href="' + lnk.href + '" class="app-nav__link' + (isActive ? ' is-active' : '') + '"' +
             (isActive ? ' aria-current="page"' : '') + '>' + lnk.label + '</a>';
    }).join('\n        ');
  }

  /* ── Replace header nav links ──────────────────────────────────────────── */
  var nav = document.getElementById('app-nav');
  if (nav) nav.innerHTML = buildLinks(false);

  /* ── Replace footer nav links ──────────────────────────────────────────── */
  var footerNav = document.querySelector('.app-footer__links');
  if (footerNav) footerNav.innerHTML = buildLinks(true);

  /* ── Inject role badge (before notification bell) ──────────────────────── */
  if (def.badge) {
    var existing = document.getElementById('nav-role-badge');
    if (!existing) {
      var actions = document.querySelector('.app-header__actions');
      if (actions) {
        var badge = document.createElement('span');
        badge.id          = 'nav-role-badge';
        badge.className   = 'role-badge ' + def.badge.cls;
        badge.textContent = def.badge.text;
        badge.style.cssText = 'flex-shrink:0;';
        actions.insertBefore(badge, actions.firstChild);
      }
    } else {
      existing.className   = 'role-badge ' + def.badge.cls;
      existing.textContent = def.badge.text;
    }
  }
})();
