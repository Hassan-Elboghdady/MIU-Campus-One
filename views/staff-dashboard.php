<?php
require_once __DIR__ . '/../middleware/auth.php';
$currentUser = requireRole(['staff', 'technician', 'manager', 'admin']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Dashboard – CampusOne Maintenance Staff</title>
  <meta name="description" content="Staff maintenance dashboard. View your assigned tasks, update progress and submit change requests.">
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
      <a href="staff-dashboard.php" class="app-header__logo" aria-label="Go to CampusOne home">
        <img src="../public/images/logo.png" alt="MIU logo" width="36" height="36">
        <div class="app-header__logo-text">
          <span class="app-header__logo-abbr">MIU</span>
          <span class="app-header__logo-sub">Misr International University</span>
        </div>
        <span class="app-header__logo-divider" aria-hidden="true"></span>
        <span class="app-header__logo-brand">CampusOne</span>
      </a>
      <nav class="app-nav" id="app-nav" aria-label="Main navigation">
        <a href="staff-dashboard.php" class="app-nav__link" aria-current="page" id="nav-dashboard">My Tasks</a>
        <a href="my-reports.php"      class="app-nav__link" id="nav-reports">My Reports</a>
        <a href="map.php"             class="app-nav__link" id="nav-map">Campus Map</a>
        <a href="emergency.php"       class="app-nav__link" id="nav-emergency">Emergency Map</a>
      </nav>
      <div class="app-header__actions">
        <!-- Role badge -->
        <span class="role-badge role-badge--staff" id="nav-role-badge">Staff</span>
        <!-- Notifications -->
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
        <!-- Profile -->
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
          <div class="role-page-label role-page-label--staff">
            <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="6" r="3"/><path d="M2 14c0-3.3 2.7-6 6-6s6 2.7 6 6"/></svg>
            Staff Portal
          </div>
          <h1 class="page-title" id="staff-greeting">My Tasks</h1>
          <p class="page-subtitle" id="staff-subtitle">Your assigned maintenance tasks. Update status and submit notes to your manager.</p>
        </div>
        <div style="display:flex;align-items:center;gap:var(--space-2);flex-wrap:wrap;">
          <button type="button" class="btn btn-outline" id="request-btn" style="display:inline-flex;align-items:center;gap:6px;">
            <svg width="15" height="15" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="8" r="7"/><line x1="8" y1="5" x2="8" y2="11"/><line x1="5" y1="8" x2="11" y2="8"/></svg>
            Submit Request
          </button>
        </div>
      </div>

      <!-- Stats mini row -->
      <div class="staff-stat-row" id="staff-stat-row">
        <!-- injected by JS -->
      </div>

      <!-- Manager replies banner (injected by JS) -->
      <div id="manager-replies-section"></div>

      <!-- Filter tabs -->
      <div class="tasks-filter-bar" role="group" aria-label="Filter tasks">
        <span class="tasks-filter-bar__label">View:</span>
        <div class="tasks-filter-bar__group" role="group" aria-label="Filter by assignment scope">
          <button type="button" class="tasks-filter-btn is-active" data-filter-type="scope" data-filter-value="mine" id="filter-scope-mine">My Claimed Tasks</button>
          <button type="button" class="tasks-filter-btn" data-filter-type="scope" data-filter-value="all" id="filter-scope-all">Available to Claim</button>
        </div>
        <span class="tasks-filter-bar__sep" aria-hidden="true"></span>
        <span class="tasks-filter-bar__label">Status:</span>
        <div class="tasks-filter-bar__group" role="group" aria-label="Filter by status">
          <button type="button" class="tasks-filter-btn is-active" data-filter-type="status" data-filter-value="all" id="filter-status-all">All</button>
          <button type="button" class="tasks-filter-btn" data-filter-type="status" data-filter-value="pending"     id="filter-status-pending">Pending</button>
          <button type="button" class="tasks-filter-btn" data-filter-type="status" data-filter-value="in_progress" id="filter-status-inprogress">In Progress</button>
          <button type="button" class="tasks-filter-btn" data-filter-type="status" data-filter-value="resolved"    id="filter-status-resolved">Resolved</button>
          <button type="button" class="tasks-filter-btn" data-filter-type="status" data-filter-value="on_hold"     id="filter-status-onhold">On Hold</button>
        </div>
        <span class="tasks-filter-bar__sep" aria-hidden="true"></span>
        <span class="tasks-filter-bar__label">Priority:</span>
        <div class="tasks-filter-bar__group" role="group" aria-label="Filter by priority">
          <button type="button" class="tasks-filter-btn is-active" data-filter-type="priority" data-filter-value="all" id="filter-prio-all">All</button>
          <button type="button" class="tasks-filter-btn" data-filter-type="priority" data-filter-value="emergency" id="filter-prio-emergency">🔴 Emergency</button>
          <button type="button" class="tasks-filter-btn" data-filter-type="priority" data-filter-value="high"      id="filter-prio-high">High</button>
          <button type="button" class="tasks-filter-btn" data-filter-type="priority" data-filter-value="medium"    id="filter-prio-medium">Medium</button>
          <button type="button" class="tasks-filter-btn" data-filter-type="priority" data-filter-value="low"       id="filter-prio-low">Low</button>
        </div>
      </div>

      <p class="list-count" id="tasks-count" aria-live="polite" aria-atomic="true"></p>

      <!-- Task list -->
      <div class="tasks-list" id="tasks-list" aria-live="polite" aria-atomic="true">
        <!-- Cards injected by JS -->
      </div>

    </div>
  </main>

  <!-- ===== CHANGE REQUEST MODAL ===== -->
  <div class="modal-overlay" id="request-modal" role="dialog" aria-modal="true" aria-labelledby="modal-title" style="display:none">
    <div class="modal-card">
      <div class="modal-card__header">
        <h2 class="modal-card__title" id="modal-title">Submit a Request to Manager</h2>
        <button type="button" class="modal-card__close" id="modal-close" aria-label="Close">
          <svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="3" y1="3" x2="15" y2="15"/><line x1="15" y1="3" x2="3" y2="15"/></svg>
        </button>
      </div>
      <div class="modal-card__body">
        <div class="form-group">
          <label for="req-type" class="form-label">Request Type <span class="required-mark" aria-hidden="true">*</span></label>
          <select class="form-select" id="req-type">
            <option value="reassign">Reassign Task</option>
            <option value="extension">Request Deadline Extension</option>
            <option value="resources">Need Additional Resources</option>
            <option value="clarification">Needs Clarification</option>
            <option value="other">Other</option>
          </select>
        </div>
        <div class="form-group">
          <label for="req-task" class="form-label">Related Task <span style="font-weight:400;color:var(--color-muted)">(optional)</span></label>
          <select class="form-select" id="req-task">
            <option value="">— Not task-specific —</option>
          </select>
        </div>
        <div class="form-group">
          <label for="req-message" class="form-label">Message <span class="required-mark" aria-hidden="true">*</span></label>
          <textarea class="status-note-area" id="req-message" rows="4" placeholder="Describe your request clearly…"></textarea>
          <span class="form-error" id="req-message-error" role="alert"></span>
        </div>
      </div>
      <div class="modal-card__footer">
        <button type="button" class="btn btn-outline" id="modal-cancel">Cancel</button>
        <button type="button" class="btn btn-primary" id="modal-submit">
          <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="2" y1="8" x2="14" y2="8"/><polyline points="8,2 14,8 8,14"/></svg>
          Send to Manager
        </button>
      </div>
    </div>
  </div>

  <!-- ===== DELETE CONFIRM MODAL ===== -->
  <div class="modal-overlay" id="delete-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="delete-confirm-title" style="display:none">
    <div class="modal-card" style="max-width:440px;">
      <div class="modal-card__header">
        <h2 class="modal-card__title" id="delete-confirm-title" style="display:flex;align-items:center;gap:8px;">
          <svg width="18" height="18" viewBox="0 0 16 16" fill="none" stroke="#DC2626" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3,5 13,5"/><path d="M6 5V3h4v2"/><rect x="3" y="5" width="10" height="9" rx="1"/><line x1="6" y1="8" x2="6" y2="11"/><line x1="10" y1="8" x2="10" y2="11"/></svg>
          Delete Resolved Task
        </h2>
        <button type="button" class="modal-card__close" id="delete-confirm-close" aria-label="Close">
          <svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="3" y1="3" x2="15" y2="15"/><line x1="15" y1="3" x2="3" y2="15"/></svg>
        </button>
      </div>
      <div class="modal-card__body">
        <p style="font-size:var(--text-md);color:var(--color-ink);margin:0 0 8px;">
          Are you sure you want to <strong style="color:#DC2626;">permanently delete</strong> this resolved task?
        </p>
        <p style="font-size:var(--text-sm);color:var(--color-muted);margin:0;">This action cannot be undone. The task will be removed from the system.</p>
      </div>
      <div class="modal-card__footer">
        <button type="button" class="btn btn-outline" id="delete-confirm-cancel">Cancel</button>
        <button type="button" class="btn" id="delete-confirm-ok" style="background:#DC2626;color:#fff;border:none;">
          <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3,5 13,5"/><path d="M6 5V3h4v2"/><rect x="3" y="5" width="10" height="9" rx="1"/><line x1="6" y1="8" x2="6" y2="11"/><line x1="10" y1="8" x2="10" y2="11"/></svg>
          Yes, Delete
        </button>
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
        <a href="staff-dashboard.php">My Tasks</a>
        <a href="my-reports.php">My Reports</a>
        <a href="map.php">Campus Map</a>
      </nav>
      <span class="app-footer__copy">© 2026 Misr International University</span>
    </div>
  </footer>

  <script src="../public/js/maintenance-data.js"></script>
  <script src="../public/js/roles-data.js"></script>
  <script>
    (function () {
      'use strict';

      var session = initRoleNav('staff');
      if (!session) return;

      var state = {
        myTasks: [],
        unassignedTasks: [],
        requests: [],
        notifications: [],
        stats: {}
      };

      /* ── Greeting ── */
      var greetEl = document.getElementById('staff-greeting');
      var subEl   = document.getElementById('staff-subtitle');
      if (greetEl) greetEl.textContent = 'Welcome, ' + (session.name || 'Staff') + '!';
      if (subEl)   subEl.textContent   = 'Showing tasks for ' + (session.name || 'you') + '. View student reports, update progress, or claim available tasks.';

      /* ── Mini stats ── */
      function renderStats() {
        var myTasks = state.myTasks || [];
        var mine    = (state.stats && state.stats.mine) ? state.stats.mine : null;
        var row     = document.getElementById('staff-stat-row');
        if (!row) return;
        var defs = [
          { label: 'My Assigned Tasks', val: mine ? mine.total      : myTasks.length, cls: 'staff-stat--total' },
          { label: 'Pending',           val: mine ? mine.pending    : myTasks.filter(function (t) { return t.status === 'pending'; }).length, cls: 'staff-stat--pending' },
          { label: 'In Progress',       val: mine ? mine.inProgress : myTasks.filter(function (t) { return t.status === 'in_progress'; }).length, cls: 'staff-stat--progress' },
          { label: 'Resolved',          val: mine ? mine.resolved   : myTasks.filter(function (t) { return t.status === 'resolved'; }).length, cls: 'staff-stat--resolved' }
        ];
        row.innerHTML = defs.map(function (d) {
          return '<div class="staff-stat ' + d.cls + '"><div class="staff-stat__val">' + d.val + '</div><div class="staff-stat__label">' + d.label + '</div></div>';
        }).join('');
      }

      /* ── Filters ── */
      var activeFilters = { scope: 'mine', status: 'all', priority: 'all' };

      var locIcon = '<svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="7" r="3"/><path d="M8 1C4.69 1 2 3.69 2 7c0 5 6 9 6 9s6-4 6-9c0-3.31-2.69-6-6-6z"/></svg>';
      var calIcon = '<svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="1" y="3" width="14" height="12" rx="1"/><line x1="1" y1="7" x2="15" y2="7"/><line x1="5" y1="1" x2="5" y2="4"/><line x1="11" y1="1" x2="11" y2="4"/></svg>';
      var tagIcon = '<svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 2h6l6 6-6 6-6-6V2z"/><circle cx="5" cy="5" r="1" fill="currentColor" stroke="none"/></svg>';

      /* ── Delete confirm modal wiring ── */
      var deleteConfirmModal = document.getElementById('delete-confirm-modal');
      var pendingDeleteId = null;

      function openDeleteConfirm(taskId) {
        pendingDeleteId = taskId;
        if (deleteConfirmModal) { deleteConfirmModal.style.display = 'flex'; document.body.style.overflow = 'hidden'; }
      }
      function closeDeleteConfirm() {
        pendingDeleteId = null;
        if (deleteConfirmModal) { deleteConfirmModal.style.display = 'none'; document.body.style.overflow = ''; }
      }

      var delClose  = document.getElementById('delete-confirm-close');
      var delCancel = document.getElementById('delete-confirm-cancel');
      var delOk     = document.getElementById('delete-confirm-ok');
      if (delClose)  delClose.addEventListener('click', closeDeleteConfirm);
      if (delCancel) delCancel.addEventListener('click', closeDeleteConfirm);
      deleteConfirmModal && deleteConfirmModal.addEventListener('click', function (e) { if (e.target === deleteConfirmModal) closeDeleteConfirm(); });

      if (delOk) {
        delOk.addEventListener('click', function () {
          if (!pendingDeleteId) { closeDeleteConfirm(); return; }
          var tId = pendingDeleteId;
          closeDeleteConfirm();
          MaintApi.deleteTask(tId)
            .then(function () {
              showToast('Task removed from staff dashboard.', 'success');
              return refreshAll();
            })
            .catch(function (err) {
              showToast(err.message || 'Could not remove task.', 'error');
            });
        });
      }

      function renderTasks() {
        var tasks = activeFilters.scope === 'mine'
          ? (state.myTasks || []).slice()
          : (state.unassignedTasks || []).slice();

        if (activeFilters.status !== 'all')   tasks = tasks.filter(function (t) { return t.status   === activeFilters.status; });
        if (activeFilters.priority !== 'all') tasks = tasks.filter(function (t) { return t.priority === activeFilters.priority; });

        var PRIO = { emergency: 0, urgent: 1, high: 2, medium: 3, low: 4 };
        tasks.sort(function (a, b) {
          var pa = PRIO[a.priority] !== undefined ? PRIO[a.priority] : 99;
          var pb = PRIO[b.priority] !== undefined ? PRIO[b.priority] : 99;
          if (pa !== pb) return pa - pb;
          return new Date(b.reportedAt).getTime() - new Date(a.reportedAt).getTime();
        });

        var list       = document.getElementById('tasks-list');
        var count      = document.getElementById('tasks-count');
        var scopeLabel = activeFilters.scope === 'mine' ? ' (My Claimed Tasks)' : ' (Available to Claim)';
        if (count) count.textContent = tasks.length + ' task' + (tasks.length !== 1 ? 's' : '') + ' shown' + scopeLabel;

        if (!tasks.length) {
          var emptyMsg = activeFilters.scope === 'mine'
            ? 'You have no claimed tasks yet. Switch to "Available to Claim" to pick up new student reports.'
            : 'No unclaimed student reports at the moment. Check back later.';
          list.innerHTML = '<div class="empty-state"><div class="empty-state__icon"><svg width="48" height="48" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="8" y="6" width="32" height="36" rx="2"/><line x1="16" y1="18" x2="32" y2="18"/><line x1="16" y1="24" x2="32" y2="24"/><line x1="16" y1="30" x2="24" y2="30"/></svg></div><p class="empty-state__title">No tasks found</p><p class="empty-state__text">' + emptyMsg + '</p></div>';
          return;
        }

        list.innerHTML = tasks.map(function (task) {
          var hasRequest = (state.requests || []).some(function (r) {
            return r.taskId === task.id && r.status === 'pending';
          });

          var unassignedClaim = (activeFilters.scope === 'all' && !task.assignedTo)
            ? '<button type="button" class="btn btn-sm btn-primary claim-task-btn" data-claim-id="' + escHtml(task.id) + '" style="margin-inline-start:auto;padding:4px 10px;font-size:0.75rem;">Claim Task</button>'
            : '';

          var deleteBtn = (activeFilters.scope === 'mine' && task.status === 'resolved')
            ? '<button type="button" class="btn btn-sm delete-task-btn" data-delete-id="' + escHtml(task.id) + '" style="margin-inline-start:auto;padding:4px 10px;font-size:0.75rem;background:#FEF2F2;color:#DC2626;border:1px solid #FECACA;border-radius:var(--radius);cursor:pointer;font-weight:600;display:inline-flex;align-items:center;gap:4px;" title="Delete resolved task"><svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3,5 13,5"/><path d="M6 5V3h4v2"/><rect x="3" y="5" width="10" height="9" rx="1"/><line x1="6" y1="8" x2="6" y2="11"/><line x1="10" y1="8" x2="10" y2="11"/></svg>Delete</button>'
            : '';

          var rptBadge = task.isStudentReport
            ? '<span class="req-badge req-badge--student" style="background:#EFF6FF;color:#1D4ED8;border:1px solid #BFDBFE;font-weight:600;">Student Report</span>'
            : '';

          return '<a href="task-details.php?id=' + encodeURIComponent(task.id) + '" class="task-card" data-priority="' + escHtml(task.priority) + '" id="task-' + escHtml(task.id) + '">' +
            '<div class="task-card__header">' +
              '<span class="task-card__title">' + escHtml(task.title) + '</span>' +
              '<div class="task-card__chips">' +
                priorityChip(task.priority) +
                statusChip(task.status) +
                rptBadge +
                (hasRequest ? '<span class="req-badge">Request Pending</span>' : '') +
              '</div>' +
            '</div>' +
            '<p class="task-card__desc">' + escHtml(task.description) + '</p>' +
            '<div class="task-card__meta">' +
              '<span class="task-card__meta-item">' + locIcon + escHtml(task.building) + ' · ' + escHtml(task.room) + '</span>' +
              '<span class="task-card__meta-item">' + tagIcon + escHtml(task.category) + '</span>' +
              '<span class="task-card__meta-item">' + calIcon + escHtml(fmtDate(task.reportedAt)) + '</span>' +
              (task.reportedBy ? '<span class="task-card__meta-item" style="color:#2563EB;font-weight:600;">Reported by: ' + escHtml(task.reportedBy) + '</span>' : '') +
              unassignedClaim +
              deleteBtn +
              '<span class="task-card__meta-item" style="margin-inline-start:' + (unassignedClaim || deleteBtn ? '8px' : 'auto') + ';font-size:var(--text-xs);font-family:monospace;color:var(--color-muted)">' + escHtml(task.id) + (task.reportId ? ' (' + escHtml(task.reportId) + ')' : '') + '</span>' +
            '</div>' +
          '</a>';
        }).join('');

        list.querySelectorAll('.claim-task-btn').forEach(function (cBtn) {
          cBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            var tId = cBtn.dataset.claimId;
            cBtn.disabled = true;
            cBtn.textContent = 'Claiming…';
            MaintApi.claimTask(tId)
              .then(function () {
                showToast('You have claimed task ' + tId + '!', 'success');
                return refreshAll();
              })
              .catch(function (err) {
                showToast(err.message || 'Could not claim task.', 'error');
                return refreshAll();
              });
          });
        });

        list.querySelectorAll('.delete-task-btn').forEach(function (dBtn) {
          dBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            openDeleteConfirm(dBtn.dataset.deleteId);
          });
        });
      }

      /* ── Filter buttons ── */
      document.querySelectorAll('.tasks-filter-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var type  = btn.dataset.filterType;
          var value = btn.dataset.filterValue;
          activeFilters[type] = value;
          document.querySelectorAll('[data-filter-type="' + type + '"]').forEach(function (b) {
            b.classList.toggle('is-active', b.dataset.filterValue === value);
          });
          renderTasks();
        });
      });

      /* ── Manager Replies Banner (backed by unread notifications + change requests) ── */
      function renderManagerReplies() {
        var section = document.getElementById('manager-replies-section');
        if (!section) return;

        var typeLabels = { parts:'Parts Needed', reassign:'Reassign Task', extension:'Deadline Extension', resources:'Additional Resources', clarification:'Needs Clarification', other:'Other' };
        var unreadReplyNotifs = (state.notifications || []).filter(function (n) {
          return n.type === 'change_request_reply' && !n.isRead;
        });

        if (!unreadReplyNotifs.length) {
          section.innerHTML = '';
          return;
        }

        var answeredReqs = (state.requests || []).filter(function (r) {
          return r.status === 'approved' || r.status === 'rejected' || r.status === 'noted';
        });

        section.innerHTML = unreadReplyNotifs.map(function (notif) {
          var matchedReq = answeredReqs.find(function (r) {
            return r.managerNote && r.managerNote === notif.message;
          });
          var isRejected = notif.title.toLowerCase().indexOf('rejected') !== -1 || (matchedReq && matchedReq.status === 'rejected');
          var accent = isRejected ? '#DC2626' : '#16A34A';
          var bg     = isRejected ? '#FEF2F2' : '#F0FDF4';
          var border = isRejected ? '#FECACA' : '#BBF7D0';
          var icon   = isRejected
            ? '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="8" cy="8" r="7"/><line x1="5" y1="5" x2="11" y2="11"/><line x1="11" y1="5" x2="5" y2="11"/></svg>'
            : '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="8" cy="8" r="7"/><polyline points="5,8 7,10 11,6"/></svg>';

          var subMeta = matchedReq
            ? 'Request type: <strong>' + escHtml(typeLabels[matchedReq.type] || matchedReq.type) + '</strong>' + (matchedReq.taskId ? ' &nbsp;·&nbsp; Task: ' + escHtml(matchedReq.taskId) : '')
            : 'Manager response';

          return '<div style="background:' + bg + ';border:1px solid ' + border + ';border-radius:10px;padding:14px 16px;display:flex;align-items:flex-start;gap:14px;margin-block-end:var(--space-3);">' +
            '<span style="display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:50%;background:' + accent + '22;color:' + accent + ';flex-shrink:0;margin-top:2px;">' + icon + '</span>' +
            '<div style="flex:1;min-width:0;">' +
              '<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-block-end:4px;">' +
                '<span style="font-weight:700;font-size:var(--text-sm);color:' + accent + ';">' + escHtml(notif.title) + '</span>' +
                '<span style="font-size:var(--text-xs);color:var(--color-muted);white-space:nowrap;">' + escHtml(fmtDate(notif.createdAt)) + '</span>' +
              '</div>' +
              '<div style="font-size:var(--text-xs);color:var(--color-muted);margin-block-end:4px;">' + subMeta + '</div>' +
              '<div style="font-size:var(--text-sm);color:#1E293B;background:rgba(0,0,0,0.04);border-radius:6px;padding:8px 10px;margin-block-end:8px;border-left:3px solid ' + accent + ';">' +
                '<strong style="font-size:var(--text-xs);color:var(--color-muted);display:block;margin-block-end:2px;">Manager\'s reply:</strong>' +
                escHtml(notif.message || 'No additional note.') +
              '</div>' +
              '<button type="button" class="btn btn-sm btn-outline dismiss-reply-btn" data-notif-id="' + notif.id + '" style="font-size:var(--text-xs);padding:4px 12px;">Dismiss</button>' +
            '</div>' +
          '</div>';
        }).join('');

        section.querySelectorAll('.dismiss-reply-btn').forEach(function (btn) {
          btn.addEventListener('click', function () {
            var nid = Number(btn.dataset.notifId);
            MaintApi.markNotificationsRead(nid)
              .then(function (data) {
                state.notifications = data.notifications || [];
                renderManagerReplies();
                if (typeof renderNotificationsDropdown === 'function') renderNotificationsDropdown(data);
              })
              .catch(function () {});
          });
        });
      }

      /* ── Change-request modal ── */
      var modal     = document.getElementById('request-modal');
      var reqBtn    = document.getElementById('request-btn');
      var closeBtn  = document.getElementById('modal-close');
      var cancelBtn = document.getElementById('modal-cancel');
      var submitBtn = document.getElementById('modal-submit');
      var msgEl     = document.getElementById('req-message');
      var msgErr    = document.getElementById('req-message-error');
      var reqTaskEl = document.getElementById('req-task');

      function populateTaskSelect() {
        if (!reqTaskEl) return;
        reqTaskEl.innerHTML = '<option value="">— Not task-specific —</option>';
        (state.myTasks || []).forEach(function (t) {
          var opt = document.createElement('option');
          opt.value = t.id;
          opt.textContent = t.id + ' – ' + t.title;
          reqTaskEl.appendChild(opt);
        });
      }

      function openModal()  { populateTaskSelect(); if (modal) { modal.style.display = 'flex'; document.body.style.overflow = 'hidden'; } }
      function closeModal() { if (modal) { modal.style.display = 'none';  document.body.style.overflow = ''; } }

      if (reqBtn)    reqBtn.addEventListener('click', openModal);
      if (closeBtn)  closeBtn.addEventListener('click', closeModal);
      if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
      modal && modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });

      if (submitBtn) {
        submitBtn.addEventListener('click', function () {
          var msg = (msgEl ? msgEl.value : '').trim();
          if (!msg) {
            if (msgErr) { msgErr.textContent = 'Please write a message.'; msgErr.classList.add('is-visible'); }
            return;
          }
          if (msgErr) { msgErr.textContent = ''; msgErr.classList.remove('is-visible'); }

          var type   = document.getElementById('req-type') ? document.getElementById('req-type').value : 'other';
          var taskId = reqTaskEl ? reqTaskEl.value : '';
          submitBtn.disabled = true;
          submitBtn.textContent = 'Sending…';
          RolesApi.createChangeRequest({ type: type, task_id: taskId, message: msg })
            .then(function () {
              closeModal();
              if (msgEl) msgEl.value = '';
              showToast('Request sent to your manager.', 'success');
              return refreshAll();
            })
            .catch(function (err) {
              if (msgErr) { msgErr.textContent = err.message || 'Could not send request.'; msgErr.classList.add('is-visible'); }
            })
            .finally(function () {
              submitBtn.disabled = false;
              submitBtn.textContent = 'Send to Manager';
            });
        });
      }

      function refreshAll() {
        return Promise.all([
          MaintApi.getTasks({ scope: 'mine' }),
          MaintApi.getTasks({ scope: 'unassigned' }),
          RolesApi.getChangeRequests(),
          MaintApi.getNotifications(),
          MaintApi.getStats()
        ]).then(function (res) {
          state.myTasks         = res[0] || [];
          state.unassignedTasks = res[1] || [];
          state.requests        = res[2] || [];
          state.notifications   = (res[3] && res[3].notifications) || [];
          state.stats           = res[4] || {};
          renderStats();
          renderTasks();
          renderManagerReplies();
          if (res[3] && typeof renderNotificationsDropdown === 'function') {
            renderNotificationsDropdown(res[3]);
          }
        }).catch(function (err) {
          showToast(err.message || 'Failed to load staff dashboard.', 'error');
        });
      }

      refreshAll();

    })();
  </script>
<script src="../public/js/back-button.js"></script>
<script src="../public/js/nav-switcher.js"></script>
</body>
</html>
