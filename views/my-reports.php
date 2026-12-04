<?php
require_once __DIR__ . '/../middleware/auth.php';
$currentUser = requireRole(['student']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Reports - CampusOne</title>
  <meta name="description" content="View and track all of your campus maintenance reports submitted through CampusOne.">
  <meta name="theme-color" content="#B80008">
  <meta name="robots" content="noindex">
  <link rel="icon" type="image/svg+xml" href="../public/favicon.svg">
  <link rel="icon" type="image/x-icon" href="../public/favicon.ico">
  <link rel="apple-touch-icon" href="../public/apple-touch-icon.png">
  <link rel="stylesheet" href="../public/css/style.css">
  <link rel="stylesheet" href="../public/css/profile.css">
  <link rel="stylesheet" href="../public/css/student.css">
  <link rel="stylesheet" href="../public/css/my-reports.css">
  <script src="../public/js/avatar.js" defer></script>

<script>var CURRENT_USER = <?php echo json_encode($currentUser); ?>;</script>
</head>
<body>
  <a class="skip-link" href="#main">Skip to content</a>
  <header class="app-header" id="app-header">
    <div class="container">
      <a href="home.php" class="app-header__logo" aria-label="Go to CampusOne home">
        <img src="../public/images/logo.png" alt="MIU logo" width="36" height="36">
        <div class="app-header__logo-text">
          <span class="app-header__logo-abbr">MIU</span>
          <span class="app-header__logo-sub">Misr International University</span>
        </div>
        <span class="app-header__logo-divider" aria-hidden="true"></span>
        <span class="app-header__logo-brand">CampusOne</span>
      </a>
      <nav class="app-nav" id="app-nav" aria-label="Main navigation">
        <a href="map.php"        class="app-nav__link" id="nav-map">Campus Map</a>
        <a href="emergency.php"  class="app-nav__link" id="nav-emergency">Emergency Map</a>
        <a href="my-reports.php" class="app-nav__link" id="nav-maintenance" aria-current="page">My Reports</a>
        <a href="lost-and-found.php" class="app-nav__link" id="nav-lostfound">Lost &amp; Found</a>
        <a href="report.php"     class="app-nav__link" id="nav-report">Report an Issue</a>
      </nav>
      <div class="app-header__actions">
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
            <div class="dropdown__header" id="nav-user-email"></div>
            <a href="profile.php" class="dropdown__item" role="menuitem"><svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="6" r="3"/><path d="M2 14c0-3.3 2.7-6 6-6s6 2.7 6 6"/></svg> Profile</a>
            <a href="my-reports.php" class="dropdown__item" role="menuitem"><svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="2" width="10" height="12" rx="1"/><line x1="6" y1="5" x2="10" y2="5"/><line x1="6" y1="8" x2="10" y2="8"/><line x1="6" y1="11" x2="8" y2="11"/></svg> My Reports</a>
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
  <main id="main">
    <div class="container page-container">

      <!-- List view -->
      <div id="list-view">
        <div class="page-header-row">
          <div class="page-title-block">
            <h1 class="page-title">My reports</h1>
            <p class="page-subtitle">Track and view the progress of maintenance problems you have reported across campus.</p>
          </div>
          <a href="report.php" class="btn btn-primary" id="list-report-btn">
            <svg width="15" height="15" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
              <line x1="8" y1="3" x2="8" y2="13"/>
              <line x1="3" y1="8" x2="13" y2="8"/>
            </svg>
            Report an issue
          </a>
        </div>
        <div class="list-controls" role="group" aria-label="Filter reports by status">
          <button type="button" class="filter-btn is-active" data-filter="all" id="filter-all">All</button>
          <button type="button" class="filter-btn" data-filter="submitted" id="filter-submitted">Submitted</button>
          <button type="button" class="filter-btn" data-filter="assigned" id="filter-assigned">Assigned</button>
          <button type="button" class="filter-btn" data-filter="in_progress" id="filter-in-progress">In progress</button>
          <button type="button" class="filter-btn" data-filter="resolved" id="filter-resolved">Resolved</button>
        </div>
        <div id="reports-list-container" aria-live="polite" aria-atomic="true"></div>
      </div>

      <!-- Details view -->
      <div id="details-view" hidden>
        <div class="page-title-block details-title-block">
          <a href="my-reports.php" class="back-link" id="back-to-list-link">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
              <path d="M11 4L5 9l6 5"/>
            </svg>
            Back to my reports
          </a>
          <h1 class="page-title" id="details-title">Report details</h1>
        </div>
        <div id="details-container" aria-live="polite" aria-atomic="true"></div>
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
        <a href="home.php">Home</a>
        <a href="map.php">Campus Map</a>
        <a href="report.php">Report Issue</a>
        <a href="lost-and-found.php">Lost &amp; Found</a>
        <a href="profile.php">Profile</a>
      </nav>
      <span class="app-footer__copy">© 2026 Misr International University</span>
    </div>
  </footer>

  <!-- Image viewer dialog -->
  <dialog id="image-viewer-dialog" class="image-viewer-dialog" aria-label="Image viewer" aria-modal="true">
    <div class="image-viewer-inner">
      <button type="button" class="image-viewer-close" id="image-viewer-close" aria-label="Close image viewer">
        <svg width="22" height="22" viewBox="0 0 22 22" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true" focusable="false">
          <line x1="4" y1="4" x2="18" y2="18"/>
          <line x1="18" y1="4" x2="4" y2="18"/>
        </svg>
      </button>
      <img id="image-viewer-img" src="" alt="" class="image-viewer-img">
    </div>
  </dialog>

  <!-- ===== STUDENT DELETE CONFIRM MODAL ===== -->
  <div class="modal-overlay" id="student-delete-modal" role="dialog" aria-modal="true" aria-labelledby="student-delete-title" style="display:none">
    <div class="modal-card" style="max-width:440px;">
      <div class="modal-card__header">
        <h2 class="modal-card__title" id="student-delete-title" style="display:flex;align-items:center;gap:8px;">
          <svg width="18" height="18" viewBox="0 0 16 16" fill="none" stroke="#DC2626" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3,5 13,5"/><path d="M6 5V3h4v2"/><rect x="3" y="5" width="10" height="9" rx="1"/><line x1="6" y1="8" x2="6" y2="11"/><line x1="10" y1="8" x2="10" y2="11"/></svg>
          Delete Report
        </h2>
        <button type="button" class="modal-card__close" id="student-delete-close" aria-label="Close">
          <svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="3" y1="3" x2="15" y2="15"/><line x1="15" y1="3" x2="3" y2="15"/></svg>
        </button>
      </div>
      <div class="modal-card__body">
        <p style="font-size:var(--text-md);color:var(--color-ink);margin:0 0 8px;">
          Are you sure you want to delete this finished report?
        </p>
        <p style="font-size:var(--text-sm);color:var(--color-muted);margin:0;" id="student-delete-report-id">
          This report will be permanently removed from your history.
        </p>
      </div>
      <div class="modal-card__footer">
        <button type="button" class="btn btn-outline" id="student-delete-cancel">Cancel</button>
        <button type="button" class="btn" id="student-delete-ok" style="background:#DC2626;color:#fff;border:none;font-weight:600;">
          <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3,5 13,5"/><path d="M6 5V3h4v2"/><rect x="3" y="5" width="10" height="9" rx="1"/><line x1="6" y1="8" x2="6" y2="11"/><line x1="10" y1="8" x2="10" y2="11"/></svg>
          Yes, Delete
        </button>
      </div>
    </div>
  </div>

  <script>
    (function () {
      var s = window.CURRENT_USER || null;
      if (!s) { window.location.replace('login.php'); return; }
      var _RHM = { supervisor:'manager-dashboard.php', manager:'manager-dashboard.php', technician:'staff-dashboard.php', staff:'staff-dashboard.php', 'lost-found-staff':'staff-lost-found.php', 'lost-found-manager':'maneger-lost-found.php' };
      if (s.role && _RHM[s.role]) { window.location.replace(_RHM[s.role]); return; }

      var el = function (id) { return document.getElementById(id); };
      var ini = (s.name || '?').trim().split(/\s+/).map(function (w) { return w[0]; }).slice(0, 2).join('').toUpperCase();
      if (el('nav-initials'))   el('nav-initials').textContent = ini;
      if (el('nav-user-name'))  el('nav-user-name').textContent = s.name || '';
      if (el('nav-user-email')) el('nav-user-email').textContent = s.email || '';

      function initDrop(tid, pid) {
        var t = el(tid), p = el(pid);
        if (!t || !p) return;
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
      if (lb) lb.addEventListener('click', function () { fetch('/includes/logout-handler.php', { method: 'POST' }).then(function() { window.location.replace('/views/login.php'); }).catch(function() { window.location.replace('/views/login.php'); }); });

      var tog = el('app-menu-toggle'), nav = el('app-nav');
      if (tog && nav) tog.addEventListener('click', function () { tog.setAttribute('aria-expanded', String(nav.classList.toggle('is-open'))); });
    })();
  </script>
  <script type="module" src="../public/js/my-reports.js"></script>
<script src="../public/js/back-button.js"></script>
<script src="../public/js/nav-switcher.js"></script>
</body>
</html>
