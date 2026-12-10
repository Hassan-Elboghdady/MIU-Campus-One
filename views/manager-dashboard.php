<?php
require_once __DIR__ . '/../middleware/auth.php';
$currentUser = requireRole(['manager', 'admin']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manager Dashboard – CampusOne Maintenance</title>
  <meta name="description" content="Manager view: assign tasks, track all staff activity, review and respond to staff change requests.">
  <meta name="theme-color" content="#B80008">
  <meta name="robots" content="noindex">
  <link rel="icon" type="image/x-icon" href="../public/favicon.ico">
  <link rel="stylesheet" href="../public/css/style.css">
  <link rel="stylesheet" href="../public/css/profile.css">
  <link rel="stylesheet" href="../public/css/student.css">
  <link rel="stylesheet" href="../public/css/maintenance.css">
  <link rel="stylesheet" href="../public/css/roles.css">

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
        <a href="manager-dashboard.php" class="app-nav__link" aria-current="page" id="nav-dashboard">Overview</a>
        <a href="maintenance-team.php"  class="app-nav__link" id="nav-team">Team</a>
        
        <a href="map.php"               class="app-nav__link" id="nav-map">Campus Map</a>
        <a href="emergency.php"         class="app-nav__link" id="nav-emergency">Emergency Map</a>
      </nav>
      <div class="app-header__actions">
        <span class="role-badge role-badge--manager" id="nav-role-badge">Manager</span>
        <div class="dropdown" id="notif-dropdown">
          <button type="button" class="dropdown__trigger" id="notif-trigger" aria-haspopup="true" aria-expanded="false" aria-controls="notif-panel" aria-label="Notifications">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 2a5 5 0 0 1 5 5v3l1.5 2.5H2.5L4 10V7a5 5 0 0 1 5-5z"/><path d="M7 15a2 2 0 0 0 4 0"/></svg>
            <span class="notif-dot" id="notif-dot" style="display:none"></span>
          </button>
          <div class="dropdown__panel" id="notif-panel" role="menu">
            <div class="dropdown__header">Notifications</div>
            <div id="notif-list"><div class="dropdown__empty">No new notifications</div></div>
          </div>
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
          <div class="role-page-label role-page-label--manager">
            <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 6a5 5 0 1 1-10 0 5 5 0 0 1 10 0z"/><path d="M2 14c0-3 2.7-5 6-5s6 2 6 5"/><circle cx="12" cy="4" r="2" fill="currentColor" stroke="none" opacity=".5"/></svg>
            Manager Portal
          </div>
          <h1 class="page-title">Manager Overview</h1>
          <p class="page-subtitle">Full visibility into team activity, task assignments and staff requests.</p>
        </div>
        <div style="display:flex;align-items:center;gap:var(--space-2);flex-wrap:wrap;">
          <a href="maintenance-team.php" class="btn btn-outline" style="text-decoration:none;display:inline-flex;align-items:center;gap:6px;">
            <svg width="15" height="15" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="6" cy="5" r="3"/><path d="M1 14c0-3.3 2.7-5 5-5"/><circle cx="13" cy="5" r="2"/><path d="M11 14c0-2.2 1-4 2-4"/></svg>
            Manage Team
          </a>
          <button type="button" class="btn btn-primary" id="new-task-btn" style="display:inline-flex;align-items:center;gap:6px;">
            <svg width="15" height="15" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="8" y1="3" x2="8" y2="13"/><line x1="3" y1="8" x2="13" y2="8"/></svg>
            New Task
          </button>
        </div>
      </div>

      <!-- Stat counters -->
      <section aria-labelledby="stats-heading">
        <h2 class="visually-hidden" id="stats-heading">Summary statistics</h2>
        <div class="stat-grid" id="stat-grid"><!-- JS --></div>
      </section>

      <!-- ── STAFF ACTIVITY SECTION ── -->
      <section aria-labelledby="staff-activity-heading">
        <div class="manager-section-header">
          <h2 class="manager-section-title" id="staff-activity-heading">
            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="6" cy="5" r="3"/><path d="M1 14c0-3.3 2.7-5 5-5"/><circle cx="13" cy="5" r="2"/><path d="M11 14c0-2.2 1-4 2-4"/></svg>
            Staff Activity
          </h2>
          <span class="manager-section-subtitle">Each technician's current workload and progress.</span>
        </div>
        <div class="manager-staff-grid" id="staff-activity-grid"><!-- JS --></div>
      </section>

      <!-- ── STAFF REQUESTS SECTION ── -->
      <section aria-labelledby="requests-heading">
        <div class="manager-section-header">
          <h2 class="manager-section-title" id="requests-heading">
            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="2" width="12" height="12" rx="2"/><line x1="5" y1="8" x2="11" y2="8"/><line x1="8" y1="5" x2="8" y2="11"/></svg>
            Staff Change Requests
            <span class="req-count-badge" id="req-pending-count" style="display:none">0 Pending</span>
          </h2>
          <span class="manager-section-subtitle">Review and respond to requests submitted by your staff.</span>
        </div>
        <div id="requests-list"><!-- JS --></div>
      </section>

      <!-- ── ALL TASKS TABLE ── -->
      <section aria-labelledby="table-heading" id="tasks-section">
        <div class="data-table-wrap">
          <div class="data-table-toolbar">
            <span class="data-table-toolbar__title" id="table-heading">All Maintenance Requests</span>
            <div class="data-table-search-wrap">
              <svg width="16" height="16" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="9" r="6"/><line x1="13.5" y1="13.5" x2="18" y2="18"/></svg>
              <input type="search" class="data-table-search" id="tbl-search" placeholder="Search requests…" aria-label="Search maintenance requests" autocomplete="off">
            </div>
            <select class="data-table-filter" id="tbl-filter-status" aria-label="Filter by status">
              <option value="">All Statuses</option>
              <option value="pending">Pending</option>
              <option value="in_progress">In Progress</option>
              <option value="resolved">Resolved</option>
              <option value="on_hold">On Hold</option>
            </select>
            <select class="data-table-filter" id="tbl-filter-priority" aria-label="Filter by priority">
              <option value="">All Priorities</option>
              <option value="emergency">Emergency</option>
              <option value="high">High</option>
              <option value="medium">Medium</option>
              <option value="low">Low</option>
            </select>
          </div>
          <div class="data-table-scroller" role="region" aria-label="Maintenance requests table" tabindex="0">
            <table class="data-table" id="main-table" aria-live="polite" aria-atomic="true">
              <thead>
                <tr>
                  <th data-col="id" id="th-id">ID <span class="sort-icon" aria-hidden="true">↕</span></th>
                  <th data-col="title" id="th-title">Title <span class="sort-icon" aria-hidden="true">↕</span></th>
                  <th data-col="priority" id="th-priority">Priority <span class="sort-icon" aria-hidden="true">↕</span></th>
                  <th data-col="status" id="th-status">Status <span class="sort-icon" aria-hidden="true">↕</span></th>
                  <th data-col="assignedTo" id="th-assign">Assigned To</th>
                  <th data-col="building" id="th-building">Location <span class="sort-icon" aria-hidden="true">↕</span></th>
                  <th data-col="reportedAt" id="th-date">Reported <span class="sort-icon" aria-hidden="true">↕</span></th>
                </tr>
              </thead>
              <tbody id="tbl-body"><!-- JS --></tbody>
            </table>
          </div>
          <div class="data-table-footer">
            <span id="tbl-count">Loading…</span>
          </div>
        </div>
      </section>

    </div>
  </main>

  <!-- ===== NEW TASK MODAL ===== -->
  <div class="modal-overlay" id="new-task-modal" role="dialog" aria-modal="true" aria-labelledby="new-task-title" style="display:none">
    <div class="modal-card">
      <div class="modal-card__header">
        <h2 class="modal-card__title" id="new-task-title">Create Maintenance Task</h2>
        <button type="button" class="modal-card__close" id="new-task-close" aria-label="Close">
          <svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="3" y1="3" x2="15" y2="15"/><line x1="15" y1="3" x2="3" y2="15"/></svg>
        </button>
      </div>
      <div class="modal-card__body">
        <div class="form-group">
          <label for="nt-title" class="form-label">Title <span class="required-mark" aria-hidden="true">*</span></label>
          <input type="text" class="form-input" id="nt-title" maxlength="200" placeholder="e.g. Inspect AC compressor in Lab A204">
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-3);">
          <div class="form-group">
            <label for="nt-building" class="form-label">Building <span class="required-mark" aria-hidden="true">*</span></label>
            <select class="form-select" id="nt-building">
              <option value="">Select building…</option>
              <option value="Building R">Building R</option>
              <option value="Building N">Building N</option>
              <option value="MAIN">MAIN</option>
              <option value="Building P">Building P</option>
              <option value="Building S">Building S</option>
            </select>
          </div>
          <div class="form-group">
            <label for="nt-room" class="form-label">Room / Area <span class="required-mark" aria-hidden="true">*</span></label>
            <input type="text" class="form-input" id="nt-room" maxlength="100" placeholder="e.g. Lab 204">
          </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-3);">
          <div class="form-group">
            <label for="nt-category" class="form-label">Category</label>
            <select class="form-select" id="nt-category">
              <option value="auto">Auto-detect</option>
              <option value="electrical">Electrical</option>
              <option value="plumbing">Plumbing</option>
              <option value="hvac">HVAC</option>
              <option value="carpentry">Carpentry</option>
              <option value="elevator">Elevator</option>
              <option value="painting">Painting</option>
              <option value="network">Network</option>
              <option value="cleaning">Cleaning</option>
              <option value="furniture">Furniture</option>
              <option value="structural">Structural</option>
              <option value="general">General Maint.</option>
            </select>
          </div>
          <div class="form-group">
            <label for="nt-priority" class="form-label">Priority</label>
            <select class="form-select" id="nt-priority">
              <option value="medium">Medium</option>
              <option value="low">Low</option>
              <option value="high">High</option>
              <option value="urgent">Urgent</option>
              <option value="emergency">Emergency</option>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label for="nt-assign" class="form-label">Assign Technician <span style="font-weight:400;color:var(--color-muted)">(optional)</span></label>
          <select class="form-select" id="nt-assign">
            <option value="">— Unassigned —</option>
          </select>
        </div>
        <div class="form-group">
          <label for="nt-desc" class="form-label">Description <span class="required-mark" aria-hidden="true">*</span></label>
          <textarea class="status-note-area" id="nt-desc" rows="3" maxlength="2000" placeholder="Describe the maintenance task…"></textarea>
          <span class="form-error" id="nt-error" role="alert"></span>
        </div>
      </div>
      <div class="modal-card__footer">
        <button type="button" class="btn btn-outline" id="new-task-cancel">Cancel</button>
        <button type="button" class="btn btn-primary" id="new-task-submit">Create Task</button>
      </div>
    </div>
  </div>

  <!-- ===== RESPOND TO REQUEST MODAL ===== -->
  <div class="modal-overlay" id="respond-modal" role="dialog" aria-modal="true" aria-labelledby="respond-title" style="display:none">
    <div class="modal-card">
      <div class="modal-card__header">
        <h2 class="modal-card__title" id="respond-title">Respond to Request</h2>
        <button type="button" class="modal-card__close" id="respond-close" aria-label="Close">
          <svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="3" y1="3" x2="15" y2="15"/><line x1="15" y1="3" x2="3" y2="15"/></svg>
        </button>
      </div>
      <div class="modal-card__body">
        <div id="respond-request-info" style="background:var(--color-bg);border:1px solid var(--color-border);border-radius:var(--radius);padding:var(--space-4);margin-block-end:var(--space-4);font-size:var(--text-sm);"></div>
        <div class="form-group">
          <label for="respond-note" class="form-label">Your Reply <span class="required-mark" aria-hidden="true">*</span></label>
          <textarea class="status-note-area" id="respond-note" rows="3" placeholder="Type your response…"></textarea>
          <span class="form-error" id="respond-note-error" role="alert"></span>
        </div>
        <div class="form-group">
          <label for="respond-action" class="form-label">Action</label>
          <select class="form-select" id="respond-action">
            <option value="approved">Approve Request</option>
            <option value="rejected">Reject Request</option>
            <option value="noted">Noted – No Action Yet</option>
          </select>
        </div>
      </div>
      <div class="modal-card__footer">
        <button type="button" class="btn btn-outline" id="respond-cancel">Cancel</button>
        <button type="button" class="btn btn-primary" id="respond-submit">Send Reply</button>
      </div>
    </div>
  </div>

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
        <a href="manager-dashboard.php">Overview</a>
        <a href="maintenance-team.php">Team</a>
        <a href="manager-dashboard.php">All Tasks</a>
      </nav>
      <span class="app-footer__copy">© 2026 Misr International University</span>
    </div>
  </footer>

  <script src="../public/js/maintenance-data.js"></script>
  <script src="../public/js/roles-data.js"></script>
  <script>
    (function () {
      'use strict';

      var session = initRoleNav('manager');
      if (!session) return;

      var state = {
        stats: {},
        team: [],
        tasks: [],
        requests: []
      };

      /* ── STAT CARDS ── */
      var statDefs = [
        { key: 'total',      label: 'Total Requests', cls: 'stat-card--total',      icon: '<svg width="18" height="18" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="14" height="14" rx="2"/><line x1="7" y1="8" x2="13" y2="8"/><line x1="7" y1="11" x2="11" y2="11"/></svg>' },
        { key: 'pending',    label: 'Pending',         cls: 'stat-card--pending',    icon: '<svg width="18" height="18" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="10" cy="10" r="8"/><line x1="10" y1="6" x2="10" y2="10"/><circle cx="10" cy="14" r=".5" fill="currentColor" stroke="none"/></svg>' },
        { key: 'inProgress', label: 'In Progress',     cls: 'stat-card--inprogress', icon: '<svg width="18" height="18" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 10a8 8 0 1 1-4-6.93"/><polyline points="18,2 18,10 12,10"/></svg>' },
        { key: 'resolved',   label: 'Resolved',        cls: 'stat-card--resolved',   icon: '<svg width="18" height="18" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="10" cy="10" r="8"/><polyline points="7,10 9,12 13,8"/></svg>' },
        { key: 'emergency',  label: 'Emergency',       cls: 'stat-card--emergency',  icon: '<svg width="18" height="18" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M10 2L2 18h16L10 2z"/><line x1="10" y1="9" x2="10" y2="13"/><circle cx="10" cy="16" r=".6" fill="currentColor" stroke="none"/></svg>' }
      ];

      function renderStats() {
        var stats = state.stats || {};
        var grid  = document.getElementById('stat-grid');
        if (!grid) return;
        grid.innerHTML = statDefs.map(function (def) {
          return '<div class="stat-card ' + def.cls + '">' +
            '<div class="stat-card__icon">' + def.icon + '</div>' +
            '<div class="stat-card__value" data-stat-key="' + def.key + '">0</div>' +
            '<div class="stat-card__label">' + def.label + '</div>' +
          '</div>';
        }).join('');
        grid.querySelectorAll('.stat-card__value').forEach(function (el) {
          animateCounter(el, stats[el.dataset.statKey] || 0, 700);
        });
      }

      /* ── STAFF ACTIVITY GRID ── */
      function renderStaffActivity() {
        var techs = state.team || [];
        var tasks = state.tasks || [];
        var reqs  = state.requests || [];
        var grid  = document.getElementById('staff-activity-grid');
        if (!grid) return;

        if (!techs.length) {
          grid.innerHTML = '<div class="empty-state" style="grid-column:1/-1;padding-block:var(--space-6)"><p class="empty-state__title">No technicians found</p></div>';
          return;
        }

        grid.innerHTML = techs.map(function (tech) {
          var myTasks  = tasks.filter(function (t) { return Number(t.assignedTo) === Number(tech.id); });
          var pending  = myTasks.filter(function (t) { return t.status === 'pending'; }).length;
          var progress = myTasks.filter(function (t) { return t.status === 'in_progress'; }).length;
          var resolved = myTasks.filter(function (t) { return t.status === 'resolved'; }).length;
          var onHold   = myTasks.filter(function (t) { return t.status === 'on_hold'; }).length;
          var total    = myTasks.length;
          var pct      = total ? Math.round((resolved / total) * 100) : 0;
          var ini      = (tech.name || '?').trim().split(/\s+/).map(function (w) { return w[0]; }).slice(0, 2).join('').toUpperCase();

          var pendingRequests = reqs.filter(function (r) { return Number(r.staffId) === Number(tech.id) && r.status === 'pending'; });
          var reqBadge = pendingRequests.length
            ? '<span class="req-badge req-badge--pending">' + pendingRequests.length + ' Request' + (pendingRequests.length > 1 ? 's' : '') + '</span>'
            : '';

          return '<div class="manager-staff-card" id="staff-card-' + tech.id + '">' +
            '<div class="manager-staff-card__top">' +
              '<div class="team-card__avatar" style="width:44px;height:44px;font-size:var(--text-md);">' + escHtml(ini) + '</div>' +
              '<div style="flex:1;">' +
                '<div style="display:flex;align-items:center;gap:var(--space-2);flex-wrap:wrap;">' +
                  '<span class="team-card__name">' + escHtml(tech.name) + '</span>' + reqBadge +
                '</div>' +
                '<span class="team-card__role">' + escHtml(tech.role) + ' · ' + availChip(tech.availability) + '</span>' +
              '</div>' +
              '<a href="manager-dashboard.php?tech=' + encodeURIComponent(tech.id) + '" class="btn btn-sm btn-outline" style="text-decoration:none;white-space:nowrap;">View Tasks</a>' +
            '</div>' +
            '<div class="manager-staff-card__stats">' +
              '<div class="msc-stat"><span class="msc-stat__num" style="color:var(--color-maint-pending)">' + pending + '</span><span class="msc-stat__label">Pending</span></div>' +
              '<div class="msc-stat"><span class="msc-stat__num" style="color:var(--color-maint-inprogress)">' + progress + '</span><span class="msc-stat__label">In Progress</span></div>' +
              '<div class="msc-stat"><span class="msc-stat__num" style="color:var(--color-maint-resolved)">' + resolved + '</span><span class="msc-stat__label">Resolved</span></div>' +
              '<div class="msc-stat"><span class="msc-stat__num" style="color:var(--color-maint-onhold)">' + onHold + '</span><span class="msc-stat__label">On Hold</span></div>' +
            '</div>' +
            '<div class="manager-staff-card__progress">' +
              '<div style="display:flex;justify-content:space-between;font-size:var(--text-xs);color:var(--color-muted);margin-block-end:5px;">' +
                '<span>Completion</span><span>' + pct + '% of ' + total + ' tasks</span>' +
              '</div>' +
              '<div class="progress-bar-track"><div class="progress-bar-fill" style="width:' + pct + '%"></div></div>' +
            '</div>' +
          '</div>';
        }).join('');
      }

      /* ── CHANGE REQUESTS SECTION ── */
      var activeRequestId = null;

      function renderRequests() {
        var requests = state.requests || [];
        var list     = document.getElementById('requests-list');
        var badge    = document.getElementById('req-pending-count');
        var pending  = requests.filter(function (r) { return r.status === 'pending'; });

        if (badge) {
          if (pending.length) { badge.style.display = 'inline-flex'; badge.textContent = pending.length + ' Pending'; }
          else badge.style.display = 'none';
        }

        if (!list) return;

        if (!requests.length) {
          list.innerHTML = '<div class="empty-state" style="padding-block:var(--space-8)"><div class="empty-state__icon"><svg width="40" height="40" viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="32" height="32" rx="4"/><polyline points="12,20 17,25 28,14"/></svg></div><p class="empty-state__title">No requests yet</p><p class="empty-state__text">Your staff haven\'t submitted any requests.</p></div>';
          return;
        }

        var typeLabels   = { parts:'Parts Needed', reassign:'Reassign Task', extension:'Deadline Extension', resources:'Additional Resources', clarification:'Needs Clarification', other:'Other' };
        var statusColors = { pending: 'var(--color-maint-pending)', approved: 'var(--color-maint-resolved)', noted: 'var(--color-maint-resolved)', rejected: 'var(--color-priority-emergency)' };

        list.innerHTML = requests.map(function (req) {
          var taskTitle = req.taskId ? (req.taskId + (req.taskTitle ? ' – ' + req.taskTitle : '')) : '';
          var isPending = req.status === 'pending';
          var ini = (req.staffName || '?').trim().split(/\s+/).map(function (w) { return w[0]; }).slice(0, 2).join('').toUpperCase();
          return '<div class="request-card" id="req-card-' + req.id + '">' +
            '<div class="request-card__header">' +
              '<div style="display:flex;align-items:center;gap:var(--space-3);">' +
                '<div class="request-card__avatar">' + escHtml(ini) + '</div>' +
                '<div>' +
                  '<div class="request-card__name">' + escHtml(req.staffName || 'Staff') + '</div>' +
                  '<div class="request-card__type">' + escHtml(typeLabels[req.type] || req.type) + (taskTitle ? ' · ' + escHtml(taskTitle) : '') + '</div>' +
                '</div>' +
              '</div>' +
              '<div style="display:flex;align-items:center;gap:var(--space-2);">' +
                '<span style="font-size:var(--text-xs);font-weight:700;padding:3px 8px;border-radius:var(--radius-sm);background:' + (statusColors[req.status] || 'gray') + '22;color:' + (statusColors[req.status] || 'gray') + ';text-transform:uppercase;letter-spacing:.06em">' + escHtml(req.status) + '</span>' +
                '<span style="font-size:var(--text-xs);color:var(--color-muted)">' + escHtml(fmtDate(req.createdAt)) + '</span>' +
              '</div>' +
            '</div>' +
            '<div class="request-card__message">' + escHtml(req.message) + '</div>' +
            (req.managerNote ? '<div class="request-card__reply"><strong>Your reply:</strong> ' + escHtml(req.managerNote) + '</div>' : '') +
            (isPending ? '<div style="margin-block-start:var(--space-3);">' +
              '<button type="button" class="btn btn-sm btn-primary" data-req-id="' + req.id + '" id="respond-btn-' + req.id + '">Respond</button>' +
            '</div>' : '') +
          '</div>';
        }).join('');

        list.querySelectorAll('[data-req-id]').forEach(function (btn) {
          btn.addEventListener('click', function () {
            activeRequestId = Number(btn.dataset.reqId);
            var req = state.requests.find(function (r) { return Number(r.id) === activeRequestId; });
            if (!req) return;
            var infoEl = document.getElementById('respond-request-info');
            if (infoEl) infoEl.innerHTML = '<strong>' + escHtml(req.staffName || 'Staff') + '</strong> · ' + escHtml(typeLabels[req.type] || req.type) + '<br><span style="color:var(--color-muted)">' + escHtml(req.message) + '</span>';
            var modal2 = document.getElementById('respond-modal');
            if (modal2) { modal2.style.display = 'flex'; document.body.style.overflow = 'hidden'; }
          });
        });
      }

      /* ── RESPOND MODAL ── */
      var respondModal  = document.getElementById('respond-modal');
      var respondClose  = document.getElementById('respond-close');
      var respondCancel = document.getElementById('respond-cancel');
      var respondSubmit = document.getElementById('respond-submit');
      var respondNote   = document.getElementById('respond-note');
      var respondNoteErr= document.getElementById('respond-note-error');

      function closeRespondModal() { if (respondModal) { respondModal.style.display = 'none'; document.body.style.overflow = ''; } }
      if (respondClose)  respondClose.addEventListener('click', closeRespondModal);
      if (respondCancel) respondCancel.addEventListener('click', closeRespondModal);
      respondModal && respondModal.addEventListener('click', function (e) { if (e.target === respondModal) closeRespondModal(); });

      if (respondSubmit) {
        respondSubmit.addEventListener('click', function () {
          var note = (respondNote ? respondNote.value : '').trim();
          if (!note) {
            if (respondNoteErr) { respondNoteErr.textContent = 'Please write a reply.'; respondNoteErr.classList.add('is-visible'); }
            return;
          }
          if (respondNoteErr) { respondNoteErr.textContent = ''; respondNoteErr.classList.remove('is-visible'); }
          var action = document.getElementById('respond-action') ? document.getElementById('respond-action').value : 'noted';
          respondSubmit.disabled = true;
          respondSubmit.textContent = 'Sending…';
          RolesApi.respondChangeRequest(activeRequestId, action, note)
            .then(function () {
              closeRespondModal();
              if (respondNote) respondNote.value = '';
              showToast('Reply sent to staff member.', 'success');
              return refreshAll();
            })
            .catch(function (err) {
              showToast(err.message || 'Could not send reply.', 'error');
            })
            .finally(function () {
              respondSubmit.disabled = false;
              respondSubmit.textContent = 'Send Reply';
            });
        });
      }

      /* ── NEW TASK MODAL ── */
      var newTaskModal  = document.getElementById('new-task-modal');
      var newTaskBtn    = document.getElementById('new-task-btn');
      var newTaskClose  = document.getElementById('new-task-close');
      var newTaskCancel = document.getElementById('new-task-cancel');
      var newTaskSubmit = document.getElementById('new-task-submit');
      var ntErr         = document.getElementById('nt-error');

      function openNewTaskModal() {
        var sel = document.getElementById('nt-assign');
        if (sel) sel.innerHTML = buildTechOptions('');
        if (ntErr) { ntErr.textContent = ''; ntErr.classList.remove('is-visible'); }
        if (newTaskModal) { newTaskModal.style.display = 'flex'; document.body.style.overflow = 'hidden'; }
      }
      function closeNewTaskModal() {
        if (newTaskModal) { newTaskModal.style.display = 'none'; document.body.style.overflow = ''; }
      }
      if (newTaskBtn)    newTaskBtn.addEventListener('click', openNewTaskModal);
      if (newTaskClose)  newTaskClose.addEventListener('click', closeNewTaskModal);
      if (newTaskCancel) newTaskCancel.addEventListener('click', closeNewTaskModal);
      newTaskModal && newTaskModal.addEventListener('click', function (e) { if (e.target === newTaskModal) closeNewTaskModal(); });

      if (newTaskSubmit) {
        newTaskSubmit.addEventListener('click', function () {
          var title    = (document.getElementById('nt-title').value || '').trim();
          var building = (document.getElementById('nt-building').value || '').trim();
          var room     = (document.getElementById('nt-room').value || '').trim();
          var category = document.getElementById('nt-category').value;
          var priority = document.getElementById('nt-priority').value;
          var assignTo = document.getElementById('nt-assign').value;
          var desc     = (document.getElementById('nt-desc').value || '').trim();

          if (!title || !building || !room || !desc) {
            if (ntErr) { ntErr.textContent = 'Title, building, room, and description are required.'; ntErr.classList.add('is-visible'); }
            return;
          }
          if (ntErr) { ntErr.textContent = ''; ntErr.classList.remove('is-visible'); }

          newTaskSubmit.disabled = true;
          newTaskSubmit.textContent = 'Creating…';
          MaintApi.createTask({
            title: title,
            building: building,
            room: room,
            category: category,
            priority: priority,
            assigned_to: assignTo || null,
            description: desc
          }).then(function (task) {
            closeNewTaskModal();
            document.getElementById('nt-title').value = '';
            document.getElementById('nt-building').value = '';
            document.getElementById('nt-room').value = '';
            document.getElementById('nt-desc').value = '';
            showToast('Task ' + task.id + ' created.', 'success');
            return refreshAll();
          }).catch(function (err) {
            if (ntErr) { ntErr.textContent = err.message || 'Could not create task.'; ntErr.classList.add('is-visible'); }
          }).finally(function () {
            newTaskSubmit.disabled = false;
            newTaskSubmit.textContent = 'Create Task';
          });
        });
      }

      /* ── TASKS TABLE ── */
      var sortCol = 'reportedAt', sortAsc = false;
      var currentFilter = { search: '', status: '', priority: '', tech: '' };

      function applyTechUrlParam() {
        var params = new URLSearchParams(window.location.search);
        var techId = params.get('tech');
        if (!techId || document.getElementById('tech-filter-banner')) return;
        var tech = state.team.find(function (t) { return String(t.id) === String(techId); });
        if (!tech) return;
        currentFilter.tech = String(tech.id);
        var banner = document.createElement('div');
        banner.id = 'tech-filter-banner';
        banner.style.cssText = 'display:flex;align-items:center;justify-content:space-between;gap:12px;background:#EFF6FF;border:1px solid #BFDBFE;border-radius:var(--radius);padding:10px 16px;margin-block-end:var(--space-4);font-size:var(--text-sm);';
        banner.innerHTML = '<span><strong style="color:#1D4ED8">Filtered:</strong> Showing tasks for <strong>' + escHtml(tech.name) + '</strong></span>' +
          '<a href="manager-dashboard.php" style="font-size:12px;font-weight:600;color:#1D4ED8;text-decoration:none;">&times; Clear filter</a>';
        var wrap = document.querySelector('.data-table-wrap');
        if (wrap) wrap.insertBefore(banner, wrap.firstChild);
        setTimeout(function () {
          var sec = document.getElementById('tasks-section') || wrap;
          if (sec) sec.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }, 150);
      }

      function buildTechOptions(selectedId) {
        var techs = state.team || [];
        var opts  = '<option value="">— Unassigned —</option>';
        techs.forEach(function (t) {
          var sel = Number(t.id) === Number(selectedId) ? ' selected' : '';
          opts += '<option value="' + t.id + '"' + sel + '>' + escHtml(t.name) + '</option>';
        });
        return opts;
      }

      var PRIO_ORDER = { emergency: 0, urgent: 1, high: 2, medium: 3, low: 4 };

      function renderTable() {
        var allTasks = state.tasks || [];
        var q = currentFilter.search.toLowerCase();
        var filtered = allTasks.filter(function (t) {
          return (!q || (t.id + ' ' + (t.reportId || '') + ' ' + t.title + ' ' + t.building + ' ' + t.room).toLowerCase().indexOf(q) !== -1) &&
                 (!currentFilter.status   || t.status === currentFilter.status) &&
                 (!currentFilter.priority || t.priority === currentFilter.priority) &&
                 (!currentFilter.tech     || String(t.assignedTo || '') === String(currentFilter.tech));
        });
        filtered = filtered.slice().sort(function (a, b) {
          var va = a[sortCol] || '', vb = b[sortCol] || '';
          if (sortCol === 'priority') { va = PRIO_ORDER[va] !== undefined ? PRIO_ORDER[va] : 99; vb = PRIO_ORDER[vb] !== undefined ? PRIO_ORDER[vb] : 99; return sortAsc ? va - vb : vb - va; }
          if (sortCol === 'reportedAt') { va = new Date(va).getTime() || 0; vb = new Date(vb).getTime() || 0; return sortAsc ? va - vb : vb - va; }
          va = String(va).toLowerCase(); vb = String(vb).toLowerCase();
          return sortAsc ? (va < vb ? -1 : va > vb ? 1 : 0) : (vb < va ? -1 : vb > va ? 1 : 0);
        });

        var tbody   = document.getElementById('tbl-body');
        var countEl = document.getElementById('tbl-count');
        document.querySelectorAll('.data-table th').forEach(function (th) {
          th.classList.toggle('is-sorted', th.dataset.col === sortCol);
          var ic = th.querySelector('.sort-icon');
          if (ic && th.dataset.col === sortCol) ic.textContent = sortAsc ? '↑' : '↓';
          else if (ic) ic.textContent = '↕';
        });
        if (countEl) countEl.textContent = filtered.length + ' of ' + allTasks.length + ' requests';
        if (!tbody) return;

        if (!filtered.length) {
          tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:var(--space-8);color:var(--color-muted);">No maintenance tasks match your filters.</td></tr>';
          return;
        }

        tbody.innerHTML = filtered.map(function (task) {
          var rptBadge = task.isStudentReport ? ' <span style="font-size:0.7rem;font-weight:600;color:#1D4ED8;background:#EFF6FF;padding:2px 6px;border-radius:4px;border:1px solid #BFDBFE;">Student</span>' : '';
          return '<tr data-task-id="' + escHtml(task.id) + '" role="row">' +
            '<td class="td-id">' + escHtml(task.id) + '</td>' +
            '<td><a href="task-details.php?id=' + encodeURIComponent(task.id) + '" style="color:var(--color-ink);font-weight:600;text-decoration:none;" onmouseover="this.style.color=\'var(--color-primary)\'" onmouseout="this.style.color=\'var(--color-ink)\'">' + escHtml(task.title) + '</a>' + rptBadge + '</td>' +
            '<td>' + priorityChip(task.priority) + '</td>' +
            '<td>' + statusChip(task.status) + '</td>' +
            '<td><select class="assign-select" data-task-id="' + escHtml(task.id) + '" aria-label="Assign technician">' + buildTechOptions(task.assignedTo) + '</select></td>' +
            '<td class="td-muted">' + escHtml(task.building) + ' · ' + escHtml(task.room) + '</td>' +
            '<td class="td-muted">' + escHtml(fmtDate(task.reportedAt)) + '</td>' +
          '</tr>';
        }).join('');

        tbody.querySelectorAll('.assign-select').forEach(function (sel) {
          sel.addEventListener('change', function (e) {
            e.stopPropagation();
            var taskId = sel.dataset.taskId;
            var techId = sel.value ? Number(sel.value) : null;
            sel.disabled = true;
            MaintApi.assignTask(taskId, techId)
              .then(function () {
                var assignedTech = techId ? state.team.find(function (t) { return Number(t.id) === techId; }) : null;
                showToast(assignedTech ? 'Assigned to ' + assignedTech.name : 'Technician unassigned.', 'success');
                return refreshAll();
              })
              .catch(function (err) {
                showToast(err.message || 'Assignment failed.', 'error');
                renderTable();
              });
          });
        });

        tbody.querySelectorAll('tr[data-task-id]').forEach(function (row) {
          row.addEventListener('click', function (e) {
            if (e.target.tagName === 'SELECT' || e.target.tagName === 'OPTION' || e.target.tagName === 'A') return;
            window.location.href = 'task-details.php?id=' + encodeURIComponent(row.dataset.taskId);
          });
        });
      }

      document.querySelectorAll('.data-table th[data-col]').forEach(function (th) {
        th.addEventListener('click', function () {
          var col = th.dataset.col; if (!col || col === 'assignedTo') return;
          if (sortCol === col) sortAsc = !sortAsc; else { sortCol = col; sortAsc = true; }
          renderTable();
        });
      });
      document.getElementById('tbl-search').addEventListener('input', function () { currentFilter.search = this.value; renderTable(); });
      document.getElementById('tbl-filter-status').addEventListener('change', function () { currentFilter.status = this.value; renderTable(); });
      document.getElementById('tbl-filter-priority').addEventListener('change', function () { currentFilter.priority = this.value; renderTable(); });

      function refreshAll() {
        return Promise.all([
          MaintApi.getStats(),
          MaintApi.getTeam(),
          MaintApi.getTasks(),
          RolesApi.getChangeRequests()
        ]).then(function (res) {
          state.stats    = res[0] || {};
          state.team     = res[1] || [];
          state.tasks    = res[2] || [];
          state.requests = res[3] || [];
          applyTechUrlParam();
          renderStats();
          renderStaffActivity();
          renderRequests();
          renderTable();
          if (typeof initNotificationsBell === 'function') initNotificationsBell();
        }).catch(function (err) {
          showToast(err.message || 'Failed to load dashboard data.', 'error');
        });
      }

      refreshAll();

    })();
  </script>
<script src="../public/js/back-button.js"></script>
<script src="../public/js/nav-switcher.js"></script>
</body>
</html>
