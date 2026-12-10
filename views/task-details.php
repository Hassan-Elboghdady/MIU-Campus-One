<?php
require_once __DIR__ . '/../middleware/auth.php';
$currentUser = requireRole(['staff', 'technician', 'manager', 'admin']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Task Details – CampusOne Maintenance</title>
  <meta name="description" content="Full details, status controls, and activity log for a maintenance task.">
  <meta name="theme-color" content="#B80008">
  <meta name="robots" content="noindex">
  <link rel="icon" type="image/x-icon" href="../public/favicon.ico">
  <link rel="stylesheet" href="../public/css/style.css">
  <link rel="stylesheet" href="../public/css/profile.css">
  <link rel="stylesheet" href="../public/css/student.css">
  <link rel="stylesheet" href="../public/css/my-reports.css">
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
        <a href="maintenance-team.php"   class="app-nav__link" id="nav-team">Team</a>
        <a href="map.php"                class="app-nav__link" id="nav-map">Campus Map</a>
        <a href="emergency.php"          class="app-nav__link" id="nav-emergency">Emergency Map</a>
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

      <!-- Back link + title block -->
      <div class="page-title-block details-title-block">
        <a href="my-tasks.php" class="back-link" id="back-link">
          <svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4L5 9l6 5"/></svg>
          Back to tasks
        </a>
        <div style="display:flex;align-items:center;gap:var(--space-3);flex-wrap:wrap;">
          <h1 class="page-title" id="task-title">Loading task…</h1>
          <div id="title-chips" style="display:flex;gap:var(--space-2);flex-wrap:wrap;"></div>
        </div>
      </div>

      <!-- Main detail grid -->
      <div class="task-detail-grid" id="task-detail-grid">

        <!-- LEFT: photo + description + info -->
        <div style="display:flex;flex-direction:column;gap:var(--space-5);">

          <!-- Photo / issue mockup -->
          <div class="task-photo-wrap" id="task-photo-wrap">
            <div class="task-photo-placeholder">
              <svg width="56" height="56" viewBox="0 0 56 56" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="48" height="36" rx="4"/><circle cx="18" cy="22" r="5"/><path d="M4 36l12-10 10 8 8-6 18 16"/></svg>
              <p>No photo attached to this report</p>
            </div>
          </div>

          <!-- Description -->
          <div class="task-info-card">
            <div class="task-info-card__header">Description</div>
            <div class="task-info-card__body">
              <p id="task-description" style="font-size:var(--text-md);color:var(--color-ink);line-height:1.7;max-inline-size:none;margin:0;white-space:pre-wrap;"></p>
            </div>
          </div>

          <!-- Details grid -->
          <div class="task-info-card">
            <div class="task-info-card__header">Task Information</div>
            <div class="task-info-card__body" id="task-info-rows">
              <!-- Rows injected by JS -->
            </div>
          </div>

          <!-- Report Comments -->
          <div class="task-info-card" id="task-comments-card">
            <div class="task-info-card__header">Report Comments</div>
            <div class="task-info-card__body">
              <div id="task-comments-list" style="display:flex;flex-direction:column;gap:var(--space-3);margin-block-end:var(--space-4);"></div>
              <form id="task-comment-form">
                <label for="task-comment-input" class="form-label">Reply to Student / Add Comment</label>
                <textarea class="status-note-area" id="task-comment-input" rows="2" maxlength="2000" placeholder="Write a comment visible on this report…"></textarea>
                <button type="submit" class="btn btn-outline btn-sm" id="task-comment-submit" style="margin-block-start:var(--space-2);">Post Comment</button>
              </form>
            </div>
          </div>

        </div>

        <!-- RIGHT sidebar: status panel + assign + activity log -->
        <div style="display:flex;flex-direction:column;gap:var(--space-5);">

          <!-- Status update panel -->
          <div class="status-update-panel">
            <div class="status-update-panel__header">Update Status</div>
            <div class="status-update-panel__body">

              <!-- Progress steps -->
              <div class="status-progress-steps" id="status-steps" role="group" aria-label="Task status steps">
                <!-- Steps injected by JS -->
              </div>

              <!-- Note textarea -->
              <div class="form-group">
                <label for="status-note" class="form-label">Update Note <span style="font-weight:400;color:var(--color-muted)">(optional)</span></label>
                <textarea class="status-note-area" id="status-note" rows="3" placeholder="Add a note about this update…" aria-label="Status update note"></textarea>
              </div>

              <!-- Save button -->
              <button type="button" class="btn btn-primary" id="save-status-btn" style="width:100%;">
                <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3,9 6,12 13,5"/></svg>
                Save Status
              </button>

              <!-- Delete button (only shown when resolved) -->
              <button type="button" id="delete-task-btn" style="display:none;width:100%;margin-top:10px;background:#FEF2F2;color:#DC2626;border:1px solid #FECACA;border-radius:var(--radius);padding:9px 16px;font-size:var(--text-sm);font-weight:600;cursor:pointer;align-items:center;justify-content:center;gap:6px;" aria-label="Delete this task">
                <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3,5 13,5"/><path d="M6 5V3h4v2"/><rect x="3" y="5" width="10" height="9" rx="1"/><line x1="6" y1="8" x2="6" y2="11"/><line x1="10" y1="8" x2="10" y2="11"/></svg>
                Delete Resolved Task
              </button>

            </div>
          </div>

          <!-- Assign technician panel -->
          <div class="task-info-card">
            <div class="task-info-card__header">Assigned Technician</div>
            <div class="task-info-card__body">
              <div id="assign-info" style="margin-block-end:var(--space-3);">
                <!-- Filled by JS -->
              </div>
              <div class="form-group">
                <label for="assign-select" class="form-label">Reassign to</label>
                <select class="form-select" id="assign-select" aria-label="Assign or reassign technician">
                  <option value="">— Unassigned —</option>
                  <!-- Options filled by JS -->
                </select>
              </div>
              <button type="button" class="btn btn-secondary btn-sm" id="save-assign-btn" style="margin-block-start:var(--space-3);">
                Save Assignment
              </button>
            </div>
          </div>

          <!-- Activity log / timeline -->
          <div class="activity-log">
            <div class="activity-log__header">Activity Log</div>
            <div class="activity-log__body">
              <div class="maint-timeline" id="activity-timeline">
                <!-- Items injected by JS -->
              </div>
            </div>
          </div>

        </div>
      </div><!-- /.task-detail-grid -->

    </div><!-- /.container -->
  </main>

  <!-- ===== DELETE CONFIRM MODAL ===== -->
  <div class="modal-overlay" id="td-delete-modal" role="dialog" aria-modal="true" aria-labelledby="td-delete-title" style="display:none">
    <div class="modal-card" style="max-width:440px;">
      <div class="modal-card__header">
        <h2 class="modal-card__title" id="td-delete-title" style="display:flex;align-items:center;gap:8px;">
          <svg width="18" height="18" viewBox="0 0 16 16" fill="none" stroke="#DC2626" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3,5 13,5"/><path d="M6 5V3h4v2"/><rect x="3" y="5" width="10" height="9" rx="1"/><line x1="6" y1="8" x2="6" y2="11"/><line x1="10" y1="8" x2="10" y2="11"/></svg>
          Delete Resolved Task
        </h2>
        <button type="button" class="modal-card__close" id="td-delete-close" aria-label="Close">
          <svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="3" y1="3" x2="15" y2="15"/><line x1="15" y1="3" x2="3" y2="15"/></svg>
        </button>
      </div>
      <div class="modal-card__body">
        <p style="font-size:var(--text-md);color:var(--color-ink);margin:0 0 8px;">Are you sure you want to <strong style="color:#DC2626;">permanently delete</strong> this resolved task?</p>
        <p style="font-size:var(--text-sm);color:var(--color-muted);margin:0;">This action cannot be undone. The task will be removed from the system.</p>
      </div>
      <div class="modal-card__footer">
        <button type="button" class="btn btn-outline" id="td-delete-cancel">Cancel</button>
        <button type="button" class="btn" id="td-delete-ok" style="background:#DC2626;color:#fff;border:none;">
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

      var isManagerOrAdmin = (session.role === 'manager' || session.role === 'supervisor' || session.role === 'admin');
      var backLink = document.getElementById('back-link');
      if (backLink) {
        backLink.href = isManagerOrAdmin ? 'manager-dashboard.php' : 'staff-dashboard.php';
      }

      var taskIdParam = new URLSearchParams(window.location.search).get('id');
      if (!taskIdParam) {
        window.location.replace(isManagerOrAdmin ? 'manager-dashboard.php' : 'my-tasks.php');
        return;
      }

      var task = null;
      var team = [];
      var pendingStatus = 'pending';

      var STATUS_FLOW = [
        { value: 'pending',     label: 'Pending' },
        { value: 'in_progress', label: 'In Progress' },
        { value: 'on_hold',     label: 'On Hold' },
        { value: 'resolved',    label: 'Resolved' }
      ];

      var deleteBtn      = document.getElementById('delete-task-btn');
      var tdDeleteModal  = document.getElementById('td-delete-modal');
      var tdDeleteClose  = document.getElementById('td-delete-close');
      var tdDeleteCancel = document.getElementById('td-delete-cancel');
      var tdDeleteOk     = document.getElementById('td-delete-ok');

      function openTdDeleteModal()  { if (tdDeleteModal) { tdDeleteModal.style.display = 'flex'; document.body.style.overflow = 'hidden'; } }
      function closeTdDeleteModal() { if (tdDeleteModal) { tdDeleteModal.style.display = 'none'; document.body.style.overflow = ''; } }
      if (tdDeleteClose)  tdDeleteClose.addEventListener('click', closeTdDeleteModal);
      if (tdDeleteCancel) tdDeleteCancel.addEventListener('click', closeTdDeleteModal);
      tdDeleteModal && tdDeleteModal.addEventListener('click', function (e) { if (e.target === tdDeleteModal) closeTdDeleteModal(); });

      if (deleteBtn) {
        deleteBtn.addEventListener('click', openTdDeleteModal);
      }
      if (tdDeleteOk) {
        tdDeleteOk.addEventListener('click', function () {
          closeTdDeleteModal();
          if (!task) return;
          MaintApi.deleteTask(task.id)
            .then(function () {
              showToast('Task removed from dashboard.', 'success');
              setTimeout(function () {
                window.location.replace(isManagerOrAdmin ? 'manager-dashboard.php' : 'staff-dashboard.php');
              }, 700);
            })
            .catch(function (err) {
              showToast(err.message || 'Could not remove task.', 'error');
            });
        });
      }

      function updateDeleteBtnVisibility() {
        if (!deleteBtn || !task) return;
        var canDelete = task.status === 'resolved' && (isManagerOrAdmin || Number(task.assignedTo) === Number(session.id));
        deleteBtn.style.display = canDelete ? 'flex' : 'none';
      }

      function renderStatusSteps(activeStatus) {
        var currentIdx = STATUS_FLOW.findIndex(function (s) { return s.value === activeStatus; });
        var stepsEl    = document.getElementById('status-steps');
        var canEdit    = isManagerOrAdmin || (task && Number(task.assignedTo) === Number(session.id));

        stepsEl.innerHTML = STATUS_FLOW.map(function (step, idx) {
          var isCompleted = idx < currentIdx;
          var isActive    = idx === currentIdx;
          var cls         = 'status-step' + (isCompleted ? ' is-completed' : '') + (isActive ? ' is-active' : '');
          var dotContent  = isCompleted
            ? '<svg width="12" height="12" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="2,6 5,9 10,3"/></svg>'
            : (isActive ? '<svg width="8" height="8" viewBox="0 0 8 8" fill="currentColor" aria-hidden="true"><circle cx="4" cy="4" r="4"/></svg>' : '');
          return '<div class="' + cls + '" data-status="' + step.value + '" role="button" tabindex="0" aria-label="Set status to ' + step.label + '" aria-pressed="' + String(isActive) + '">' +
            '<div class="status-step__dot">' + dotContent + '</div>' +
            '<span class="status-step__label">' + step.label + '</span>' +
          '</div>';
        }).join('');

        var saveBtn = document.getElementById('save-status-btn');
        var noteEl  = document.getElementById('status-note');
        if (saveBtn) saveBtn.disabled = !canEdit;
        if (noteEl)  noteEl.disabled  = !canEdit;

        if (!canEdit) return;
        stepsEl.querySelectorAll('.status-step').forEach(function (stepEl) {
          function activate() {
            pendingStatus = stepEl.dataset.status;
            renderStatusSteps(pendingStatus);
          }
          stepEl.addEventListener('click', activate);
          stepEl.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); activate(); } });
        });
      }

      function renderAssignPanel() {
        var select = document.getElementById('assign-select');
        var info   = document.getElementById('assign-info');
        var saveBtn= document.getElementById('save-assign-btn');
        if (!select || !info || !task) return;

        var assignGroup = select.closest('.form-group');

        if (task.assignedTech) {
          var tech = task.assignedTech;
          var ini  = (tech.name || '?').trim().split(/\s+/).map(function (w) { return w[0]; }).slice(0, 2).join('').toUpperCase();
          info.innerHTML = '<div class="assigned-block">' +
            '<div class="assigned-block__avatar">' + escHtml(ini) + '</div>' +
            '<div class="assigned-block__info">' +
              '<div class="assigned-block__name">' + escHtml(tech.name) + '</div>' +
              '<div class="assigned-block__role">' + escHtml(tech.role) + ' · ' + availChip(tech.availability) + '</div>' +
            '</div>' +
          '</div>';
        } else {
          info.innerHTML = '<p class="not-assigned">No technician assigned yet.</p>';
        }

        if (isManagerOrAdmin) {
          if (assignGroup) assignGroup.style.display = '';
          if (saveBtn) {
            saveBtn.style.display = '';
            saveBtn.textContent   = 'Save Assignment';
          }
          select.innerHTML = '<option value="">— Unassigned —</option>' +
            team.map(function (t) {
              var sel = Number(t.id) === Number(task.assignedTo) ? ' selected' : '';
              return '<option value="' + t.id + '"' + sel + '>' + escHtml(t.name) + ' (' + escHtml(t.role) + ')</option>';
            }).join('');
        } else {
          if (assignGroup) assignGroup.style.display = 'none';
          if (saveBtn) {
            if (!task.assignedTo) {
              saveBtn.style.display = '';
              saveBtn.textContent   = 'Claim Task';
            } else {
              saveBtn.style.display = 'none';
            }
          }
        }
      }

      function renderTimeline() {
        var timeline = document.getElementById('activity-timeline');
        if (!timeline || !task) return;
        var log = (task.log || []).slice().reverse();

        if (!log.length) {
          timeline.innerHTML = '<p style="font-size:var(--text-sm);color:var(--color-muted);">No activity yet.</p>';
          return;
        }

        var DOT_SVG   = '<svg width="12" height="12" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="6" cy="6" r="4"/></svg>';
        var CHECK_SVG = '<svg width="12" height="12" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="2,6 5,9 10,3"/></svg>';

        timeline.innerHTML = log.map(function (entry, idx) {
          var isLatest = idx === 0;
          return '<div class="maint-timeline-item">' +
            '<div class="maint-timeline-dot">' + (isLatest ? CHECK_SVG : DOT_SVG) + '</div>' +
            '<div class="maint-timeline-content">' +
              '<div class="maint-timeline-action">' + escHtml(entry.action) + '</div>' +
              (entry.note ? '<div class="maint-timeline-note">' + escHtml(entry.note) + '</div>' : '') +
              '<div class="maint-timeline-meta">' +
                '<span>' + escHtml(entry.actor) + '</span>' +
                '<span>·</span>' +
                '<span>' + escHtml(fmtDateTime(entry.ts)) + '</span>' +
              '</div>' +
            '</div>' +
          '</div>';
        }).join('');
      }

      function renderComments() {
        var list = document.getElementById('task-comments-list');
        if (!list || !task) return;
        var comments = task.comments || [];
        if (!comments.length) {
          list.innerHTML = '<p style="font-size:var(--text-sm);color:var(--color-muted);margin:0;">No comments yet.</p>';
          return;
        }
        list.innerHTML = comments.map(function (c) {
          return '<div style="padding:10px 12px;border:1px solid var(--color-border);border-radius:var(--radius-sm);background:var(--color-bg);">' +
            '<div style="display:flex;align-items:center;gap:8px;font-size:var(--text-xs);margin-block-end:4px;">' +
              '<strong style="color:var(--color-ink);">' + escHtml(c.authorName) + '</strong>' +
              '<span style="color:var(--color-muted);text-transform:capitalize;">' + escHtml((c.authorRole || '').replace(/-/g, ' ')) + '</span>' +
              '<span style="margin-inline-start:auto;color:var(--color-muted);">' + escHtml(fmtDateTime(c.createdAt)) + '</span>' +
            '</div>' +
            '<p style="margin:0;font-size:var(--text-sm);color:var(--color-ink);white-space:pre-wrap;">' + escHtml(c.message) + '</p>' +
          '</div>';
        }).join('');
      }

      function renderAll() {
        if (!task) return;
        document.title = task.title + ' – CampusOne Maintenance';
        document.getElementById('task-title').textContent = task.title;
        document.getElementById('title-chips').innerHTML  = priorityChip(task.priority) + ' ' + statusChip(task.status);
        document.getElementById('task-description').textContent = task.description;

        var wrap = document.getElementById('task-photo-wrap');
        if (wrap && task.images && task.images.length) {
          if (task.images.length === 1) {
            wrap.innerHTML = '<img src="' + escHtml(task.images[0]) + '" alt="Photo of issue">';
          } else {
            wrap.innerHTML = '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:8px;padding:8px;">' +
              task.images.map(function (src, i) {
                return '<img src="' + escHtml(src) + '" alt="Report photo ' + (i + 1) + '" style="width:100%;height:180px;object-fit:cover;border-radius:var(--radius-sm);">';
              }).join('') +
            '</div>';
          }
        }

        var infoRows = [
          { label: 'Task ID',     value: escHtml(task.id) },
          { label: 'Report ID',   value: escHtml(task.reportId || '—') },
          { label: 'Category',    value: escHtml(task.category) },
          { label: 'Building',    value: escHtml(task.building) + (task.floor ? ' (Floor ' + escHtml(task.floor) + ')' : '') },
          { label: 'Room / Area', value: escHtml(task.room) },
          { label: 'Reported by', value: escHtml(task.reportedBy) },
          { label: 'Reported on', value: escHtml(fmtDateTime(task.reportedAt)) },
          { label: 'Priority',    value: priorityChip(task.priority) },
          { label: 'Status',      value: statusChip(task.status), id: 'info-status-value' }
        ];
        document.getElementById('task-info-rows').innerHTML = infoRows.map(function (row) {
          return '<div class="task-info-row"' + (row.id ? ' id="' + row.id + '"' : '') + '>' +
            '<span class="task-info-row__label">' + row.label + '</span>' +
            '<span class="task-info-row__value">' + row.value + '</span>' +
          '</div>';
        }).join('');

        pendingStatus = task.status;
        renderStatusSteps(task.status);
        updateDeleteBtnVisibility();
        renderAssignPanel();
        renderTimeline();
        renderComments();
      }

      document.getElementById('save-status-btn').addEventListener('click', function () {
        if (!task) return;
        var btn  = this;
        var note = (document.getElementById('status-note').value || '').trim();
        btn.disabled = true;
        btn.textContent = 'Saving…';
        MaintApi.updateTaskStatus(task.id, pendingStatus, note)
          .then(function (updated) {
            task = updated;
            document.getElementById('status-note').value = '';
            renderAll();
            var lbl = (STATUS_FLOW.find(function (s) { return s.value === task.status; }) || { label: task.status }).label;
            showToast('Status updated to ' + lbl + '.', 'success');
          })
          .catch(function (err) {
            showToast(err.message || 'Failed to save status.', 'error');
          })
          .finally(function () {
            btn.disabled = false;
            btn.textContent = 'Save Status';
          });
      });

      document.getElementById('save-assign-btn').addEventListener('click', function () {
        if (!task) return;
        var btn = this;
        btn.disabled = true;

        var op = isManagerOrAdmin
          ? MaintApi.assignTask(task.id, document.getElementById('assign-select').value ? Number(document.getElementById('assign-select').value) : null)
          : MaintApi.claimTask(task.id);

        op.then(function (updated) {
            task = updated;
            renderAll();
            showToast(task.assignedTech ? 'Assigned to ' + task.assignedTech.name + '.' : 'Technician unassigned.', 'success');
          })
          .catch(function (err) {
            showToast(err.message || 'Failed to update assignment.', 'error');
          })
          .finally(function () {
            btn.disabled = false;
          });
      });

      var commentForm = document.getElementById('task-comment-form');
      if (commentForm) {
        commentForm.addEventListener('submit', function (e) {
          e.preventDefault();
          if (!task || !task.reportId) return;
          var input = document.getElementById('task-comment-input');
          var btn   = document.getElementById('task-comment-submit');
          var msg   = (input.value || '').trim();
          if (!msg) { showToast('Please write a comment.', 'error'); return; }
          btn.disabled = true;
          btn.textContent = 'Posting…';
          apiFetchJson('/includes/report-comments-handler.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ report_id: task.reportId, message: msg })
          }).then(function (data) {
            task.comments = (task.comments || []).concat([data.comment]);
            input.value = '';
            renderComments();
            showToast('Comment posted.', 'success');
          }).catch(function (err) {
            showToast(err.message || 'Could not post comment.', 'error');
          }).finally(function () {
            btn.disabled = false;
            btn.textContent = 'Post Comment';
          });
        });
      }

      Promise.all([
        MaintApi.getTask(taskIdParam),
        MaintApi.getTeam()
      ]).then(function (res) {
        task = res[0];
        team = res[1] || [];
        if (!task) {
          document.getElementById('task-title').textContent = 'Task not found';
          document.getElementById('task-description').textContent = 'The task you are looking for does not exist or has been removed.';
          return;
        }
        renderAll();
      }).catch(function (err) {
        document.getElementById('task-title').textContent = 'Error loading task';
        document.getElementById('task-description').textContent = err.message || 'Please try again.';
      });

    })();
  </script>
<script src="../public/js/back-button.js"></script>
<script src="../public/js/nav-switcher.js"></script>
</body>
</html>
