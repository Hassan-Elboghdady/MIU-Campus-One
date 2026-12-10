/* ==========================================================================
   maintenance-data.js – Shared API client & UI helpers for all maintenance
   and operations pages (PHP + PostgreSQL backend).
   ========================================================================== */

'use strict';

/* --------------------------------------------------------------------------
   HTML escaping helper (prevents XSS on user-supplied strings)
   -------------------------------------------------------------------------- */
function escHtml(str) {
  return String(str == null ? '' : str).replace(/[&<>"']/g, function (c) {
    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
  });
}

/* --------------------------------------------------------------------------
   JSON fetch helper
   -------------------------------------------------------------------------- */
async function apiFetchJson(url, options) {
  var opts = Object.assign({ credentials: 'same-origin' }, options || {});
  var res = await fetch(url, opts);
  var payload = null;
  try {
    payload = await res.json();
  } catch (e) {
    throw new Error('Unexpected server response.');
  }
  if (!res.ok || !payload || !payload.success) {
    throw new Error((payload && payload.error) || 'Request failed.');
  }
  return payload;
}

/* --------------------------------------------------------------------------
   Backend API client (Sprint 3)
   -------------------------------------------------------------------------- */
var MaintApi = {
  getTasks: function (params) {
    var qs = new URLSearchParams();
    if (params) {
      Object.keys(params).forEach(function (k) {
        if (params[k] !== undefined && params[k] !== null && params[k] !== '' && params[k] !== 'all') {
          qs.set(k, String(params[k]));
        }
      });
    }
    var q = qs.toString();
    return apiFetchJson('/includes/tasks-handler.php' + (q ? '?' + q : ''))
      .then(function (d) { return d.tasks || []; });
  },

  getTask: function (id) {
    var qs = new URLSearchParams({ id: String(id || '') });
    return fetch('/includes/tasks-handler.php?' + qs.toString(), { credentials: 'same-origin' })
      .then(function (res) {
        if (res.status === 404) return null;
        return res.json().then(function (d) {
          if (!res.ok || !d || !d.success) throw new Error((d && d.error) || 'Could not load task.');
          return d.task || null;
        });
      });
  },

  createTask: function (payload) {
    return apiFetchJson('/includes/tasks-handler.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload || {})
    }).then(function (d) { return d.task; });
  },

  claimTask: function (id) {
    return apiFetchJson('/includes/tasks-handler.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'claim', id: id })
    }).then(function (d) { return d.task; });
  },

  assignTask: function (id, techId) {
    return apiFetchJson('/includes/tasks-handler.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'assign', id: id, assigned_to: techId || null })
    }).then(function (d) { return d.task; });
  },

  updateTaskStatus: function (id, status, note, estimatedHours) {
    var body = { id: id, status: status, note: note || '' };
    if (estimatedHours !== undefined && estimatedHours !== null && estimatedHours !== '') {
      body.estimated_hours = estimatedHours;
    }
    return apiFetchJson('/includes/tasks-handler.php', {
      method: 'PATCH',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(body)
    }).then(function (d) { return d.task; });
  },

  deleteTask: function (id) {
    var qs = new URLSearchParams({ id: String(id || '') });
    return apiFetchJson('/includes/tasks-handler.php?' + qs.toString(), {
      method: 'DELETE'
    }).then(function () { return true; });
  },

  getActivity: function (limit) {
    var qs = new URLSearchParams({ activity: '1', limit: String(limit || 60) });
    return apiFetchJson('/includes/tasks-handler.php?' + qs.toString())
      .then(function (d) { return d.activity || []; });
  },

  getTeam: function (params) {
    var qs = new URLSearchParams();
    if (params) {
      Object.keys(params).forEach(function (k) {
        if (params[k]) qs.set(k, String(params[k]));
      });
    }
    var q = qs.toString();
    return apiFetchJson('/includes/team-handler.php' + (q ? '?' + q : ''))
      .then(function (d) { return d.team || []; });
  },

  updateTeamMember: function (id, updates) {
    var body = Object.assign({ id: id }, updates || {});
    return apiFetchJson('/includes/team-handler.php', {
      method: 'PATCH',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(body)
    }).then(function (d) { return d.member; });
  },

  getStats: function () {
    return apiFetchJson('/includes/dashboard-stats-handler.php')
      .then(function (d) { return d.stats || {}; });
  },

  getNotifications: function () {
    return apiFetchJson('/includes/notifications-handler.php');
  },

  markNotificationsRead: function (idOrAll) {
    var body = idOrAll === 'all' ? { markAll: true } : { id: idOrAll };
    return apiFetchJson('/includes/notifications-handler.php', {
      method: 'PATCH',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(body)
    });
  }
};

/* --------------------------------------------------------------------------
   Chip / badge HTML helpers
   -------------------------------------------------------------------------- */
