<?php
require_once __DIR__ . '/../middleware/auth.php';
$currentUser = requireRole(['admin']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Panel – CampusOne</title>
  <meta name="description" content="Admin panel: full system oversight, user management, and map editing.">
  <meta name="theme-color" content="#B80008">
  <meta name="robots" content="noindex">
  <link rel="icon" type="image/x-icon" href="../public/favicon.ico">
  <link rel="stylesheet" href="../public/css/style.css">
  <link rel="stylesheet" href="../public/css/profile.css">
  <link rel="stylesheet" href="../public/css/maintenance.css">
  <link rel="stylesheet" href="../public/css/roles.css">
  <style>
    /* ── Admin-specific overrides ── */
    .admin-stats-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(160px,1fr)); gap:var(--space-4); margin-block-end:var(--space-6); }
    .tab-panel { animation: fadeIn .18s ease; }
    @keyframes fadeIn { from{opacity:0;transform:translateY(4px)} to{opacity:1;transform:none} }

    /* User management */
    .user-table-wrap { overflow-x:auto; }
    .user-table { width:100%; border-collapse:collapse; font-size:var(--text-sm); }
    .user-table th { text-align:left; padding:10px 12px; font-size:var(--text-xs); font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--color-muted); border-bottom:2px solid var(--color-border); white-space:nowrap; }
    .user-table td { padding:11px 12px; border-bottom:1px solid var(--color-border); vertical-align:middle; }
    .user-table tr:last-child td { border-bottom:none; }
    .user-table tr:hover td { background:var(--color-bg); }
    .role-chip { display:inline-block; font-size:11px; font-weight:700; padding:2px 8px; border-radius:4px; text-transform:uppercase; letter-spacing:.05em; }
    .role-chip--student       { background:#EFF6FF; color:#1D4ED8; }
    .role-chip--staff         { background:#FEF9C3; color:#A16207; }
    .role-chip--technician    { background:#FEF9C3; color:#A16207; }
    .role-chip--supervisor    { background:#DCFCE7; color:#15803D; }
    .role-chip--manager       { background:#DCFCE7; color:#15803D; }
    .role-chip--lost-found-staff { background:#F3E8FF; color:#7E22CE; }
    .role-chip--admin         { background:#FEE2E2; color:#B91C1C; }
    .user-action-row { display:flex; gap:6px; }
    .btn-xs { font-size:12px; padding:4px 10px; }

    /* Create user form */
    .create-user-form { background:var(--color-bg); border:1px solid var(--color-border); border-radius:var(--radius-card); padding:var(--space-5); margin-block-end:var(--space-5); }
    .create-user-form .form-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(200px,1fr)); gap:var(--space-4); }
    .create-user-form .form-group { display:flex; flex-direction:column; gap:4px; }
    .create-user-form label { font-size:var(--text-xs); font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--color-muted); }
    .create-user-form input, .create-user-form select { font-size:var(--text-sm); padding:8px 10px; border:1px solid var(--color-border); border-radius:var(--radius-sm); background:#fff; color:var(--color-ink); outline:none; }
    .create-user-form input:focus, .create-user-form select:focus { border-color:var(--color-primary); box-shadow:0 0 0 3px rgba(184,0,8,.1); }

    /* Map editor */
    .map-editor-tabs { display:flex; gap:4px; margin-block-end:var(--space-4); border-bottom:2px solid var(--color-border); padding-block-end:0; }
    .map-editor-tab { padding:8px 16px; font-size:var(--text-sm); font-weight:600; border:none; background:none; cursor:pointer; color:var(--color-muted); border-bottom:2px solid transparent; margin-bottom:-2px; transition:color .15s, border-color .15s; }
    .map-editor-tab.is-active { color:var(--color-primary); border-bottom-color:var(--color-primary); }
    .map-canvas { width:100%; height:560px; border:1px solid var(--color-border); border-radius:var(--radius-card); background:#f0f4f8; position:relative; overflow:hidden; cursor:crosshair; }
    .map-canvas iframe { position:absolute; inset:0; width:100%; height:100%; border:none; pointer-events:none; }
    .map-pin { position:absolute; transform:translate(-50%,-100%); cursor:pointer; transition:transform .15s; }
    .map-pin:hover { transform:translate(-50%,-100%) scale(1.15); }
    .map-pin svg { filter:drop-shadow(0 2px 4px rgba(0,0,0,.4)); }
    .pin-list { margin-block-start:var(--space-4); display:flex; flex-direction:column; gap:8px; max-height:260px; overflow-y:auto; }
    .pin-item { display:flex; align-items:center; gap:10px; padding:10px 12px; background:var(--color-bg); border:1px solid var(--color-border); border-radius:var(--radius-sm); font-size:var(--text-sm); }
    .pin-item__dot { width:12px; height:12px; border-radius:50%; flex-shrink:0; }
    .pin-item__label { flex:1; font-weight:600; }
    .pin-item__coords { font-size:11px; color:var(--color-muted); font-family:monospace; }
    .map-editor-help { font-size:var(--text-xs); color:var(--color-muted); margin-block-end:var(--space-3); }

    /* Inline edit modal */
    .admin-modal { position:fixed; inset:0; background:rgba(0,0,0,.45); display:flex; align-items:center; justify-content:center; z-index:900; }
    .admin-modal__card { background:#fff; border-radius:var(--radius-card); padding:var(--space-6); width:min(440px,95vw); max-height:90vh; overflow-y:auto; box-shadow:var(--shadow-lg); }
    .admin-modal__title { font-size:var(--text-lg); font-weight:700; margin-block-end:var(--space-4); }
    .admin-modal__grid { display:grid; gap:var(--space-4); }
    .admin-modal .form-group { display:flex; flex-direction:column; gap:4px; }
    .admin-modal label { font-size:var(--text-xs); font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--color-muted); }
    .admin-modal input, .admin-modal select { font-size:var(--text-sm); padding:9px 12px; border:1px solid var(--color-border); border-radius:var(--radius-sm); background:#fff; color:var(--color-ink); outline:none; width:100%; }
    .admin-modal input:focus, .admin-modal select:focus { border-color:var(--color-primary); box-shadow:0 0 0 3px rgba(184,0,8,.1); }
    .admin-modal__footer { display:flex; justify-content:flex-end; gap:8px; margin-block-start:var(--space-5); }
  </style>

<script>var CURRENT_USER = <?php echo json_encode($currentUser); ?>;</script>
</head>
<body>
  <a class="skip-link" href="#main">Skip to content</a>

  <!-- ===== APP HEADER ===== -->
  <header class="app-header" id="app-header">
    <div class="container">
      <a href="admin-panel.php" class="app-header__logo" aria-label="Admin Panel">
        <img src="../public/images/logo.png" alt="MIU logo" width="36" height="36">
        <div class="app-header__logo-text">
          <span class="app-header__logo-abbr">MIU</span>
          <span class="app-header__logo-sub">Misr International University</span>
        </div>
        <span class="app-header__logo-divider" aria-hidden="true"></span>
        <span class="app-header__logo-brand">CampusOne</span>
      </a>
      <nav class="app-nav" id="app-nav" aria-label="Main navigation">
        <a href="admin-panel.php"          class="app-nav__link" aria-current="page" id="nav-admin">Admin Panel</a>
        <a href="manager-dashboard.php"    class="app-nav__link" id="nav-manager">Manager View</a>
        <a href="maneger-lost-found.php"   class="app-nav__link" id="nav-lost-found">Lost &amp; Found</a>
        <a href="manager-dashboard.php" class="app-nav__link" id="nav-tasks">All Tasks</a>
        <a href="map.php"                  class="app-nav__link" id="nav-map">Campus Map</a>
        <a href="emergency.php"            class="app-nav__link" id="nav-emergency">Emergency Map</a>
      </nav>
      <div class="app-header__actions">
        <span class="role-badge role-badge--admin" id="nav-role-badge">Admin</span>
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
  </header>

  <!-- ===== MAIN ===== -->
  <main id="main">
    <div class="container maint-page">

      <!-- Page header -->
      <div class="page-header-row">
        <div class="page-title-block">
          <div class="role-page-label role-page-label--admin">
            <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 1l1.9 3.8 4.1.6-3 2.9.7 4.2L8 10.4l-3.7 2 .7-4.2L2 5.4l4.1-.6z"/></svg>
            System Administration
          </div>
          <h1 class="page-title">Admin Control Panel</h1>
          <p class="page-subtitle">Full system control: manage users, monitor tasks, edit maps and review all activity.</p>
        </div>
        <div style="display:flex;align-items:center;gap:var(--space-2);flex-wrap:wrap;">
          <a href="home.php" class="btn btn-primary" style="display:inline-flex;align-items:center;gap:6px;text-decoration:none;">
            <svg width="15" height="15" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 7.5L8 2l6 5.5"/><path d="M3.5 6.5V14h9V6.5"/><path d="M6.5 14V9h3v5"/></svg>
            Home
          </a>
          <button type="button" class="btn btn-outline" id="reset-data-btn" style="display:inline-flex;align-items:center;gap:6px;color:var(--color-priority-high);border-color:var(--color-priority-high-border);">
            <svg width="15" height="15" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 4v6h6"/><path d="M15 12V6H9"/><path d="M1.5 9A6.5 6.5 0 0 1 8 2a6.5 6.5 0 0 1 5.5 3"/><path d="M14.5 7A6.5 6.5 0 0 1 8 14a6.5 6.5 0 0 1-5.5-3"/></svg>
            Reset All Data
          </button>
        </div>
        <section class="data-table-wrap" style="margin-block-start:var(--space-5);padding:var(--space-5)" aria-labelledby="admin-emergency-contacts-title">
          <h2 id="admin-emergency-contacts-title">Emergency Contacts</h2>
          <form id="admin-emergency-contact-form" style="display:flex;gap:8px;flex-wrap:wrap;margin-block:12px">
            <input name="name" required maxlength="100" placeholder="Contact name">
            <input name="role" required maxlength="100" placeholder="Service / role">
            <input name="phone" required maxlength="30" placeholder="Phone">
            <button class="btn btn-primary" type="submit">Add contact</button>
            <span id="admin-emergency-contact-status" role="status"></span>
          </form>
          <div id="admin-emergency-contacts-list" aria-live="polite">Loading contacts…</div>
        </section>
      </div>

      <!-- System-wide stats -->
      <section aria-labelledby="admin-stats-heading">
        <h2 class="visually-hidden" id="admin-stats-heading">System-wide statistics</h2>
        <div class="admin-stats-grid" id="admin-stats-grid"><!-- JS --></div>
      </section>

      <!-- Admin Tabs -->
      <nav class="maint-nav-tabs" aria-label="Admin sections">
        <button type="button" class="maint-nav-tab is-active" data-tab="tasks" id="tab-tasks">
          <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="2" width="10" height="12" rx="1"/><line x1="6" y1="5" x2="10" y2="5"/><line x1="6" y1="8" x2="10" y2="8"/></svg>
          All Tasks
        </button>
        <button type="button" class="maint-nav-tab" data-tab="users" id="tab-users">
          <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="6" cy="5" r="3"/><path d="M1 14c0-3.3 2.7-5 5-5"/><circle cx="13" cy="5" r="2"/><path d="M11 14c0-2.2 1-4 2-4"/></svg>
          User Accounts
        </button>
        <button type="button" class="maint-nav-tab" data-tab="maps" id="tab-maps">
          <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="1,3 6,1 10,3 15,1 15,13 10,15 6,13 1,15"/><line x1="6" y1="1" x2="6" y2="13"/><line x1="10" y1="3" x2="10" y2="15"/></svg>
          Map Editor
        </button>
        <button type="button" class="maint-nav-tab" data-tab="team" id="tab-team">
          <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="6" cy="5" r="3"/><path d="M1 14c0-3.3 2.7-5 5-5"/><circle cx="13" cy="5" r="2"/><path d="M11 14c0-2.2 1-4 2-4"/></svg>
          Team Overview
        </button>
        <button type="button" class="maint-nav-tab" data-tab="requests" id="tab-requests">
          <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="2" width="12" height="12" rx="2"/><line x1="5" y1="8" x2="11" y2="8"/><line x1="8" y1="5" x2="8" y2="11"/></svg>
          Change Requests
          <span class="req-count-badge" id="admin-req-badge" style="display:none">0</span>
        </button>
        <button type="button" class="maint-nav-tab" data-tab="activity" id="tab-activity">
          <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="2,10 5,5 8,8 11,4 14,7"/></svg>
          Activity Log
        </button>
      </nav>

      <!-- ── TASKS TAB ── -->
      <div class="tab-panel" id="panel-tasks">
        <div class="data-table-wrap">
          <div class="data-table-toolbar">
            <span class="data-table-toolbar__title">All Maintenance Tasks</span>
            <div class="data-table-search-wrap">
              <svg width="16" height="16" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="9" r="6"/><line x1="13.5" y1="13.5" x2="18" y2="18"/></svg>
              <input type="search" class="data-table-search" id="admin-tbl-search" placeholder="Search tasks…" aria-label="Search tasks" autocomplete="off">
            </div>
            <select class="data-table-filter" id="admin-filter-status" aria-label="Filter by status">
              <option value="">All Statuses</option>
              <option value="pending">Pending</option>
              <option value="in_progress">In Progress</option>
              <option value="resolved">Resolved</option>
              <option value="on_hold">On Hold</option>
            </select>
            <select class="data-table-filter" id="admin-filter-priority" aria-label="Filter by priority">
              <option value="">All Priorities</option>
              <option value="emergency">Emergency</option>
              <option value="high">High</option>
              <option value="medium">Medium</option>
              <option value="low">Low</option>
            </select>
            <select class="data-table-filter" id="admin-filter-tech" aria-label="Filter by technician">
              <option value="">All Technicians</option>
            </select>
          </div>
          <div class="data-table-scroller" role="region" aria-label="All tasks table" tabindex="0">
            <table class="data-table" id="admin-tasks-table">
              <thead>
                <tr>
                  <th data-col="id">ID <span class="sort-icon" aria-hidden="true">↕</span></th>
                  <th data-col="title">Title <span class="sort-icon" aria-hidden="true">↕</span></th>
                  <th data-col="category">Category <span class="sort-icon" aria-hidden="true">↕</span></th>
                  <th data-col="priority">Priority <span class="sort-icon" aria-hidden="true">↕</span></th>
                  <th data-col="status">Status <span class="sort-icon" aria-hidden="true">↕</span></th>
                  <th>Assigned To</th>
                  <th data-col="building">Location <span class="sort-icon" aria-hidden="true">↕</span></th>
                  <th data-col="reportedAt">Reported <span class="sort-icon" aria-hidden="true">↕</span></th>
                </tr>
              </thead>
              <tbody id="admin-tasks-body"><!-- JS --></tbody>
            </table>
          </div>
          <div class="data-table-footer"><span id="admin-tbl-count">Loading…</span></div>
        </div>
      </div>

      <!-- ── USER ACCOUNTS TAB ── -->
      <div class="tab-panel" id="panel-users" style="display:none">
        <!-- Create user form -->
        <div class="create-user-form" id="create-user-section">
          <div style="display:flex;align-items:center;justify-content:space-between;margin-block-end:var(--space-4);">
            <div>
              <h2 style="font-size:var(--text-md);font-weight:700;margin:0">Create New Account</h2>
              <p style="font-size:var(--text-xs);color:var(--color-muted);margin:0">Accounts created here are saved to local storage.</p>
            </div>
          </div>
          <div class="form-grid">
            <div class="form-group">
              <label for="cu-name">Full Name *</label>
              <input id="cu-name" type="text" placeholder="e.g. Ahmed Ali" autocomplete="off">
            </div>
            <div class="form-group">
              <label for="cu-email">Email *</label>
              <input id="cu-email" type="email" placeholder="e.g. a.ali@miuegypt.edu.eg" autocomplete="off">
            </div>
            <div class="form-group">
              <label for="cu-password">Password *</label>
              <input id="cu-password" type="text" placeholder="e.g. Pass@2026" autocomplete="off">
              <ul id="cu-pw-rules" style="list-style:none;padding:0;margin:6px 0 0 0;display:grid;gap:3px;font-size:11px;color:var(--color-muted,#6b7280);">
                <li id="cu-pw-len"><span class="cu-pw-icon" style="font-weight:700;font-size:10px;width:13px;display:inline-block;text-align:center;">✗</span> At least 8 characters</li>
                <li id="cu-pw-upper"><span class="cu-pw-icon" style="font-weight:700;font-size:10px;width:13px;display:inline-block;text-align:center;">✗</span> One uppercase letter (A-Z)</li>
                <li id="cu-pw-lower"><span class="cu-pw-icon" style="font-weight:700;font-size:10px;width:13px;display:inline-block;text-align:center;">✗</span> One lowercase letter (a-z)</li>
                <li id="cu-pw-digit"><span class="cu-pw-icon" style="font-weight:700;font-size:10px;width:13px;display:inline-block;text-align:center;">✗</span> One number (0-9)</li>
                <li id="cu-pw-special"><span class="cu-pw-icon" style="font-weight:700;font-size:10px;width:13px;display:inline-block;text-align:center;">✗</span> One special character (!@#$%...)</li>
              </ul>
            </div>
            <div class="form-group">
              <label for="cu-role">Role *</label>
              <select id="cu-role">
                <option value="student">Student</option>
                <option value="staff">Maintenance Staff</option>
                <option value="technician">Technician</option>
                <option value="manager">Manager</option>
                <option value="lost-found-staff">Lost &amp; Found Staff</option>
                <option value="lost-found-manager">Lost &amp; Found Manager</option>
                <option value="admin">Admin</option>
              </select>
            </div>
            <div class="form-group" id="cu-faculty-wrap">
              <label for="cu-faculty">Faculty *</label>
              <select id="cu-faculty">
                <option value="">— Select Faculty —</option>
                <option value="Engineering">Faculty of Engineering</option>
                <option value="Computer Science">Faculty of Computer Science</option>
                <option value="Business">Faculty of Business Administration</option>
                <option value="Mass Communication">Faculty of Mass Communication</option>
                <option value="Oral &amp; Dental Medicine">Faculty of Oral &amp; Dental Medicine</option>
                <option value="Pharmacy">Faculty of Pharmacy</option>
                <option value="Arts &amp; Design">Faculty of Arts &amp; Design</option>
                <option value="Languages">Faculty of Languages</option>
              </select>
            </div>
            <div class="form-group" id="cu-id-wrap">
              <label for="cu-studentid">Student ID *</label>
              <input id="cu-studentid" type="text" placeholder="e.g. 2022-12345" autocomplete="off">
              <small id="cu-id-hint" style="color:var(--color-muted);font-size:11px;">Format: YYYY-NNNNN (e.g. 2022-12345)</small>
            </div>
          </div>
          <div style="display:flex;align-items:center;gap:10px;margin-block-start:var(--space-4);">
            <button type="button" class="btn btn-primary" id="cu-submit-btn" style="display:inline-flex;align-items:center;gap:6px;">
              <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="8" y1="3" x2="8" y2="13"/><line x1="3" y1="8" x2="13" y2="8"/></svg>
              Create Account
            </button>
            <span id="cu-msg" style="font-size:var(--text-sm);font-weight:600;"></span>
          </div>
        </div>

        <!-- User list -->
        <div class="data-table-wrap">
          <div class="data-table-toolbar">
            <span class="data-table-toolbar__title">All Registered Accounts</span>
            <div class="data-table-search-wrap">
              <svg width="16" height="16" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="9" r="6"/><line x1="13.5" y1="13.5" x2="18" y2="18"/></svg>
              <input type="search" class="data-table-search" id="user-search" placeholder="Search users…" aria-label="Search users" autocomplete="off">
            </div>
            <select class="data-table-filter" id="user-filter-role" aria-label="Filter by role">
              <option value="">All Roles</option>
              <option value="student">Student</option>
              <option value="staff">Maint. Staff</option>
              <option value="technician">Technician</option>
              <option value="manager">Manager</option>
              <option value="lost-found-staff">L&amp;F Staff</option>
              <option value="lost-found-manager">L&amp;F Manager</option>
              <option value="admin">Admin</option>
            </select>
          </div>
          <div class="user-table-wrap">
            <table class="user-table" id="user-table">
              <thead>
                <tr>
                  <th>Name</th>
                  <th>Email</th>
                  <th>Role</th>
                  <th>Student ID</th>
                  <th>Faculty</th>
                  <th>Source</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody id="user-table-body"><!-- JS --></tbody>
            </table>
          </div>
          <div class="data-table-footer"><span id="user-tbl-count">Loading…</span></div>
        </div>
      </div>

      <!-- ── MAP EDITOR TAB ── -->
      <div class="tab-panel" id="panel-maps" style="display:none">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:var(--space-5);margin-block-start:var(--space-2);">

          <!-- Campus Map card -->
          <div style="background:var(--color-bg);border:1px solid var(--color-border);border-radius:var(--radius-card);overflow:hidden;display:flex;flex-direction:column;">
            <div style="background:linear-gradient(135deg,#1D4ED8 0%,#2563EB 100%);padding:var(--space-6);color:#fff;display:flex;align-items:center;gap:var(--space-4);">
              <div style="width:52px;height:52px;background:rgba(255,255,255,.15);border-radius:var(--radius);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <svg width="26" height="26" viewBox="0 0 32 32" fill="none" stroke="white" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="2,6 12,2 20,6 30,2 30,26 20,30 12,26 2,30"/><line x1="12" y1="2" x2="12" y2="26"/><line x1="20" y1="6" x2="20" y2="30"/></svg>
              </div>
              <div>
                <div style="font-size:var(--text-xs);font-weight:700;text-transform:uppercase;letter-spacing:.08em;opacity:.75;margin-block-end:4px;">Map Page</div>
                <h2 style="font-size:var(--text-xl);font-weight:800;margin:0;line-height:1.2">Campus Map</h2>
              </div>
            </div>
            <div style="padding:var(--space-5);flex:1;display:flex;flex-direction:column;gap:var(--space-4);">
              <p style="font-size:var(--text-sm);color:var(--color-muted);margin:0;line-height:1.6">
                Edit the interactive campus map — add or remove building markers, parking spots, gates, and key locations that students and staff see.
              </p>
              <ul style="font-size:var(--text-sm);color:var(--color-ink);padding-inline-start:1.2em;margin:0;line-height:1.8;">
                <li>Add / remove location pins</li>
                <li>Label buildings and facilities</li>
                <li>Mark parking and gate locations</li>
              </ul>
              <div style="margin-block-start:auto;padding-block-start:var(--space-4);border-top:1px solid var(--color-border);">
                <a href="map.php" class="btn btn-primary" style="display:inline-flex;align-items:center;gap:8px;text-decoration:none;width:100%;justify-content:center;">
                  <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="2,3 7,1 10,3 14,1 14,13 10,15 7,13 2,15"/><line x1="7" y1="1" x2="7" y2="13"/><line x1="10" y1="3" x2="10" y2="15"/></svg>
                  Open Campus Map
                </a>
              </div>
            </div>
          </div>

          <!-- Emergency Map card -->
          <div style="background:var(--color-bg);border:1px solid var(--color-border);border-radius:var(--radius-card);overflow:hidden;display:flex;flex-direction:column;">
            <div style="background:linear-gradient(135deg,#B91C1C 0%,#DC2626 100%);padding:var(--space-6);color:#fff;display:flex;align-items:center;gap:var(--space-4);">
              <div style="width:52px;height:52px;background:rgba(255,255,255,.15);border-radius:var(--radius);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <svg width="26" height="26" viewBox="0 0 32 32" fill="none" stroke="white" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 3L2 29h28L16 3z"/><line x1="16" y1="13" x2="16" y2="21"/><circle cx="16" cy="25" r="1.2" fill="white" stroke="none"/></svg>
              </div>
              <div>
                <div style="font-size:var(--text-xs);font-weight:700;text-transform:uppercase;letter-spacing:.08em;opacity:.75;margin-block-end:4px;">Map Page</div>
                <h2 style="font-size:var(--text-xl);font-weight:800;margin:0;line-height:1.2">Emergency Map</h2>
              </div>
            </div>
            <div style="padding:var(--space-5);flex:1;display:flex;flex-direction:column;gap:var(--space-4);">
              <p style="font-size:var(--text-sm);color:var(--color-muted);margin:0;line-height:1.6">
                Edit the emergency safety map — mark fire exits, assembly points, first aid stations, fire extinguishers, and hazard zones visible to all users.
              </p>
              <ul style="font-size:var(--text-sm);color:var(--color-ink);padding-inline-start:1.2em;margin:0;line-height:1.8;">
                <li>Fire exits &amp; assembly points</li>
                <li>First aid &amp; defibrillator locations</li>
                <li>Fire extinguishers &amp; hazard zones</li>
              </ul>
              <div style="margin-block-start:auto;padding-block-start:var(--space-4);border-top:1px solid var(--color-border);">
                <a href="emergency.php" class="btn btn-primary" style="display:inline-flex;align-items:center;gap:8px;text-decoration:none;width:100%;justify-content:center;background:#B91C1C;border-color:#B91C1C;">
                  <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 1.5L1 14.5h14L8 1.5z"/><line x1="8" y1="7" x2="8" y2="10"/><circle cx="8" cy="12" r=".6" fill="currentColor" stroke="none"/></svg>
                  Open Emergency Map
                </a>
              </div>
            </div>
          </div>

        </div>
      </div>

      <!-- ── TEAM TAB ── -->
      <div class="tab-panel" id="panel-team" style="display:none">
        <div class="manager-staff-grid" id="admin-team-grid"><!-- JS --></div>
      </div>

      <!-- ── CHANGE REQUESTS TAB ── -->
      <div class="tab-panel" id="panel-requests" style="display:none">
        <div id="admin-requests-list"><!-- JS --></div>
      </div>

      <!-- ── ACTIVITY TAB ── -->
      <div class="tab-panel" id="panel-activity" style="display:none">
        <div class="data-table-wrap">
          <div class="data-table-toolbar">
            <span class="data-table-toolbar__title">System Activity Log</span>
            <p style="font-size:var(--text-xs);color:var(--color-muted);margin:0;">All status changes, assignments, and updates across every task.</p>
          </div>
          <div class="maint-timeline" id="admin-activity-timeline" style="padding:var(--space-6);"><!-- JS --></div>
        </div>
      </div>

    </div>
  </main>

  <!-- Edit User Modal -->
  <div class="admin-modal" id="edit-user-modal" style="display:none" role="dialog" aria-modal="true" aria-labelledby="edit-modal-title">
    <div class="admin-modal__card">
      <div class="admin-modal__title" id="edit-modal-title">Edit Account</div>
      <div class="admin-modal__grid">
        <input type="hidden" id="eu-user-id">
        <input type="hidden" id="eu-original-email">
        <div class="form-group">
          <label for="eu-name">Full Name</label>
          <input id="eu-name" type="text">
        </div>
        <div class="form-group">
          <label for="eu-email">Email</label>
          <input id="eu-email" type="email">
        </div>
        <div class="form-group">
          <label for="eu-password">Password</label>
          <input id="eu-password" type="text" placeholder="(leave blank to keep current)">
        </div>
        <div class="form-group">
          <label for="eu-role">Role</label>
          <select id="eu-role">
            <option value="student">Student</option>
            <option value="staff">Maintenance Staff</option>
            <option value="technician">Technician</option>
            <option value="manager">Manager</option>
            <option value="lost-found-staff">Lost &amp; Found Staff</option>
            <option value="lost-found-manager">Lost &amp; Found Manager</option>
            <option value="admin">Admin</option>
          </select>
        </div>
        <div class="form-group">
          <label for="eu-faculty">Faculty</label>
          <input id="eu-faculty" type="text" placeholder="(optional)">
        </div>
        <div class="form-group">
          <label for="eu-studentid">Student ID</label>
          <input id="eu-studentid" type="text" placeholder="(optional)">
        </div>
        <div class="form-group">
          <label for="eu-status">Account Status</label>
          <select id="eu-status">
            <option value="1">Active</option>
            <option value="0">Inactive</option>
          </select>
        </div>
      </div>
      <div class="admin-modal__footer">
        <button type="button" class="btn btn-outline" id="eu-cancel">Cancel</button>
        <button type="button" class="btn btn-primary" id="eu-save">Save Changes</button>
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
        <a href="admin-panel.php">Admin Panel</a>
        <a href="manager-dashboard.php">Manager View</a>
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

    /* ── Auth: admin only ── */
    var session = initRoleNav('admin');
    if (!session) return;

    var el = function (id) { return document.getElementById(id); };

    /* ── User & Maintenance data from database ── */
    var _cachedUsers = null;
    var _maintState = { tasks: [], team: [], requests: [], stats: {}, activity: [] };

    function fetchUsers(callback) {
      fetch('/includes/admin-users-handler.php')
        .then(function(r) { return r.json(); })
        .then(function(data) {
          if (data.success) { _cachedUsers = data.users; callback(data.users); }
          else { console.error('Failed to load users'); callback([]); }
        })
        .catch(function() { console.error('Network error loading users'); callback(_cachedUsers || []); });
    }
    function getAllUsers() {
      return _cachedUsers || [];
    }

    function fetchMaintState() {
      return Promise.all([
        MaintApi.getTasks(),
        MaintApi.getTeam(),
        RolesApi.getChangeRequests(),
        MaintApi.getStats(),
        MaintApi.getActivity(60)
      ]).then(function (res) {
        _maintState.tasks    = res[0] || [];
        _maintState.team     = res[1] || [];
        _maintState.requests = res[2] || [];
        _maintState.stats    = res[3] || {};
        _maintState.activity = res[4] || [];

        var sel = el('admin-filter-tech');
        if (sel) {
          var prev = sel.value;
          sel.innerHTML = '<option value="">All Technicians</option>';
          _maintState.team.forEach(function (t) {
            var o = document.createElement('option');
            o.value = t.id;
            o.textContent = t.name;
            sel.appendChild(o);
          });
          if (prev) sel.value = prev;
        }
        renderAdminStats();
        renderAdminTable();
      }).catch(function (err) {
        console.error('Failed to load maintenance state:', err);
      });
    }

    /* ── ADMIN STATS ── */
    function renderAdminStats() {
      var stats  = _maintState.stats || {};
      var grid   = el('admin-stats-grid');
      if (!grid) return;
      var users  = getAllUsers();
      var defs = [
        { label:'Total Tasks',      val: stats.total || 0,              icon:'<svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="14" height="14" rx="2"/><line x1="7" y1="8" x2="13" y2="8"/><line x1="7" y1="11" x2="11" y2="11"/></svg>', cls:'stat-card--total' },
        { label:'Pending',          val: stats.pending || 0,            icon:'<svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="10" cy="10" r="8"/><line x1="10" y1="6" x2="10" y2="10"/><circle cx="10" cy="14" r=".5" fill="currentColor" stroke="none"/></svg>', cls:'stat-card--pending' },
        { label:'In Progress',      val: stats.inProgress || 0,         icon:'<svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 10a8 8 0 1 1-4-6.93"/><polyline points="18,2 18,10 12,10"/></svg>', cls:'stat-card--inprogress' },
        { label:'Resolved',         val: stats.resolved || 0,           icon:'<svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="10" cy="10" r="8"/><polyline points="7,10 9,12 13,8"/></svg>', cls:'stat-card--resolved' },
        { label:'Emergencies',      val: stats.emergency || 0,          icon:'<svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M10 2L2 18h16L10 2z"/><line x1="10" y1="9" x2="10" y2="13"/><circle cx="10" cy="16" r=".6" fill="currentColor" stroke="none"/></svg>', cls:'stat-card--emergency' },
        { label:'Total Users',      val: users.length || stats.totalUsers || 0, icon:'<svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="6" r="4"/><path d="M2 18c0-4.4 2.7-8 6-8"/><circle cx="16" cy="8" r="2.5"/><path d="M13 18c0-2.8 1.3-5 3-5"/></svg>', cls:'stat-card--total' },
        { label:'Open Requests',    val: stats.openChangeRequests || 0, icon:'<svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="14" height="14" rx="2"/><line x1="10" y1="7" x2="10" y2="13"/><line x1="7" y1="10" x2="13" y2="10"/></svg>', cls:'stat-card--pending' },
        { label:'Unassigned Tasks', val: stats.unassigned || 0,         icon:'<svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="10" cy="8" r="4"/><path d="M4 18c0-4 2.7-6 6-6s6 2 6 6"/><line x1="15" y1="3" x2="15" y2="9"/><line x1="12" y1="6" x2="18" y2="6"/></svg>', cls:'stat-card--emergency' },
      ];
      grid.innerHTML = defs.map(function(d){
        return '<div class="stat-card '+d.cls+'"><div class="stat-card__icon">'+d.icon+'</div><div class="stat-card__value">'+d.val+'</div><div class="stat-card__label">'+d.label+'</div></div>';
      }).join('');
    }
    fetchUsers(function() { renderAdminStats(); });
    fetchMaintState();

    /* ── TAB SWITCHING ── */
    document.querySelectorAll('.maint-nav-tab[data-tab]').forEach(function(btn) {
      btn.addEventListener('click', function() {
        document.querySelectorAll('.maint-nav-tab[data-tab]').forEach(function(b){ b.classList.remove('is-active'); });
        document.querySelectorAll('.tab-panel').forEach(function(p){ p.style.display='none'; });
        btn.classList.add('is-active');
        var panel = el('panel-' + btn.dataset.tab);
        if (panel) panel.style.display = 'block';
      });
    });

    /* ── ALL TASKS TABLE ── */
    var sortCol = 'reportedAt', sortAsc = false;
    var adminFilter = { search:'', status:'', priority:'', tech:'' };
    var PRIO_ORDER = { emergency:0, urgent:1, high:2, medium:3, low:4 };
    function renderAdminTable() {
      var allTasks=_maintState.tasks||[], techs=_maintState.team||[];
      var q=adminFilter.search.toLowerCase();
      var filtered=allTasks.filter(function(t){
        return (!q||(t.id+' '+(t.reportId||'')+' '+t.title+' '+t.building+' '+t.room+' '+t.reportedBy).toLowerCase().indexOf(q)!==-1)&&
               (!adminFilter.status||t.status===adminFilter.status)&&
               (!adminFilter.priority||t.priority===adminFilter.priority)&&
               (!adminFilter.tech||String(t.assignedTo||'')===String(adminFilter.tech));
      });
      filtered=filtered.slice().sort(function(a,b){
        var va=a[sortCol]||'',vb=b[sortCol]||'';
        if(sortCol==='priority'){va=PRIO_ORDER[va]!==undefined?PRIO_ORDER[va]:99;vb=PRIO_ORDER[vb]!==undefined?PRIO_ORDER[vb]:99;return sortAsc?va-vb:vb-va;}
        if(sortCol==='reportedAt'){va=new Date(va).getTime()||0;vb=new Date(vb).getTime()||0;return sortAsc?va-vb:vb-va;}
        va=String(va).toLowerCase();vb=String(vb).toLowerCase();return sortAsc?(va<vb?-1:va>vb?1:0):(vb<va?-1:vb>va?1:0);
      });
      var tbody=el('admin-tasks-body'),countEl=el('admin-tbl-count');
      document.querySelectorAll('#admin-tasks-table th[data-col]').forEach(function(th){th.classList.toggle('is-sorted',th.dataset.col===sortCol);var ic=th.querySelector('.sort-icon');if(ic&&th.dataset.col===sortCol)ic.textContent=sortAsc?'↑':'↓';else if(ic)ic.textContent='↕';});
      if(countEl)countEl.textContent=filtered.length+' of '+allTasks.length+' tasks';
      if(!tbody)return;
      tbody.innerHTML=filtered.map(function(task){
        var tech=task.assignedTech||(task.assignedTo?techs.find(function(t){return Number(t.id)===Number(task.assignedTo);}):null);
        return '<tr style="cursor:pointer" onclick="window.location.href=\'task-details.php?id='+encodeURIComponent(task.id)+'\'">'+
          '<td class="td-id">'+escHtml(task.id)+'</td>'+
          '<td style="font-weight:600">'+escHtml(task.title)+'</td>'+
          '<td class="td-muted">'+escHtml(task.category)+'</td>'+
          '<td>'+priorityChip(task.priority)+'</td>'+
          '<td>'+statusChip(task.status)+'</td>'+
          '<td class="td-muted">'+(tech?escHtml(tech.name):'<em>Unassigned</em>')+'</td>'+
          '<td class="td-muted">'+escHtml(task.building)+' · '+escHtml(task.room)+'</td>'+
          '<td class="td-muted">'+escHtml(fmtDate(task.reportedAt))+'</td>'+
        '</tr>';
      }).join('');
    }
    renderAdminTable();
    document.querySelectorAll('#admin-tasks-table th[data-col]').forEach(function(th){
      th.addEventListener('click',function(){var col=th.dataset.col;if(!col)return;if(sortCol===col)sortAsc=!sortAsc;else{sortCol=col;sortAsc=true;}renderAdminTable();});
    });
    el('admin-tbl-search').addEventListener('input',function(){adminFilter.search=this.value;renderAdminTable();});
    el('admin-filter-status').addEventListener('change',function(){adminFilter.status=this.value;renderAdminTable();});
    el('admin-filter-priority').addEventListener('change',function(){adminFilter.priority=this.value;renderAdminTable();});
    el('admin-filter-tech').addEventListener('change',function(){adminFilter.tech=this.value;renderAdminTable();});

    /* ── USER ACCOUNTS TAB ── */
    var roleChipClass = { student:'role-chip--student', staff:'role-chip--staff', technician:'role-chip--technician', supervisor:'role-chip--manager', manager:'role-chip--manager', 'lost-found-staff':'role-chip--lost-found-staff', 'lost-found-manager':'role-chip--manager', admin:'role-chip--admin' };
    var roleLabels    = { student:'Student', staff:'Maint. Staff', technician:'Technician', supervisor:'Manager', manager:'Manager', 'lost-found-staff':'L&F Staff', 'lost-found-manager':'L&F Manager', admin:'Admin' };
    var userSearch = '', userRoleFilter = '';

    function renderUsers() {
      fetchUsers(function(users) { _renderUsersInner(users); renderAdminStats(); });
    }
    function _renderUsersInner(allUsers) {
      var all = allUsers;
      var q = userSearch.toLowerCase();
      var filtered = all.filter(function(u){
        return (!q||(u.name+u.email).toLowerCase().indexOf(q)!==-1)&&
               (!userRoleFilter||u.role===userRoleFilter);
      });
      var tbody = el('user-table-body'), countEl = el('user-tbl-count');
      if (countEl) countEl.textContent = filtered.length + ' of ' + all.length + ' accounts';
      if (!tbody) return;
      tbody.innerHTML = filtered.map(function(u){
        var cls = roleChipClass[u.role] || '';
        var lbl = roleLabels[u.role] || u.role;
        var canEdit   = true;
        var canDelete = true;
        return '<tr>'+
          '<td style="font-weight:600">'+u.name+'</td>'+
          '<td style="font-family:monospace;font-size:12px">'+u.email+'</td>'+
          '<td><span class="role-chip '+cls+'">'+lbl+'</span></td>'+
          '<td class="td-muted">'+(u.studentId||'—')+'</td>'+
          '<td class="td-muted">'+(u.faculty||'—')+'</td>'+
          '<td><span style="font-size:11px;padding:2px 6px;border-radius:3px;background:'+(u.isActive?'#DCFCE7':'#FEE2E2')+';color:'+(u.isActive?'#15803D':'#B91C1C')+'">'+(u.isActive?'Active':'Inactive')+'</span></td>'+
          '<td><div class="user-action-row">'+
            (canEdit?'<button type="button" class="btn btn-outline btn-xs" data-edit="'+u.email+'">Edit</button>':'')+
            (canDelete?'<button type="button" class="btn btn-xs" style="background:#FEE2E2;border:1px solid #FECACA;color:#B91C1C;" data-delete="'+u.email+'" data-deleteid="'+u.id+'">Delete</button>':'')+
          '</div></td>'+
        '</tr>';
      }).join('');

      /* Wire edit / delete */
      tbody.querySelectorAll('[data-edit]').forEach(function(btn){
        btn.addEventListener('click', function(){ openEditModal(btn.dataset.edit); });
      });
      tbody.querySelectorAll('[data-delete]').forEach(function(btn){
        btn.addEventListener('click', function(){
          var userEmail = btn.dataset.delete;
          var userId = btn.dataset.deleteid;
          if (!confirm('Delete account for ' + userEmail + '?')) return;
          fetch('/includes/admin-users-handler.php', {
            method: 'DELETE',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: parseInt(userId) })
          })
          .then(function(r) { return r.json(); })
          .then(function(data) {
            if (data.success) { showToast('Account deleted.', 'success'); renderUsers(); }
            else { showToast(data.error || 'Failed to delete.', 'error'); }
          })
          .catch(function() { showToast('Network error.', 'error'); });
        });
      });
    }

    el('user-search').addEventListener('input', function(){ userSearch=this.value; renderUsers(); });
    el('user-filter-role').addEventListener('change', function(){ userRoleFilter=this.value; renderUsers(); });

    /* Show/hide student-only fields in create form */
    function updateCreateFields() {
      var role = el('cu-role').value;
      var isStudent = role === 'student';
      el('cu-faculty-wrap').style.display = isStudent ? '' : 'none';
      el('cu-id-wrap').style.display = isStudent ? '' : 'none';
      clearFieldErrors();
    }
    el('cu-role').addEventListener('change', updateCreateFields);
    updateCreateFields();

    /* ── Validation helpers ── */
    var emailRegex = /^[a-zA-Z0-9._%+\-]+@(miuegypt\.edu\.eg|miu\.edu\.eg)$/;
    var idRegex    = /^\d{4}-\d{4,5}$/;

    /* Password rules — same as registration */
    var cuPwRules = [
      { id: 'cu-pw-len',     test: function(p){ return p.length >= 8; } },
      { id: 'cu-pw-upper',   test: function(p){ return /[A-Z]/.test(p); } },
      { id: 'cu-pw-lower',   test: function(p){ return /[a-z]/.test(p); } },
      { id: 'cu-pw-digit',   test: function(p){ return /[0-9]/.test(p); } },
      { id: 'cu-pw-special', test: function(p){ return /[^A-Za-z0-9]/.test(p); } }
    ];
    function checkCuPwRules(pw) {
      var passed = 0;
      cuPwRules.forEach(function(rule) {
        var li   = el(rule.id);
        var ok   = rule.test(pw);
        var icon = li ? li.querySelector('.cu-pw-icon') : null;
        if (ok) {
          if (li) li.style.color = '#15803D';
          if (icon) icon.textContent = '✓';
          passed++;
        } else {
          if (li) li.style.color = pw.length > 0 ? '#B91C1C' : '';
          if (icon) icon.textContent = '✗';
        }
      });
      return passed === cuPwRules.length;
    }
    el('cu-password').addEventListener('input', function(){
      checkCuPwRules(this.value);
      clearFieldError('cu-password');
    });

    function setFieldError(fieldId, message) {
      var f = el(fieldId);
      if (!f) return;
      f.style.borderColor = '#DC2626';
      f.style.boxShadow   = '0 0 0 2px rgba(220,38,38,.15)';
      /* Add or update error hint below field */
      var hintId = fieldId + '-err';
      var hint = el(hintId);
      if (!hint) {
        hint = document.createElement('small');
        hint.id = hintId;
        hint.style.cssText = 'color:#DC2626;font-size:11px;font-weight:600;margin-top:2px;display:block;';
        f.parentNode.appendChild(hint);
      }
      hint.textContent = message;
    }
    function clearFieldError(fieldId) {
      var f = el(fieldId);
      if (!f) return;
      f.style.borderColor = '';
      f.style.boxShadow   = '';
      var hint = el(fieldId + '-err');
      if (hint) hint.remove();
    }
    function clearFieldErrors() {
      ['cu-name','cu-email','cu-password','cu-faculty','cu-studentid'].forEach(clearFieldError);
      el('cu-msg').textContent = '';
    }

    /* Clear error styling on input */
    ['cu-name','cu-email','cu-password','cu-studentid'].forEach(function(fid) {
      var f = el(fid);
      if (f) f.addEventListener('input', function(){ clearFieldError(fid); });
    });
    el('cu-faculty').addEventListener('change', function(){ clearFieldError('cu-faculty'); });

    el('cu-submit-btn').addEventListener('click', function(){
      clearFieldErrors();
      var name  = (el('cu-name').value||'').trim();
      var email = (el('cu-email').value||'').trim().toLowerCase();
      var pass  = (el('cu-password').value||'').trim();
      var role  = el('cu-role').value;
      var msg   = el('cu-msg');
      var valid = true;

      /* Required fields */
      if (!name)  { setFieldError('cu-name',  'Full name is required.');   valid = false; }
      if (!email) { setFieldError('cu-email', 'Email is required.');       valid = false; }
      if (!pass)  { setFieldError('cu-password','Password is required.');  valid = false; }

      /* Email format */
      if (email && !emailRegex.test(email)) {
        setFieldError('cu-email', 'Must be a valid @miuegypt.edu.eg or @miu.edu.eg address.');
        valid = false;
      }

      /* Password rules */
      if (pass && !checkCuPwRules(pass)) {
        setFieldError('cu-password', 'Password does not meet all requirements.');
        valid = false;
      }

      /* Student-specific validation */
      if (role === 'student') {
        var sid = (el('cu-studentid').value||'').trim();
        var fac = el('cu-faculty').value;
        if (!fac) { setFieldError('cu-faculty',   'Faculty is required for students.'); valid = false; }
        if (!sid) { setFieldError('cu-studentid',  'Student ID is required.');           valid = false; }
        else if (!idRegex.test(sid)) { setFieldError('cu-studentid', 'Invalid format. Use YYYY-NNNNN (e.g. 2022-12345).'); valid = false; }
      }

      if (!valid) { msg.style.color='#B91C1C'; msg.textContent='Please fix the errors above.'; return; }


      var submitBtn = el('cu-submit-btn');
      submitBtn.disabled = true;
      submitBtn.textContent = 'Creating…';

      var formData = new FormData();
      formData.append('name', name);
      formData.append('email', email);
      formData.append('password', pass);
      formData.append('role', role);
      if (role === 'student') {
        formData.append('studentId', (el('cu-studentid').value||'').trim());
        formData.append('faculty', el('cu-faculty').value);
      }

      fetch('/includes/admin-users-handler.php', { method: 'POST', body: formData })
        .then(function(r) { return r.json(); })
        .then(function(data) {
          submitBtn.disabled = false;
          submitBtn.textContent = 'Create Account';
          if (data.success) {
            msg.style.color='#15803D'; msg.textContent='✓ Account created successfully!';
            el('cu-name').value=''; el('cu-email').value=''; el('cu-password').value='';
            el('cu-studentid').value=''; el('cu-faculty').value='';
            clearFieldErrors();
            renderUsers();
            setTimeout(function(){ msg.textContent=''; }, 4000);
          } else if (data.errors) {
            if (data.errors.name) setFieldError('cu-name', data.errors.name);
            if (data.errors.email) setFieldError('cu-email', data.errors.email);
            if (data.errors.password) setFieldError('cu-password', data.errors.password);
            if (data.errors.studentId) setFieldError('cu-studentid', data.errors.studentId);
            if (data.errors.faculty) setFieldError('cu-faculty', data.errors.faculty);
            msg.style.color='#B91C1C'; msg.textContent='Please fix the errors above.';
          } else {
            msg.style.color='#B91C1C'; msg.textContent=data.error||'Failed to create account.';
          }
        })
        .catch(function() {
          submitBtn.disabled = false;
          submitBtn.textContent = 'Create Account';
          msg.style.color='#B91C1C'; msg.textContent='Network error. Please try again.';
        });
    });

    /* Edit modal */
    function openEditModal(email) {
      var all = getAllUsers();
      var user = all.find(function(u){ return u.email.toLowerCase()===email.toLowerCase(); });
      if (!user) return;
      el('eu-user-id').value = user.id;
      el('eu-original-email').value = user.email;
      el('eu-name').value = user.name || '';
      el('eu-email').value = user.email || '';
      el('eu-password').value = '';  // Leave empty to keep current password
      el('eu-role').value = user.role || 'student';
      el('eu-faculty').value = user.faculty || '';
      el('eu-studentid').value = user.studentId || '';
      el('eu-status').value = user.isActive === false ? '0' : '1';
      el('eu-status').disabled = Number(user.id) === Number(session.id);
      el('edit-user-modal').style.display = 'flex';
    }
    el('eu-cancel').addEventListener('click', function(){ el('edit-user-modal').style.display='none'; });
    el('edit-user-modal').addEventListener('click', function(e){ if(e.target===el('edit-user-modal')) el('edit-user-modal').style.display='none'; });
    el('eu-save').addEventListener('click', function(){
      var userId = el('eu-user-id').value;
      var updated = {
        id: parseInt(userId),
        name: el('eu-name').value.trim(),
        email: el('eu-email').value.trim().toLowerCase(),
        role: el('eu-role').value,
        faculty: el('eu-faculty').value.trim() || null,
        studentId: el('eu-studentid').value.trim() || null,
        isActive: el('eu-status').value === '1'
      };
      var pw = el('eu-password').value.trim();
      if (pw) updated.password = pw;
      if (!updated.name||!updated.email) { showToast('Name and email are required.','error'); return; }

      var saveBtn = el('eu-save');
      saveBtn.disabled = true;
      saveBtn.textContent = 'Saving\u2026';

      fetch('/includes/admin-users-handler.php', {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(updated)
      })
      .then(function(r) { return r.json(); })
      .then(function(data) {
        saveBtn.disabled = false;
        saveBtn.textContent = 'Save Changes';
        if (data.success) {
          el('edit-user-modal').style.display='none';
          showToast('Account updated.','success');
          renderUsers();
        } else if (data.errors) {
          var msgs = Object.values(data.errors).join(' ');
          showToast(msgs, 'error');
        } else {
          showToast(data.error || 'Failed to update.', 'error');
        }
      })
      .catch(function() {
        saveBtn.disabled = false;
        saveBtn.textContent = 'Save Changes';
        showToast('Network error.', 'error');
      });
    });

    /* Lazy render user table when tab opens */
    el('tab-users').addEventListener('click', renderUsers);

    /* ── MAP EDITOR ── */
    var MAP_KEYS = { campus:'campusone_map_pins', emergency:'campusone_emg_pins' };
    var PIN_COLORS = {
      building:'#1D4ED8', parking:'#6B7280', gate:'#15803D', cafeteria:'#92400E', other:'#B80008',
      fire_exit:'#B91C1C', assembly:'#15803D', extinguisher:'#EA580C', first_aid:'#0369A1', defibrillator:'#7C3AED', alert:'#CA8A04'
    };

    function loadPins(key) {
      try { var v=localStorage.getItem(MAP_KEYS[key]); return v?JSON.parse(v):[]; } catch(e){ return []; }
    }
    function savePins(key, pins) {
      try { localStorage.setItem(MAP_KEYS[key], JSON.stringify(pins)); } catch(e) {}
    }
    function makePinSvg(color) {
      return '<svg width="24" height="30" viewBox="0 0 24 30" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 0C5.37 0 0 5.37 0 12c0 7.72 10.5 18 12 18S24 19.72 24 12C24 5.37 18.63 0 12 0z" fill="'+color+'"/><circle cx="12" cy="12" r="5" fill="white" opacity=".9"/></svg>';
    }

    function renderMapPins(mapKey) {
      var pins      = loadPins(mapKey);
      var canvasId  = mapKey==='campus' ? 'campus-map-canvas' : 'emg-map-canvas';
      var layerId   = mapKey==='campus' ? 'campus-pins-layer' : 'emg-pins-layer';
      var listId    = mapKey==='campus' ? 'campus-pin-list'   : 'emg-pin-list';
      var canvas    = el(canvasId);
      var layer     = el(layerId);
      var pinList   = el(listId);
      if (!layer || !canvas) return;

      /* Render on canvas */
      layer.innerHTML = pins.map(function(pin, i){
        var color = PIN_COLORS[pin.type] || '#B80008';
        return '<div class="map-pin" data-pin-idx="'+i+'" style="left:'+pin.x+'%;top:'+pin.y+'%;pointer-events:auto;" title="'+pin.label+'">' +
          makePinSvg(color) +
          '<div style="position:absolute;top:32px;left:50%;transform:translateX(-50%);white-space:nowrap;font-size:11px;font-weight:700;color:#1F2937;background:rgba(255,255,255,.9);padding:2px 5px;border-radius:3px;border:1px solid #E5E7EB;">'+pin.label+'</div>' +
        '</div>';
      }).join('');

      /* Wire pin click to delete */
      layer.querySelectorAll('.map-pin').forEach(function(pinEl){
        pinEl.addEventListener('click', function(e){
          e.stopPropagation();
          var idx = parseInt(pinEl.dataset.pinIdx, 10);
          var newPins = pins.slice();
          newPins.splice(idx, 1);
          savePins(mapKey, newPins);
          renderMapPins(mapKey);
          showToast('Marker removed.', 'success');
        });
      });

      /* Render list */
      if (pinList) {
        pinList.innerHTML = pins.length ? pins.map(function(pin, i){
          var color = PIN_COLORS[pin.type] || '#B80008';
          return '<div class="pin-item">'+
            '<div class="pin-item__dot" style="background:'+color+'"></div>'+
            '<span class="pin-item__label">'+pin.label+'</span>'+
            '<span class="pin-item__coords">'+Math.round(pin.x)+'%, '+Math.round(pin.y)+'%</span>'+
            '<button type="button" class="btn btn-xs" style="background:#FEE2E2;border:1px solid #FECACA;color:#B91C1C;font-size:11px;" data-del-pin="'+i+'">✕</button>'+
          '</div>';
        }).join('') : '<p style="color:var(--color-muted);font-size:var(--text-sm)">No markers added yet. Click on the map to add one.</p>';

        pinList.querySelectorAll('[data-del-pin]').forEach(function(btn){
          btn.addEventListener('click', function(){
            var idx = parseInt(btn.dataset.delPin, 10);
            var newPins = pins.slice(); newPins.splice(idx,1);
            savePins(mapKey, newPins);
            renderMapPins(mapKey);
          });
        });
      }
    }

    function wireMapCanvas(mapKey) {
      var canvasId = mapKey==='campus' ? 'campus-map-canvas' : 'emg-map-canvas';
      var labelId  = mapKey==='campus' ? 'campus-pin-label'  : 'emg-pin-label';
      var typeId   = mapKey==='campus' ? 'campus-pin-type'   : 'emg-pin-type';
      var clearId  = mapKey==='campus' ? 'campus-clear-btn'  : 'emg-clear-btn';
      var canvas   = el(canvasId);
      if (!canvas) return;

      canvas.addEventListener('click', function(e){
        if (e.target.closest('.map-pin')) return;
        var rect   = canvas.getBoundingClientRect();
        var xPct   = ((e.clientX - rect.left) / rect.width)  * 100;
        var yPct   = ((e.clientY - rect.top)  / rect.height) * 100;
        var label  = (el(labelId).value || '').trim() || 'Marker';
        var type   = el(typeId) ? el(typeId).value : 'other';
        var pins   = loadPins(mapKey);
        pins.push({ x: xPct, y: yPct, label: label, type: type });
        savePins(mapKey, pins);
        renderMapPins(mapKey);
        showToast('Marker "' + label + '" added.', 'success');
      });

      el(clearId) && el(clearId).addEventListener('click', function(){
        if (!confirm('Remove all markers from this map?')) return;
        savePins(mapKey, []);
        renderMapPins(mapKey);
        showToast('All markers cleared.', 'success');
      });
    }

    /* Map sub-tabs */
    document.querySelectorAll('.map-editor-tab').forEach(function(tab){
      tab.addEventListener('click', function(){
        document.querySelectorAll('.map-editor-tab').forEach(function(t){ t.classList.remove('is-active'); });
        tab.classList.add('is-active');
        var mapKey = tab.dataset.map;
        el('map-editor-campus').style.display    = mapKey==='campus'    ? '' : 'none';
        el('map-editor-emergency').style.display = mapKey==='emergency' ? '' : 'none';
        renderMapPins(mapKey);
      });
    });

    /* Init map editors when tab opens */
    el('tab-maps').addEventListener('click', function(){
      renderMapPins('campus');
      renderMapPins('emergency');
      wireMapCanvas('campus');
      wireMapCanvas('emergency');
    });

    /* Emergency contacts are managed through the Sprint 5 API. */
    var emergencyContactForm = document.getElementById('admin-emergency-contact-form');
    var emergencyContactList = document.getElementById('admin-emergency-contacts-list');
    var emergencyContactStatus = document.getElementById('admin-emergency-contact-status');
    async function loadEmergencyContactsAdmin() {
      if (!emergencyContactList) return;
      emergencyContactList.textContent = 'Loading contacts…';
      try {
        var response = await fetch('/includes/emergency-handler.php', { credentials: 'same-origin' });
        var result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.error || 'Unable to load contacts.');
        emergencyContactList.replaceChildren();
        result.contacts.forEach(function(contact) {
          var row = document.createElement('div'); row.className = 'pin-item';
          var text = document.createElement('span'); text.className = 'pin-item__label'; text.textContent = contact.name + ' · ' + contact.role + ' · ' + contact.phone;
          var edit = document.createElement('button'); edit.type = 'button'; edit.className = 'btn btn-outline btn-xs'; edit.textContent = 'Edit';
          edit.addEventListener('click', async function() {
            var phone = window.prompt('Update phone number', contact.phone); if (phone === null) return;
            var body = { id: contact.id, name: contact.name, role: contact.role, phone: phone, building_id: contact.building_id, is_active: true };
            var saved = await fetch('/includes/emergency-handler.php', { method:'PUT', credentials:'same-origin', headers:{'Content-Type':'application/json'}, body:JSON.stringify(body) });
            var data = await saved.json(); if (!saved.ok || !data.success) { emergencyContactStatus.textContent = data.error || 'Update failed.'; return; }
            loadEmergencyContactsAdmin();
          });
          var remove = document.createElement('button'); remove.type = 'button'; remove.className = 'btn btn-outline btn-xs'; remove.textContent = 'Deactivate';
          remove.addEventListener('click', async function() {
            if (!confirm('Deactivate this contact?')) return;
            var deleted = await fetch('/includes/emergency-handler.php?id=' + encodeURIComponent(contact.id), { method:'DELETE', credentials:'same-origin' });
            var data = await deleted.json(); if (!deleted.ok || !data.success) { emergencyContactStatus.textContent = data.error || 'Deactivate failed.'; return; }
            loadEmergencyContactsAdmin();
          });
          row.append(text, edit, remove); emergencyContactList.appendChild(row);
        });
        if (!result.contacts.length) emergencyContactList.textContent = 'No active emergency contacts.';
      } catch (error) { emergencyContactList.textContent = error.message; }
    }
    if (emergencyContactForm) emergencyContactForm.addEventListener('submit', async function(event) {
      event.preventDefault(); emergencyContactStatus.textContent = 'Saving…';
      var formData = new FormData(emergencyContactForm);
      try {
        var response = await fetch('/includes/emergency-handler.php', { method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/json'}, body:JSON.stringify({name:formData.get('name'),role:formData.get('role'),phone:formData.get('phone')}) });
        var result = await response.json(); if (!response.ok || !result.success) throw new Error(result.error || 'Save failed.');
        emergencyContactForm.reset(); emergencyContactStatus.textContent = 'Saved.'; loadEmergencyContactsAdmin();
      } catch (error) { emergencyContactStatus.textContent = error.message; }
    });
    var mapsTabButton = document.getElementById('tab-maps');
    if (mapsTabButton) mapsTabButton.addEventListener('click', loadEmergencyContactsAdmin);
    loadEmergencyContactsAdmin();

    /* ── TEAM TAB ── */
    function renderAdminTeam() {
      var techs=_maintState.team||[], tasks=_maintState.tasks||[], grid=el('admin-team-grid');
      if(!grid)return;
      grid.innerHTML=techs.map(function(tech){
        var myTasks=tasks.filter(function(t){return Number(t.assignedTo)===Number(tech.id);});
        var resolved=myTasks.filter(function(t){return t.status==='resolved';}).length;
        var pct=myTasks.length?Math.round((resolved/myTasks.length)*100):0;
        var ini=(tech.name||'?').trim().split(/\s+/).map(function(w){return w[0];}).slice(0,2).join('').toUpperCase();
        return '<div class="manager-staff-card">'+
          '<div class="manager-staff-card__top">'+
            '<div class="team-card__avatar" style="width:44px;height:44px;font-size:var(--text-md);">'+escHtml(ini)+'</div>'+
            '<div style="flex:1"><div class="team-card__name">'+escHtml(tech.name)+'</div><div class="team-card__role">'+escHtml(tech.role)+' · '+availChip(tech.availability)+'</div></div>'+
            '<a href="manager-dashboard.php?tech='+encodeURIComponent(tech.id)+'" class="btn btn-sm btn-outline" style="text-decoration:none">View Tasks</a>'+
          '</div>'+
          '<div class="manager-staff-card__stats">'+
            '<div class="msc-stat"><span class="msc-stat__num">'+myTasks.filter(function(t){return t.status==='pending';}).length+'</span><span class="msc-stat__label">Pending</span></div>'+
            '<div class="msc-stat"><span class="msc-stat__num">'+myTasks.filter(function(t){return t.status==='in_progress';}).length+'</span><span class="msc-stat__label">Active</span></div>'+
            '<div class="msc-stat"><span class="msc-stat__num" style="color:var(--color-maint-resolved)">'+resolved+'</span><span class="msc-stat__label">Resolved</span></div>'+
            '<div class="msc-stat"><span class="msc-stat__num">'+myTasks.length+'</span><span class="msc-stat__label">Total</span></div>'+
          '</div>'+
          '<div class="manager-staff-card__progress">'+
            '<div style="display:flex;justify-content:space-between;font-size:var(--text-xs);color:var(--color-muted);margin-block-end:5px;"><span>Completion rate</span><span>'+pct+'%</span></div>'+
            '<div class="progress-bar-track"><div class="progress-bar-fill" style="width:'+pct+'%"></div></div>'+
          '</div>'+
        '</div>';
      }).join('');
    }
    el('tab-team').addEventListener('click', function () { fetchMaintState().then(renderAdminTeam); });

    /* ── REQUESTS TAB ── */
    function renderAdminRequests() {
      var requests=_maintState.requests||[], list=el('admin-requests-list'), badge=el('admin-req-badge');
      var pending=requests.filter(function(r){return r.status==='pending';});
      if(badge){if(pending.length){badge.style.display='inline-flex';badge.textContent=pending.length;}else badge.style.display='none';}
      if(!list)return;
      if(!requests.length){list.innerHTML='<div class="empty-state" style="padding-block:var(--space-8)"><p class="empty-state__title">No requests submitted</p></div>';return;}
      var typeLabels={parts:'Parts',reassign:'Reassign',extension:'Extension',resources:'Resources',clarification:'Clarification',other:'Other'};
      var statusColors={pending:'var(--color-maint-pending)',approved:'var(--color-maint-resolved)',noted:'var(--color-maint-resolved)',rejected:'var(--color-priority-emergency)'};
      list.innerHTML='<div style="display:flex;flex-direction:column;gap:var(--space-3);">'+
        requests.map(function(req){
          var taskTitle=req.taskId?(req.taskId+(req.taskTitle?' – '+req.taskTitle:'')):'';
          return '<div class="request-card">'+
            '<div class="request-card__header">'+
              '<div style="display:flex;align-items:center;gap:var(--space-3);">'+
                '<div class="request-card__avatar">'+escHtml((req.staffName||'?').trim().split(/\s+/).map(function(w){return w[0];}).slice(0,2).join('').toUpperCase())+'</div>'+
                '<div><div class="request-card__name">'+escHtml(req.staffName||'Staff')+'</div><div class="request-card__type">'+escHtml(typeLabels[req.type]||req.type)+(taskTitle?' · '+escHtml(taskTitle):'')+'</div></div>'+
              '</div>'+
              '<div style="display:flex;align-items:center;gap:var(--space-2);">'+
                '<span style="font-size:var(--text-xs);font-weight:700;padding:3px 8px;border-radius:var(--radius-sm);background:'+(statusColors[req.status]||'gray')+'22;color:'+(statusColors[req.status]||'gray')+';text-transform:uppercase">'+escHtml(req.status)+'</span>'+
                '<span style="font-size:var(--text-xs);color:var(--color-muted)">'+escHtml(fmtDate(req.createdAt))+'</span>'+
              '</div>'+
            '</div>'+
            '<div class="request-card__message">'+escHtml(req.message)+'</div>'+
            (req.managerNote?'<div class="request-card__reply"><strong>Manager reply:</strong> '+escHtml(req.managerNote)+'</div>':'')+
          '</div>';
        }).join('')+
      '</div>';
    }
    el('tab-requests').addEventListener('click', function () { fetchMaintState().then(renderAdminRequests); });

    /* ── ACTIVITY LOG ── */
    function renderAdminActivity() {
      var allEntries=_maintState.activity||[], timeline=el('admin-activity-timeline');
      if(!timeline)return;
      if(!allEntries.length){timeline.innerHTML='<p style="color:var(--color-muted);font-size:var(--text-sm)">No activity recorded yet.</p>';return;}
      var DOT='<svg width="12" height="12" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="6" cy="6" r="4"/></svg>';
      var CHK='<svg width="12" height="12" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="2,6 5,9 10,3"/></svg>';
      timeline.innerHTML=allEntries.slice(0,60).map(function(entry,idx){
        return '<div class="maint-timeline-item">'+
          '<div class="maint-timeline-dot">'+(idx===0?CHK:DOT)+'</div>'+
          '<div class="maint-timeline-content">'+
            '<div class="maint-timeline-action">'+escHtml(entry.action)+' <a href="task-details.php?id='+encodeURIComponent(entry.taskId)+'" style="font-size:var(--text-xs);color:var(--color-muted);font-family:monospace;text-decoration:none;">'+escHtml(entry.taskId)+'</a></div>'+
            (entry.note?'<div class="maint-timeline-note">'+escHtml(entry.note)+'</div>':'')+
            '<div class="maint-timeline-meta"><span>'+escHtml(entry.actor)+'</span><span>·</span><span>'+escHtml(fmtDateTime(entry.ts))+'</span></div>'+
          '</div>'+
        '</div>';
      }).join('');
    }
    el('tab-activity').addEventListener('click', function () { fetchMaintState().then(renderAdminActivity); });

    /* ── RESET DATA ── */
    el('reset-data-btn') && el('reset-data-btn').addEventListener('click', function(){
      if(!confirm('⚠️ This will reset ALL maintenance data back to defaults. Are you sure?'))return;
      localStorage.removeItem('campusone_maint_tasks');
      localStorage.removeItem('campusone_maint_techs');
      localStorage.removeItem('campusone_change_requests');
      showToast('All data reset to defaults.','success');
      setTimeout(function(){window.location.reload();},1000);
    });

  })();
  </script>
<script src="../public/js/back-button.js"></script>
<script src="../public/js/nav-switcher.js"></script>
</body>
</html>
