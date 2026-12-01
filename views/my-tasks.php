<?php
require_once __DIR__ . '/../middleware/auth.php';
$currentUser = requireRole(['staff', 'technician']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Tasks – CampusOne Maintenance</title>
  <meta name="description" content="View and manage your assigned maintenance tasks. Filter by status and priority.">
  <meta name="theme-color" content="#B80008">
  <meta name="robots" content="noindex">
  <link rel="icon" type="image/x-icon" href="../public/favicon.ico">
  <link rel="stylesheet" href="../public/css/style.css">
  <link rel="stylesheet" href="../public/css/profile.css">
  <link rel="stylesheet" href="../public/css/student.css">
  <link rel="stylesheet" href="../public/css/maintenance.css">

<script>var CURRENT_USER = <?php echo json_encode($currentUser); ?>;</script>
</head>
<body>
  <a class="skip-link" href="#main">Skip to content</a>

  <!-- ===== APP HEADER ===== -->
  <header class="app-header" id="app-header">
    <div class="container">
      <a href="manager-dashboard.php" class="app-header__logo" aria-label="Go to CampusOne home">
        <img src="../public/images/logo.png" alt="MIU logo" width="36" height="36">
        <div class="app-header__logo-text">
          <span class="app-header__logo-abbr">MIU</span>
          <span class="app-header__logo-sub">Misr International University</span>
        </div>
        <span class="app-header__logo-divider" aria-hidden="true"></span>
        <span class="app-header__logo-brand">CampusOne</span>
      </a>
      <nav class="app-nav" id="app-nav" aria-label="Main navigation">
        <a href="manager-dashboard.php" class="app-nav__link" id="nav-dashboard">Overview</a>
        <a href="maintenance-team.php"     class="app-nav__link" id="nav-team">Team</a>
        <a href="my-tasks.php"             class="app-nav__link" id="nav-tasks">My Tasks</a>
        <a href="map.php"                  class="app-nav__link" id="nav-map">Campus Map</a>
        <a href="emergency.php"            class="app-nav__link" id="nav-emergency">Emergency Map</a>
      </nav>
      <div class="app-header__actions">
        <span class="role-badge role-badge--manager" id="nav-role-badge">Manager</span>
        <div class="dropdown" id="notif-dropdown">
          <button type="button" class="dropdown__trigger" id="notif-trigger" aria-haspopup="true" aria-expanded="false" aria-controls="notif-panel" aria-label="Notifications">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 2a5 5 0 0 1 5 5v3l1.5 2.5H2.5L4 10V7a5 5 0 0 1 5-5z"/><path d="M7 15a2 2 0 0 0 4 0"/></svg>
          </button>
          <div class="dropdown__panel" id="notif-panel" role="menu"><div class="dropdown__header">Notifications</div><div class="dropdown__empty">No new notifications</div></div>
        </div>
        <div class="dropdown" id="profile-dropdown">
          <button type="button" class="dropdown__trigger profile-trigger" id="profile-trigger" aria-haspopup="true" aria-expanded="false" aria-controls="profile-panel" aria-label="Account menu">
            <span class="profile-trigger__avatar" aria-hidden="true"><span class="avatar-initials" id="nav-initials">?</span></span>
            <span class="profile-trigger__name" id="nav-user-name"></span>
            <svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 5l4 4 4-4"/></svg>
          </button>
          <div class="dropdown__panel" id="profile-panel" role="menu">
            <div class="dropdown__header" id="nav-user-email">Loading…</div>
            <a href="profile.php" class="dropdown__item" role="menuitem"><svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="6" r="3"/><path d="M2 14c0-3.3 2.7-6 6-6s6 2.7 6 6"/></svg> Profile</a>
            <div class="dropdown__divider" role="separator"></div>
            <button type="button" class="dropdown__item dropdown__item--danger" id="logout-btn" role="menuitem"><svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 3H3a1 1 0 0 0-1 1v8a1 1 0 0 0 1 1h4"/><polyline points="11,11 14,8 11,5"/><line x1="7" y1="8" x2="14" y2="8"/></svg> Log out</button>
          </div>
        </div>
        <button type="button" class="app-menu-toggle" id="app-menu-toggle" aria-label="Open navigation menu" aria-expanded="false" aria-controls="app-nav">
          <svg width="22" height="22" viewBox="0 0 22 22" fill="none" aria-hidden="true"><line x1="3" y1="6" x2="19" y2="6" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"/><line x1="3" y1="11" x2="19" y2="11" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"/><line x1="3" y1="16" x2="19" y2="16" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"/></svg>
        </button>
      </div>
    </div>
    <a href="emergency.php" class="emergency-btn" id="emergency-btn" aria-label="Emergency map">
      <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 1.5L1 14.5h14L8 1.5z"/><line x1="8" y1="7" x2="8" y2="10"/><circle cx="8" cy="12" r=".6" fill="currentColor" stroke="none"/></svg>
      <span class="emergency-label">Emergency</span>
    </a>
  </header>

  <!-- ===== MAIN ===== -->
  <main id="main">
    <div class="container maint-page">

      <!-- Page header -->
      <div class="page-header-row">
        <div class="page-title-block">
          <h1 class="page-title" id="page-heading">My Tasks</h1>
          <p class="page-subtitle" id="page-subheading">Your assigned maintenance tasks. Tap a task to view details and update status.</p>
        </div>
      </div>

      <!-- Filter bar -->
      <div class="tasks-filter-bar" role="group" aria-label="Filter tasks">
        <!-- Status filters -->
        <span class="tasks-filter-bar__label">Status:</span>
        <div class="tasks-filter-bar__group" role="group" aria-label="Filter by status">
          <button type="button" class="tasks-filter-btn is-active" data-filter-type="status" data-filter-value="all" id="filter-status-all">All</button>
          <button type="button" class="tasks-filter-btn" data-filter-type="status" data-filter-value="pending"     id="filter-status-pending">Pending</button>
          <button type="button" class="tasks-filter-btn" data-filter-type="status" data-filter-value="in_progress" id="filter-status-inprogress">In Progress</button>
          <button type="button" class="tasks-filter-btn" data-filter-type="status" data-filter-value="resolved"    id="filter-status-resolved">Resolved</button>
          <button type="button" class="tasks-filter-btn" data-filter-type="status" data-filter-value="on_hold"     id="filter-status-onhold">On Hold</button>
        </div>

        <span class="tasks-filter-bar__sep" aria-hidden="true"></span>

        <!-- Priority filters -->
        <span class="tasks-filter-bar__label">Priority:</span>
        <div class="tasks-filter-bar__group" role="group" aria-label="Filter by priority">
          <button type="button" class="tasks-filter-btn is-active" data-filter-type="priority" data-filter-value="all" id="filter-prio-all">All</button>
          <button type="button" class="tasks-filter-btn" data-filter-type="priority" data-filter-value="emergency" id="filter-prio-emergency">🔴 Emergency</button>
          <button type="button" class="tasks-filter-btn" data-filter-type="priority" data-filter-value="high"      id="filter-prio-high">High</button>
          <button type="button" class="tasks-filter-btn" data-filter-type="priority" data-filter-value="medium"    id="filter-prio-medium">Medium</button>
          <button type="button" class="tasks-filter-btn" data-filter-type="priority" data-filter-value="low"       id="filter-prio-low">Low</button>
        </div>
      </div>

      <!-- Count -->
      <p class="list-count" id="tasks-count" aria-live="polite" aria-atomic="true"></p>

      <!-- Task list -->
      <div class="tasks-list" id="tasks-list" aria-live="polite" aria-atomic="true">
        <!-- Cards injected by JS -->
      </div>

    </div>
  </main>

  <footer class="app-footer">
    <div class="container app-footer__inner">
      <div class="app-footer__brand">
        <img src="../public/images/logo.png" alt="MIU logo" width="28" height="28">
        <div class="app-footer__brand-text">
          <span class="app-footer__brand-name">CampusOne</span>
          <span class="app-footer__brand-uni">Misr International University</span>
        </div>
      </div>
      <nav class="app-footer__links" aria-label="Footer navigation">
        <a href="manager-dashboard.php">Dashboard</a>
        <a href="maintenance-team.php">Team</a>
        <a href="my-tasks.php">My Tasks</a>
      </nav>
      <span class="app-footer__copy">© 2026 Misr International University</span>
    </div>
  </footer>

  <script src="../public/js/maintenance-data.js"></script>
  <script>
    (function () {
      'use strict';

      var session = initMaintNav();
      if (!session) return;

      /* Footer */
      (function () {
        var el = document.getElementById('site-footer');
        if (el) el.innerHTML = '<div class="container"><div class="footer-inner"><div><div class="footer-brand"><img src="../public/images/logo.png" alt="MIU logo" loading="lazy"><span class="footer-brand-name">CampusOne</span></div><p class="footer-tagline">The campus web app for MIU students and staff.</p></div></div><div class="footer-bottom"><p>&copy; ' + new Date().getFullYear() + ' Misr International University. All rights reserved.</p></div></div>';
      })();


      /* ------------------------------------------------------------------
         Identify the signed-in user against the technician list.
         We match by email first, then by name (case-insensitive).
         This works even before formal role/account system is built.
         ------------------------------------------------------------------ */
      var allTechs = getTechs();
      var sessionName  = (session.name  || '').trim().toLowerCase();
      var sessionEmail = (session.email || '').trim().toLowerCase();

      /* Try email match first, then name match */
      var myTech = allTechs.find(function (t) {
        return t.email.toLowerCase() === sessionEmail;
      });
      if (!myTech && sessionName) {
        myTech = allTechs.find(function (t) {
          return t.name.trim().toLowerCase() === sessionName;
        });
      }

      var myTechId  = myTech ? myTech.id : null;
      var isPersonal = !!myTech; /* true = show only this person's tasks */

      /* Update page heading + subtitle */
      var hEl = document.getElementById('page-heading');
      var sEl = document.getElementById('page-subheading');

      /* Banner shown below heading */
      var bannerEl = document.createElement('div');
      bannerEl.id = 'tasks-banner';

      if (isPersonal) {
        if (hEl) hEl.textContent = 'My Tasks';
        if (sEl) sEl.textContent =
          'Showing tasks assigned to ' + myTech.name +
          ' (' + myTech.role + '). Tap any task to view details or update its status.';
        bannerEl.style.cssText =
          'background:var(--color-primary-tint);border:1px solid rgba(184,0,8,0.18);' +
          'border-radius:var(--radius);padding:10px 14px;font-size:var(--text-sm);' +
          'color:var(--color-primary);font-weight:600;display:flex;align-items:center;gap:8px;';
        bannerEl.innerHTML =
          '<svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="8" r="7"/><line x1="8" y1="5" x2="8" y2="8"/><circle cx="8" cy="11" r=".5" fill="currentColor" stroke="none"/></svg>' +
          'Signed in as <strong style="margin-inline:4px">' + myTech.name + '</strong> — showing your assigned tasks only.';
      } else {
        if (hEl) hEl.textContent = 'All Tasks';
        if (sEl) sEl.textContent =
          'Showing all maintenance tasks across campus. ' +
          'No technician account matched for "' + (session.name || 'you') + '".';
        bannerEl.style.cssText =
          'background:#F8F9FA;border:1px solid var(--color-border);' +
          'border-radius:var(--radius);padding:10px 14px;font-size:var(--text-sm);' +
          'color:var(--color-muted);font-weight:500;display:flex;align-items:center;gap:8px;';
        bannerEl.innerHTML =
          '<svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="8" r="7"/><line x1="8" y1="5" x2="8" y2="8"/><circle cx="8" cy="11" r=".5" fill="currentColor" stroke="none"/></svg>' +
          'No matching technician found for <strong style="margin-inline:4px">' +
          (session.name || 'your account') +
          '</strong> — displaying all tasks.';
      }

      /* Insert banner just above the filter bar */
      var filterBar = document.querySelector('.tasks-filter-bar');
      if (filterBar && filterBar.parentNode) {
        filterBar.parentNode.insertBefore(bannerEl, filterBar);
      }

      /* Active filters */
      var activeFilters = { status: 'all', priority: 'all' };


      /* Location icon SVG */
      var locIcon = '<svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="7" r="3"/><path d="M8 1C4.69 1 2 3.69 2 7c0 5 6 9 6 9s6-4 6-9c0-3.31-2.69-6-6-6z"/></svg>';
      var calIcon = '<svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="1" y="3" width="14" height="12" rx="1"/><line x1="1" y1="7" x2="15" y2="7"/><line x1="5" y1="1" x2="5" y2="4"/><line x1="11" y1="1" x2="11" y2="4"/></svg>';
      var tagIcon  = '<svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 2h6l6 6-6 6-6-6V2z"/><circle cx="5" cy="5" r="1" fill="currentColor" stroke="none"/></svg>';

      /* Render task list */
      function renderTasks() {
        var allTasks = getTasks();

        /* Filter by matched technician if signed-in user is a technician */
        var tasks = isPersonal && myTechId
          ? allTasks.filter(function (t) { return t.assignedTo === myTechId; })
          : allTasks;

        /* Apply status filter */
        if (activeFilters.status !== 'all') {
          tasks = tasks.filter(function (t) { return t.status === activeFilters.status; });
        }
        /* Apply priority filter */
        if (activeFilters.priority !== 'all') {
          tasks = tasks.filter(function (t) { return t.priority === activeFilters.priority; });
        }

        /* Sort: emergency first, then by date */
        var PRIO_ORDER = { emergency: 0, high: 1, medium: 2, low: 3 };
        tasks = tasks.slice().sort(function (a, b) {
          var pa = PRIO_ORDER[a.priority] !== undefined ? PRIO_ORDER[a.priority] : 99;
          var pb = PRIO_ORDER[b.priority] !== undefined ? PRIO_ORDER[b.priority] : 99;
          if (pa !== pb) return pa - pb;
          return new Date(b.reportedAt).getTime() - new Date(a.reportedAt).getTime();
        });

        var list  = document.getElementById('tasks-list');
        var count = document.getElementById('tasks-count');
        if (count) count.textContent = tasks.length + ' task' + (tasks.length !== 1 ? 's' : '') + ' shown';

        if (!tasks.length) {
          list.innerHTML = '<div class="empty-state">' +
            '<div class="empty-state__icon"><svg width="48" height="48" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="8" y="6" width="32" height="36" rx="2"/><line x1="16" y1="18" x2="32" y2="18"/><line x1="16" y1="24" x2="32" y2="24"/><line x1="16" y1="30" x2="24" y2="30"/></svg></div>' +
            '<p class="empty-state__title">No tasks found</p>' +
            '<p class="empty-state__text">No tasks match the selected filters. Try clearing a filter above.</p>' +
            '</div>';
          return;
        }

        list.innerHTML = tasks.map(function (task) {
          var isStudentReport = !!(task.reportId || task.reportedBy);
          var studentBadge = isStudentReport
            ? '<span class="req-badge req-badge--student" style="background:#EFF6FF;color:#1D4ED8;border:1px solid #BFDBFE;font-weight:600;font-size:0.75rem;padding:2px 8px;border-radius:12px;">Student Report</span>'
            : '';

          return '<a href="task-details.php?id=' + encodeURIComponent(task.id) + '" class="task-card" data-priority="' + task.priority + '" id="task-' + task.id + '">' +
            '<div class="task-card__header">' +
              '<span class="task-card__title">' + task.title + '</span>' +
              '<div class="task-card__chips">' +
                priorityChip(task.priority) +
                statusChip(task.status) +
                studentBadge +
              '</div>' +
            '</div>' +
            '<p class="task-card__desc">' + task.description + '</p>' +
            '<div class="task-card__meta">' +
              '<span class="task-card__meta-item">' + locIcon + task.building + ' · ' + task.room + '</span>' +
              '<span class="task-card__meta-item">' + tagIcon  + task.category + '</span>' +
              '<span class="task-card__meta-item">' + calIcon  + fmtDate(task.reportedAt) + '</span>' +
              (task.reportedBy ? '<span class="task-card__meta-item" style="color:#2563EB;font-weight:600;">Reported by: ' + task.reportedBy + '</span>' : '') +
              '<span class="task-card__meta-item" style="margin-inline-start:auto;font-size:var(--text-xs);font-family:monospace;color:var(--color-muted)">' + task.id + (task.reportId ? ' (' + task.reportId + ')' : '') + '</span>' +
            '</div>' +
          '</a>';
        }).join('');
      }

      renderTasks();

      /* Wire filter buttons */
      document.querySelectorAll('.tasks-filter-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var type  = btn.dataset.filterType;
          var value = btn.dataset.filterValue;
          activeFilters[type] = value;

          /* Update active state for the group */
          document.querySelectorAll('[data-filter-type="' + type + '"]').forEach(function (b) {
            b.classList.toggle('is-active', b.dataset.filterValue === value);
            b.setAttribute('aria-pressed', String(b.dataset.filterValue === value));
          });

          renderTasks();
        });
      });

    })();
  </script>
<script src="../public/js/back-button.js"></script>
<script src="../public/js/nav-switcher.js"></script>
</body>
</html>