function priorityChip(priority) {
  var labels = { low: 'Low', medium: 'Medium', high: 'High', urgent: 'Urgent', emergency: 'Emergency' };
  var icons  = {
    low:       '<svg width="10" height="10" viewBox="0 0 10 10" fill="currentColor" aria-hidden="true"><circle cx="5" cy="5" r="5"/></svg>',
    medium:    '<svg width="10" height="10" viewBox="0 0 10 10" fill="currentColor" aria-hidden="true"><circle cx="5" cy="5" r="5"/></svg>',
    high:      '<svg width="10" height="10" viewBox="0 0 10 10" fill="currentColor" aria-hidden="true"><polygon points="5,1 9,9 1,9"/></svg>',
    urgent:    '<svg width="10" height="10" viewBox="0 0 10 10" fill="currentColor" aria-hidden="true"><polygon points="5,1 9,9 1,9"/></svg>',
    emergency: '<svg width="10" height="10" viewBox="0 0 10 10" fill="currentColor" aria-hidden="true"><polygon points="5,1 9,9 1,9"/></svg>'
  };
  var p = priority || 'low';
  return '<span class="priority-chip priority-chip--' + escHtml(p) + '">' + (icons[p] || '') + escHtml(labels[p] || p) + '</span>';
}

function statusChip(status) {
  var labels = { pending: 'Pending', in_progress: 'In Progress', resolved: 'Resolved', on_hold: 'On Hold', cancelled: 'Cancelled' };
  var s = status || 'pending';
  var label = labels[s] || s.replace(/_/g, ' ');
  return '<span class="maint-status-chip maint-status-chip--' + escHtml(s) + '">' + escHtml(label) + '</span>';
}

function availChip(avail) {
  var labels = { available: 'Available', on_duty: 'On Duty', busy: 'Busy', off_shift: 'Off Shift' };
  var a = avail || 'available';
  var label = labels[a] || a.replace(/_/g, ' ');
  return '<span class="avail-chip avail-chip--' + escHtml(a) + '">' + escHtml(label) + '</span>';
}

/* --------------------------------------------------------------------------
   Toast notification helper  (shared across pages)
   -------------------------------------------------------------------------- */
function showToast(message, type) {
  var container = document.getElementById('toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toast-container';
    container.className = 'maint-toast';
    document.body.appendChild(container);
  }
  var item = document.createElement('div');
  item.className = 'maint-toast__item' + (type ? ' maint-toast__item--' + type : '');
  item.textContent = message;
  container.appendChild(item);
  setTimeout(function () {
    item.classList.add('is-hiding');
    setTimeout(function () { if (item.parentNode) item.parentNode.removeChild(item); }, 280);
  }, 3000);
}

/* --------------------------------------------------------------------------
   Notifications Bell Wiring (shared across header dropdowns)
   -------------------------------------------------------------------------- */
function renderNotificationsDropdown(data) {
  var trigger = document.getElementById('notif-trigger');
  var panel   = document.getElementById('notif-panel');
  if (!panel) return;

  var dot = document.getElementById('notif-dot');
  if (!dot && trigger) {
    dot = document.createElement('span');
    dot.id = 'notif-dot';
    dot.className = 'notif-dot';
    dot.style.display = 'none';
    trigger.appendChild(dot);
  }

  var items  = (data && data.notifications) || [];
  var unread = (data && data.unreadCount) || 0;
  if (dot) dot.style.display = unread > 0 ? 'block' : 'none';

  var headerHtml = '<div class="dropdown__header" style="display:flex;align-items:center;justify-content:space-between;gap:8px;">' +
    '<span>Notifications' + (unread > 0 ? ' (' + unread + ')' : '') + '</span>' +
    (unread > 0 ? '<button type="button" id="notif-mark-all-btn" style="background:none;border:none;color:var(--color-primary);font-size:11px;font-weight:700;cursor:pointer;padding:0;">Mark all read</button>' : '') +
  '</div>';

  if (!items.length) {
    panel.innerHTML = headerHtml + '<div id="notif-list"><div class="dropdown__empty">No new notifications</div></div>';
    return;
  }

  var listHtml = items.slice(0, 10).map(function (n) {
    var unreadStyle = !n.isRead ? 'background:#FEF2F2;border-left:3px solid var(--color-primary);' : '';
    return '<button type="button" class="dropdown__item notif-item-btn" data-notif-id="' + n.id + '" data-notif-link="' + escHtml(n.link || '') + '" style="width:100%;text-align:left;flex-direction:column;align-items:flex-start;gap:2px;' + unreadStyle + '">' +
      '<span style="font-weight:' + (n.isRead ? '600' : '700') + ';color:var(--color-ink);font-size:var(--text-xs);">' + escHtml(n.title) + '</span>' +
      '<span style="font-size:11px;color:var(--color-muted);line-height:1.35;">' + escHtml(n.message) + '</span>' +
      '<span style="font-size:10px;color:var(--color-muted);">' + escHtml(fmtDateTime(n.createdAt)) + '</span>' +
    '</button>';
  }).join('');

  panel.innerHTML = headerHtml + '<div id="notif-list" style="max-height:320px;overflow-y:auto;">' + listHtml + '</div>';

  var markAllBtn = document.getElementById('notif-mark-all-btn');
  if (markAllBtn) {
    markAllBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      MaintApi.markNotificationsRead('all')
        .then(function (updated) { renderNotificationsDropdown(updated); })
        .catch(function () {});
    });
  }

  panel.querySelectorAll('.notif-item-btn').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var nid  = Number(btn.dataset.notifId);
      var link = btn.dataset.notifLink;
      MaintApi.markNotificationsRead(nid)
        .then(function (updated) {
          renderNotificationsDropdown(updated);
          if (link) window.location.href = link;
        })
        .catch(function () {
          if (link) window.location.href = link;
        });
    });
  });
}

