<?php
require_once __DIR__ . '/../middleware/auth.php';
$currentUser = requireRole(['student']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Report an Issue - CampusOne</title>
  <meta name="description" content="Report a maintenance issue on campus. Describe the problem, choose a building and attach images.">
  <meta name="theme-color" content="#B80008">
  <meta name="robots" content="noindex">
  <link rel="icon" type="image/svg+xml" href="../public/favicon.svg">
  <link rel="icon" type="image/x-icon" href="../public/favicon.ico">
  <link rel="apple-touch-icon" href="../public/apple-touch-icon.png">
  <link rel="stylesheet" href="../public/css/style.css">
  <link rel="stylesheet" href="../public/css/profile.css">
  <link rel="stylesheet" href="../public/css/student.css">
  <link rel="stylesheet" href="../public/css/report.css">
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
        <a href="my-reports.php" class="app-nav__link" id="nav-maintenance">My Reports</a>
        <a href="lost-and-found.php" class="app-nav__link" id="nav-lostfound">Lost &amp; Found</a>
        <a href="report.php"     class="app-nav__link app-nav__report-link" aria-current="page" id="nav-report">Report an Issue</a>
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

      <div class="report-page-header">
        <div class="report-page-header__left">
          <span class="report-page-header__label">Maintenance</span>
          <h1 class="report-page-header__title">Report an issue</h1>
          <p class="report-page-header__sub">Describe the problem and its location. Campus staff will review and assign it.</p>
        </div>
        <a href="my-reports.php" class="report-page-header__link" id="view-reports-link">
          View my reports
          <svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 7h9M7 3l4 4-4 4"/></svg>
        </a>
      </div>

      <div id="report-form-wrapper">
        <div class="report-page-grid">

          <!-- Form card -->
          <div class="card report-form" id="report-form-card">
            <form id="report-form" novalidate aria-label="Report an issue">

              <!-- Section 1: Issue details -->
              <div class="form-section">
                <p class="form-section__label">Issue details</p>

                <div class="form-group">
                  <label class="form-label" for="field-title">
                    Issue title
                    <span class="required-mark" aria-hidden="true">*</span>
                  </label>
                  <input
                    class="form-input"
                    type="text"
                    id="field-title"
                    name="title"
                    autocomplete="off"
                    maxlength="100"
                    placeholder="e.g. Broken projector in lecture hall"
                    aria-required="true"
                    aria-describedby="error-title"
                  >
                  <span id="error-title" class="form-error" aria-live="polite"></span>
                </div>

                <div class="form-group">
                  <label class="form-label" for="field-description">
                    Description
                    <span class="required-mark" aria-hidden="true">*</span>
                  </label>
                  <div class="textarea-wrapper">
                    <textarea
                      class="form-input report-textarea"
                      id="field-description"
                      name="description"
                      rows="5"
                      maxlength="500"
                      placeholder="Describe the problem in detail. Include how long it has been occurring and any other relevant context."
                      aria-required="true"
                      aria-describedby="error-description desc-counter"
                    ></textarea>
                    <span id="desc-counter" class="char-counter" aria-live="polite" aria-atomic="true">0 / 500</span>
                  </div>
                  <span id="error-description" class="form-error" aria-live="polite"></span>
                </div>
              </div>

              <!-- Section 2: Location -->
              <div class="form-section">
                <p class="form-section__label">Location</p>

                <div class="form-row">
                  <div class="form-group">
                    <label class="form-label" for="field-building">
                      Building
                      <span class="required-mark" aria-hidden="true">*</span>
                    </label>
                    <select
                      class="form-select"
                      id="field-building"
                      name="building"
                      aria-required="true"
                      aria-describedby="error-building"
                    >
                      <option value="">Select a building</option>
                      <option value="Building R">Building R</option>
                      <option value="Building N">Building N</option>
                      <option value="MAIN">MAIN</option>
                      <option value="Building P">Building P</option>
                      <option value="Building S">Building S</option>
                    </select>
                    <span id="error-building" class="form-error" aria-live="polite"></span>
                  </div>

                  <div class="form-group">
                    <label class="form-label" for="field-room">
                      Room or area
                      <span class="required-mark" aria-hidden="true">*</span>
                    </label>
                    <input
                      class="form-input"
                      type="text"
                      id="field-room"
                      name="room"
                      autocomplete="off"
                      maxlength="80"
                      placeholder="e.g. Room 204, Main lobby"
                      aria-required="true"
                      aria-describedby="error-room"
                    >
                    <span id="error-room" class="form-error" aria-live="polite"></span>
                  </div>
                </div>
              </div>

              <!-- Section 3: Maintenance Routing -->
              <div class="form-section">
                <p class="form-section__label">Issue Category</p>

                <div class="form-group">
                  <label class="form-label" for="field-category">
                    Category
                  </label>
                  <select class="form-select" id="field-category" name="category">
                    <option value="auto">Auto-detect from issue (Recommended)</option>
                    <option value="General Maint.">General Maintenance</option>
                    <option value="Plumbing">Plumbing (Taps, Pipes, Restrooms, Drains)</option>
                    <option value="Electrical">Electrical (Lighting, Power, Sockets)</option>
                    <option value="HVAC">HVAC &amp; Air Conditioning</option>
                    <option value="Carpentry">Carpentry (Doors, Locks, Furniture)</option>
                    <option value="Elevator">Elevator / Machinery</option>
                    <option value="Painting">Painting &amp; Wall Repairs</option>
                  </select>
                </div>

                <div style="margin-top:14px;padding:12px 16px;background:#EFF6FF;border:1px solid #BFDBFE;border-radius:8px;display:flex;align-items:flex-start;gap:12px;font-size:0.875rem;">
                  <span style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:50%;background:#DBEAFE;color:#1D4ED8;flex-shrink:0;margin-top:1px;">
                    <svg width="15" height="15" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="8" r="7"/><line x1="8" y1="5" x2="8" y2="8"/><circle cx="8" cy="11" r=".5" fill="currentColor" stroke="none"/></svg>
                  </span>
                  <div>
                    <span style="font-weight:600;color:#1E40AF;display:block;margin-bottom:2px;">Reviewed by maintenance staff</span>
                    <span style="color:#3B82F6;">Your report will be visible to all available maintenance staff. A technician will claim and handle it as soon as possible.</span>
                  </div>
                </div>
              </div>

              <!-- Section 3: Images -->
              <div class="form-section">
                <p class="form-section__label">Images (optional)</p>

                <div class="form-group">
                  <p class="form-hint" id="images-hint">Up to 3 files. JPG, PNG or WebP. Max 5 MB each.</p>
                  <div class="image-upload-area" id="image-upload-area" aria-describedby="images-hint">
                    <input
                      type="file"
                      id="field-images"
                      name="images"
                      accept="image/jpeg,image/png,image/webp"
                      multiple
                      class="visually-hidden"
                      aria-label="Choose images"
                      tabindex="-1"
                    >
                    <label for="field-images" class="image-upload-label btn btn-secondary" id="image-upload-btn">
                      <svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                        <rect x="2" y="4" width="14" height="11" rx="1"/>
                        <circle cx="6.5" cy="8.5" r="1.5"/>
                        <path d="M16 15 l-4-4-3 3-2-2-5 5"/>
                      </svg>
                      Choose images
                    </label>
                    <span class="image-upload-note">or drag and drop here</span>
                  </div>
                  <span id="error-images" class="form-error" aria-live="polite"></span>
                  <div id="image-thumbnails" class="image-thumbnails" aria-label="Selected images" role="list"></div>
                </div>
              </div>

              <div id="report-form-alert" class="alert alert-error" role="alert"></div>

              <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-lg" id="submit-report-btn">
                  <svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <path d="M2 9l6 6L16 3"/>
                  </svg>
                  Submit report
                </button>
                <span class="form-actions__note">All fields marked with * are required.</span>
              </div>

            </form>
          </div>

          <!-- Info sidebar -->
          <div class="report-sidebar-stack">
            <div class="report-info-card">
              <div class="report-info-card__header">
                <p class="report-info-card__title">How it works</p>
              </div>
              <div class="report-info-card__body">
                <div class="info-tip">
                  <span class="info-tip__icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                      <path d="M14 3H5a1 1 0 0 0-1 1v9a1 1 0 0 0 1 1h9a1 1 0 0 0 1-1V4a1 1 0 0 0-1-1z"/>
                      <line x1="8" y1="7" x2="11" y2="7"/>
                      <line x1="8" y1="10" x2="11" y2="10"/>
                      <line x1="6" y1="7" x2="6" y2="7"/>
                      <line x1="6" y1="10" x2="6" y2="10"/>
                    </svg>
                  </span>
                  <div class="info-tip__text">
                    <span class="info-tip__label">Submit your report</span>
                    <span class="info-tip__desc">Fill in the details of the problem and where it is located on campus.</span>
                  </div>
                </div>

                <div class="info-tip">
                  <span class="info-tip__icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                      <circle cx="8" cy="6" r="2.5"/>
                      <path d="M3 14c0-2.76 2.24-5 5-5s5 2.24 5 5"/>
                    </svg>
                  </span>
                  <div class="info-tip__text">
                    <span class="info-tip__label">Staff claims your report</span>
                    <span class="info-tip__desc">Your report is visible to all maintenance staff. Any available technician can claim and handle it.</span>
                  </div>
                </div>

                <div class="info-tip">
                  <span class="info-tip__icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                      <circle cx="8" cy="8" r="6"/>
                      <path d="M5 8l2 2 4-4"/>
                    </svg>
                  </span>
                  <div class="info-tip__text">
                    <span class="info-tip__label">Issue is resolved</span>
                    <span class="info-tip__desc">The technician fixes the problem and marks the report as resolved.</span>
                  </div>
                </div>

                <div class="status-track">
                  <p class="status-track__title">Report statuses</p>
                  <div class="status-track-step status-track-step--active">
                    <span class="status-track-step__dot" aria-hidden="true"></span>
                    <span class="status-track-step__label">Submitted</span>
                  </div>
                  <div class="status-track-step">
                    <span class="status-track-step__dot" aria-hidden="true"></span>
                    <span class="status-track-step__label">Assigned</span>
                  </div>
                  <div class="status-track-step">
                    <span class="status-track-step__dot" aria-hidden="true"></span>
                    <span class="status-track-step__label">In progress</span>
                  </div>
                  <div class="status-track-step">
                    <span class="status-track-step__dot" aria-hidden="true"></span>
                    <span class="status-track-step__label">Resolved</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Emergency notice card -->
            <div class="emergency-notice-card">
              <div class="emergency-notice-card__icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M8 1.5L1 14.5h14L8 1.5z"/>
                  <line x1="8" y1="7" x2="8" y2="10"/>
                  <circle cx="8" cy="12" r=".6" fill="currentColor"/>
                </svg>
              </div>
              <div class="emergency-notice-card__content">
                <p class="emergency-notice-card__title">Immediate safety hazard?</p>
                <p class="emergency-notice-card__text">For fire, active water flooding, or electrical hazards, do not wait for maintenance triage. Check campus emergency resources immediately.</p>
                <a href="emergency.php" class="emergency-notice-card__link">Go to Emergency Map &rarr;</a>
              </div>
            </div>
          </div>

        </div>
      </div>

      <!-- Success screen -->
      <div id="report-success" hidden style="display: none;" class="report-success">
        <div class="success-icon" aria-hidden="true">
          <svg width="36" height="36" viewBox="0 0 36 36" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
            <path d="M7 18l7 7 15-14"/>
          </svg>
        </div>
        <h2 class="success-heading">Report Sent to Maintenance Staff</h2>
        <p class="success-body">Your report has been received and routed directly to the campus maintenance staff portal.</p>
        <div class="success-id" style="flex-direction:column;gap:8px;padding:16px 20px;">
          <div style="display:flex;align-items:center;justify-content:space-between;width:100%;gap:12px;">
            <span style="color:var(--color-muted);">Report ID</span>
            <strong id="success-report-id"></strong>
          </div>
          <div style="display:flex;align-items:center;justify-content:space-between;width:100%;gap:12px;border-top:1px dashed rgba(0,0,0,0.1);padding-top:8px;">
            <span style="color:var(--color-muted);">Status</span>
            <strong id="success-staff-assigned" style="color:var(--color-primary);font-size:0.95rem;">Sent to Maintenance Staff</strong>
          </div>
        </div>
        <div class="success-actions">
          <a id="success-view-btn" href="my-reports.php" class="btn btn-primary">View my report</a>
          <button type="button" id="success-another-btn" class="btn btn-secondary">Report another</button>
        </div>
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
  <script src="../public/js/maintenance-data.js"></script>
  <script type="module" src="../public/js/report.js"></script>
  <script>
    /* Compact fallback for file:// protocol */
    window.addEventListener('DOMContentLoaded', function () {
      setTimeout(function () {
        var form = document.getElementById('report-form');
        if (!form || form.dataset.ready) return;
        form.dataset.ready = 'true';

        var $ = function (id) { return document.getElementById(id); };
        var imgs = [], upload = $('image-upload-area'), fi = $('field-images'), thumbs = $('image-thumbnails');
        var desc = $('field-description'), cnt = $('desc-counter'), fw = $('report-form-wrapper'), sc = $('report-success');
        var fTitle = $('field-title'), fBldg = $('field-building'), fRoom = $('field-room'), formAlert = $('report-form-alert');

        if (desc && cnt) desc.addEventListener('input', function () { cnt.textContent = desc.value.length + ' / 500'; });

        function renderThumbs() {
          if (!thumbs) return;
          thumbs.innerHTML = imgs.map(function (src, i) {
            return '<div class="thumb-item"><img src="' + src + '" alt="Selected image ' + (i + 1) + '">' +
              '<button type="button" class="thumb-remove" data-idx="' + i + '" aria-label="Remove image">' +
              '<svg width="12" height="12" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><line x1="2" y1="2" x2="10" y2="10"/><line x1="10" y1="2" x2="2" y2="10"/></svg></button></div>';
          }).join('');
          thumbs.querySelectorAll('.thumb-remove').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
              e.stopPropagation();
              imgs.splice(Number(btn.dataset.idx), 1);
              renderThumbs();
            });
          });
        }

        function handleFiles(files) {
          var rem = 3 - imgs.length;
          Array.from(files).slice(0, rem).forEach(function (f) {
            if (f.size > 5 * 1024 * 1024) return alert('"' + f.name + '" exceeds 5 MB.');
            var r = new FileReader();
            r.onload = function (e) { imgs.push(e.target.result); renderThumbs(); };
            r.readAsDataURL(f);
          });
        }

        if (upload) {
          var tog = function (on, e) { e.preventDefault(); e.stopPropagation(); upload.classList.toggle('is-dragover', on); };
          ['dragenter', 'dragover'].forEach(function (ev) { upload.addEventListener(ev, function (e) { tog(true, e); }); });
          ['dragleave', 'dragend'].forEach(function (ev) { upload.addEventListener(ev, function (e) { if (!upload.contains(e.relatedTarget)) tog(false, e); }); });
          upload.addEventListener('drop', function (e) { tog(false, e); if (e.dataTransfer && e.dataTransfer.files) handleFiles(e.dataTransfer.files); });
        }
        if (fi) fi.addEventListener('change', function () { if (fi.files) handleFiles(fi.files); fi.value = ''; });

        var req = [
          [fTitle, $('error-title'), 'Please enter an issue title.'],
          [desc, $('error-description'), 'Please enter a description of the issue.'],
          [fBldg, $('error-building'), 'Please select a building.'],
          [fRoom, $('error-room'), 'Please enter a room or area.']
        ];

        function setErr(f, err, msg) { if (f) { f.classList.add('is-error'); f.setAttribute('aria-invalid', 'true'); } if (err) { err.textContent = msg; err.classList.add('is-visible'); } }
        function clrErr(f, err) { if (f) { f.classList.remove('is-error'); f.removeAttribute('aria-invalid'); } if (err) { err.textContent = ''; err.classList.remove('is-visible'); } }

        req.forEach(function (item) {
          var f = item[0], err = item[1];
          if (f) f.addEventListener(f === fBldg ? 'change' : 'input', function () { clrErr(f, err); if (formAlert) formAlert.classList.remove('is-visible'); });
        });

        form.addEventListener('submit', function (e) {
          e.preventDefault();
          var hasErr = false, firstErr = null;
          req.forEach(function (item) {
            var f = item[0], err = item[1], msg = item[2];
            if (!f || !f.value.trim()) { setErr(f, err, msg); hasErr = true; if (!firstErr) firstErr = f; }
            else clrErr(f, err);
          });

          if (hasErr) {
            if (formAlert) { formAlert.textContent = 'Please complete all required fields highlighted in red below.'; formAlert.classList.add('is-visible'); }
            if (firstErr) { firstErr.focus(); firstErr.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
            return;
          }
          if (formAlert) { formAlert.textContent = ''; formAlert.classList.remove('is-visible'); }

          var session = window.CURRENT_USER || null;
          var reports = [];   try { reports = JSON.parse(localStorage.getItem('campusone_reports')) || []; } catch (err) {}
          var nextId = 'RPT-' + new Date().getFullYear() + '-' + String(reports.length + 1).padStart(4, '0'), now = new Date().toISOString();
          var catEl = $('field-category'), selectedCat = catEl ? catEl.value : 'auto';

          var dispatchResult = null;
          if (typeof createMaintenanceTaskFromReport === 'function') {
            dispatchResult = createMaintenanceTaskFromReport({
              id: nextId, title: fTitle.value.trim(), description: desc.value.trim(), building: fBldg.value,
              room: fRoom.value.trim(), images: imgs.slice(), studentName: session ? session.name : 'Student',
              category: selectedCat !== 'auto' ? selectedCat : '', priority: 'medium'
            }, '');
          }
          if (dispatchResult && dispatchResult.task) {
            try {
              var tasks = JSON.parse(localStorage.getItem('campusone_maint_tasks')) || [];
              var tIdx = tasks.findIndex(function (t) { return t.id === dispatchResult.task.id; });
              if (tIdx !== -1) { tasks[tIdx].assignedTo = ''; localStorage.setItem('campusone_maint_tasks', JSON.stringify(tasks)); }
            } catch (e2) {}
          }

          reports.unshift({
            id: nextId, taskId: (dispatchResult && dispatchResult.task) ? dispatchResult.task.id : '',
            studentEmail: ((session && session.email) || 'student@miuegypt.edu.eg').toLowerCase(),
            studentName: (session && session.name) || 'Student', title: fTitle.value.trim(), description: desc.value.trim(),
            category: selectedCat, building: fBldg.value, room: fRoom.value.trim(), images: imgs.slice(),
            status: 'submitted', createdAt: now, updatedAt: now, assignedTo: null,
            timeline: [{ status: 'submitted', timestamp: now, note: 'Report submitted. Awaiting maintenance staff to claim this task.' }]
          });
          try { localStorage.setItem('campusone_reports', JSON.stringify(reports)); } catch (err) {}

          var idEl = $('success-report-id'), vb = $('success-view-btn'), sa = $('success-staff-assigned');
          if (idEl) idEl.textContent = nextId;
          if (vb) vb.href = 'my-reports.php?id=' + encodeURIComponent(nextId);
          if (sa) sa.textContent = 'Sent to maintenance staff portal — a technician will claim and handle your report.';
          if (fw) { fw.hidden = true; fw.style.display = 'none'; }
          if (sc) { sc.hidden = false; sc.style.display = 'flex'; }
        });

        var another = $('success-another-btn');
        if (another) another.addEventListener('click', function () {
          form.reset(); imgs = []; renderThumbs();
          req.forEach(function (item) { clrErr(item[0], item[1]); });
          if (formAlert) { formAlert.textContent = ''; formAlert.classList.remove('is-visible'); }
          if (cnt) cnt.textContent = '0 / 500';
          if (sc) { sc.hidden = true; sc.style.display = 'none'; }
          if (fw) { fw.hidden = false; fw.style.display = ''; }
          if (fTitle) fTitle.focus();
        });
      }, 150);
    });
  </script>
<script src="../public/js/back-button.js"></script>
<script src="../public/js/nav-switcher.js"></script>
</body>
</html>
