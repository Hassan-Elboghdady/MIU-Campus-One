/* ==========================================================================
   roles-data.js – Role-based auth helpers and Change Request API client
   for Staff / Manager / Admin maintenance portals (PHP + PostgreSQL).
   ========================================================================== */
'use strict';

/* --------------------------------------------------------------------------
   Change Request API client
   -------------------------------------------------------------------------- */
var RolesApi = {
  getChangeRequests: function (params) {
    var qs = new URLSearchParams();
    if (params) {
      Object.keys(params).forEach(function (k) {
        if (params[k]) qs.set(k, String(params[k]));
      });
    }
    var q = qs.toString();
    return apiFetchJson('/includes/change-requests-handler.php' + (q ? '?' + q : ''))
      .then(function (d) { return d.requests || []; });
  },

  createChangeRequest: function (payload) {
    return apiFetchJson('/includes/change-requests-handler.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload || {})
    }).then(function (d) { return d.request; });
  },

  respondChangeRequest: function (id, status, managerNote) {
    return apiFetchJson('/includes/change-requests-handler.php', {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        id: id,
        status: status,
        manager_note: managerNote
      })
    }).then(function (d) { return d.request; });
  }
};

/* --------------------------------------------------------------------------
   Role-based nav guard
   Allowed roles per page type:
     'staff'   → role: staff | technician
     'manager' → role: supervisor | manager
     'admin'   → role: admin
   -------------------------------------------------------------------------- */
function initRoleNav(pageRole) {
  var s = null;
  try { s = (window.CURRENT_USER || null); } catch (e) {}
  if (!s) { window.location.replace('login.php'); return null; }

  var STAFF_ROLES   = ['staff', 'technician'];
  var MANAGER_ROLES = ['supervisor', 'manager'];
  var ADMIN_ROLES   = ['admin'];
  var ALL_MAINT     = STAFF_ROLES.concat(MANAGER_ROLES).concat(ADMIN_ROLES);

  if (s.role !== 'admin') {
    if (ALL_MAINT.indexOf(s.role) === -1) {
      window.location.replace('home.php');
      return null;
    }

    var HOME_MAP = {
      student:             'home.php',
      supervisor:          'manager-dashboard.php',
      manager:             'manager-dashboard.php',
      technician:          'staff-dashboard.php',
      staff:               'staff-dashboard.php',
      admin:               'admin-panel.php',
      'lost-found-staff':  'staff-lost-found.php',
      'lost-found-manager':'maneger-lost-found.php'
    };

    if (pageRole === 'staff' && STAFF_ROLES.indexOf(s.role) === -1) {
      window.location.replace(HOME_MAP[s.role] || 'home.php');
      return null;
    }
    if (pageRole === 'manager' && MANAGER_ROLES.indexOf(s.role) === -1) {
      window.location.replace(HOME_MAP[s.role] || 'home.php');
      return null;
    }
  }

  if (typeof renderHeaderUser === 'function') {
    renderHeaderUser(s);
  }
  if (typeof initNotificationsBell === 'function') {
    initNotificationsBell();
  }

  var el    = function (id) { return document.getElementById(id); };
  var badge = el('nav-role-badge');
  if (badge) {
    var roleLabels = { staff: 'Staff', technician: 'Staff', supervisor: 'Manager', manager: 'Manager', admin: 'Admin' };
    badge.textContent = roleLabels[s.role] || s.role;
  }

  function initDrop(tid, pid) {
    var t = el(tid), p = el(pid); if (!t || !p) return;
    t.addEventListener('click', function (e) {
      e.stopPropagation();
      var o = p.classList.toggle('is-open');
      t.setAttribute('aria-expanded', String(o));
      ['notif-panel', 'profile-panel'].forEach(function (x) { if (x !== pid && el(x)) el(x).classList.remove('is-open'); });
    });
  }
  initDrop('notif-trigger', 'notif-panel');
  initDrop('profile-trigger', 'profile-panel');

  document.addEventListener('click', function () {
    ['notif-panel', 'profile-panel'].forEach(function (pid) { if (el(pid)) el(pid).classList.remove('is-open'); });
    ['notif-trigger', 'profile-trigger'].forEach(function (tid) { if (el(tid)) el(tid).setAttribute('aria-expanded', 'false'); });
  });

  var lb = el('logout-btn');
  if (lb) lb.addEventListener('click', function () {
    fetch('/includes/logout-handler.php', { method: 'POST' })
      .then(function () { window.location.replace('/views/login.php'); })
      .catch(function () { window.location.replace('/views/login.php'); });
  });

  var tog = el('app-menu-toggle'), nav = el('app-nav');
  if (tog && nav) tog.addEventListener('click', function () { tog.setAttribute('aria-expanded', String(nav.classList.toggle('is-open'))); });

  return s;
}