function initNotificationsBell() {
  var panel = document.getElementById('notif-panel');
  if (!panel) return;
  MaintApi.getNotifications()
    .then(renderNotificationsDropdown)
    .catch(function () {});
}

/* --------------------------------------------------------------------------
   Render header avatar image if user has avatarUrl
   -------------------------------------------------------------------------- */
function renderHeaderUser(s) {
  var el  = function (id) { return document.getElementById(id); };
  var ini = (s.name || '?').trim().split(/\s+/).map(function (w) { return w[0]; }).slice(0, 2).join('').toUpperCase();
  if (el('nav-initials'))   el('nav-initials').textContent   = ini;
  if (el('nav-user-name'))  el('nav-user-name').textContent  = s.name  || '';
  if (el('nav-user-email')) el('nav-user-email').textContent = s.email || '';

  if (s.avatarUrl) {
    document.querySelectorAll('.profile-trigger__avatar').forEach(function (box) {
      var img = box.querySelector('img[data-profile-photo]');
      if (!img) {
        img = document.createElement('img');
        img.setAttribute('data-profile-photo', '');
        img.alt = '';
        box.insertBefore(img, box.firstChild);
      }
      img.src = s.avatarUrl;
      img.style.cssText = 'display:block;width:100%;height:100%;object-fit:cover;border-radius:50%;';
      var txt = box.querySelector('.avatar-initials');
      if (txt) txt.style.display = 'none';
    });
  }
}

/* --------------------------------------------------------------------------
   Centralised role → home page map (used by all guards below)
   -------------------------------------------------------------------------- */
var ROLE_HOME_MAP = {
  student:             'home.php',
  supervisor:          'manager-dashboard.php',
  manager:             'manager-dashboard.php',
  technician:          'staff-dashboard.php',
  staff:               'staff-dashboard.php',
  admin:               'admin-panel.php',
  'lost-found-staff':  'staff-lost-found.php',
  'lost-found-manager':'maneger-lost-found.php'
};

function roleRedirect(allowedRoles) {
  var s = null;
  try { s = (window.CURRENT_USER || null); } catch (e) {}
  if (!s) { window.location.replace('login.php'); return null; }
  if (allowedRoles && allowedRoles.indexOf(s.role) === -1) {
    window.location.replace(ROLE_HOME_MAP[s.role] || 'home.php');
    return null;
  }
  return s;
}

/* --------------------------------------------------------------------------
   Session guard helper for maintenance pages.
   -------------------------------------------------------------------------- */
function initMaintNav(allowedRoles) {
  var s = null;
  try { s = (window.CURRENT_USER || null); } catch (e) {}
  if (!s) { window.location.replace('login.php'); return null; }

  var ALL_STAFF = ['supervisor', 'manager', 'admin', 'staff', 'technician'];
  if (ALL_STAFF.indexOf(s.role) === -1) {
    window.location.replace('home.php');
    return null;
  }

  if (allowedRoles && s.role !== 'admin' && allowedRoles.indexOf(s.role) === -1) {
    window.location.replace(ROLE_HOME_MAP[s.role] || 'home.php');
    return null;
  }

  renderHeaderUser(s);
  initNotificationsBell();

  var el = function (id) { return document.getElementById(id); };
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

/* Format ISO date string nicely */
function fmtDate(iso) {
  if (!iso) return '—';
  try { return new Date(iso).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }); } catch (e) { return iso; }
}
function fmtDateTime(iso) {
  if (!iso) return '—';
  try {
    return new Date(iso).toLocaleString('en-GB', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
  } catch (e) { return iso; }
}

/* Animated counter */
function animateCounter(el, target, duration) {
  duration = duration || 800;
  var startTs = null;
  function step(ts) {
    if (!startTs) startTs = ts;
    var progress = Math.min((ts - startTs) / duration, 1);
    el.textContent = Math.floor(progress * target);
    if (progress < 1) requestAnimationFrame(step);
    else el.textContent = target;
  }
  requestAnimationFrame(step);
}
