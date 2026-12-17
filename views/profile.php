<?php
require_once __DIR__ . '/../middleware/auth.php';
$currentUser = requireAuth();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Profile - CampusOne</title>
  <meta name="description" content="View and update your CampusOne profile.">
  <meta name="robots" content="noindex">
  <meta name="theme-color" content="#B80008">
  <link rel="icon" type="image/svg+xml" href="../public/favicon.svg">
  <link rel="icon" type="image/x-icon" href="../public/favicon.ico">
  <link rel="stylesheet" href="../public/css/style.css">
  <link rel="stylesheet" href="../public/css/profile.css">

<script>var CURRENT_USER = <?php echo json_encode($currentUser); ?>;</script>
<?php echo renderDynamicMenuScript($currentUser); ?>
</head>
<body>
  <a class="skip-link" href="#main">Skip to content</a>

  <!-- ===== HEADER (same as home.php) ===== -->
  <header class="app-header" id="app-header">
    <div class="container">
      <a href="home.php" class="app-header__logo" aria-label="Go to CampusOne home">
        <img src="../public/images/logo.png" alt="Misr International University logo" width="36" height="36">
        <div class="app-header__logo-text">
          <span class="app-header__logo-abbr">MIU</span>
          <span class="app-header__logo-sub">Misr International University</span>
        </div>
        <span class="app-header__logo-divider" aria-hidden="true"></span>
        <span class="app-header__logo-brand">CampusOne</span>
      </a>

      <nav class="app-nav" id="app-nav" data-ssr-menu="1" aria-label="Main navigation">
        <?php echo renderDynamicHeaderNav($currentUser); ?>
      </nav>

      <div class="app-header__actions">
        <div class="dropdown" id="notif-dropdown">
          <button type="button" class="dropdown__trigger" id="notif-trigger"
                  aria-haspopup="true" aria-expanded="false" aria-controls="notif-panel" aria-label="Notifications">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M9 2a5 5 0 0 1 5 5v3l1.5 2.5H2.5L4 10V7a5 5 0 0 1 5-5z"/><path d="M7 15a2 2 0 0 0 4 0"/>
            </svg>
          </button>
          <div class="dropdown__panel" id="notif-panel" role="menu">
            <div class="dropdown__header">Notifications</div>
            <div class="dropdown__empty">No new notifications</div>
          </div>
        </div>

        <div class="dropdown" id="profile-dropdown">
          <button type="button" class="dropdown__trigger profile-trigger" id="profile-trigger"
                  aria-haspopup="true" aria-expanded="false" aria-controls="profile-panel" aria-label="Account menu">
            <span class="profile-trigger__avatar" aria-hidden="true">
              <span class="avatar-initials" id="nav-initials">?</span>
            </span>
            <span class="profile-trigger__name" id="nav-user-name"></span>
            <svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 5l4 4 4-4"/></svg>
          </button>
          <div class="dropdown__panel" id="profile-panel" role="menu">
            <div class="dropdown__header" id="nav-user-email"></div>
            <a href="profile.php" class="dropdown__item" aria-current="page" role="menuitem" id="nav-profile-link">
              <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="6" r="3"/><path d="M2 14c0-3.3 2.7-6 6-6s6 2.7 6 6"/></svg>
              Profile
            </a>
            <a href="my-reports.php" class="dropdown__item" role="menuitem" id="nav-reports-link">
              <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="2" width="10" height="12" rx="1"/><line x1="6" y1="5" x2="10" y2="5"/><line x1="6" y1="8" x2="10" y2="8"/><line x1="6" y1="11" x2="8" y2="11"/>
              </svg>
              My Reports
            </a>
            <div class="dropdown__divider" role="separator"></div>
            <button type="button" class="dropdown__item dropdown__item--danger" id="logout-btn" role="menuitem">
              <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 3H3a1 1 0 0 0-1 1v8a1 1 0 0 0 1 1h4"/><polyline points="11,11 14,8 11,5"/><line x1="7" y1="8" x2="14" y2="8"/></svg>
              Log out
            </button>
          </div>
        </div>

        <button type="button" class="app-menu-toggle" id="app-menu-toggle" aria-label="Open navigation menu" aria-expanded="false" aria-controls="app-nav">
          <svg width="22" height="22" viewBox="0 0 22 22" fill="none" aria-hidden="true">
            <line x1="3" y1="6"  x2="19" y2="6"  stroke="currentColor" stroke-width="1.75" stroke-linecap="round"/>
            <line x1="3" y1="11" x2="19" y2="11" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"/>
            <line x1="3" y1="16" x2="19" y2="16" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"/>
          </svg>
        </button>
      </div>
    </div>

    <a href="emergency.php" class="emergency-btn" id="emergency-btn" aria-label="Emergency map">
      <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M8 1.5L1 14.5h14L8 1.5z"/><line x1="8" y1="7" x2="8" y2="10"/><circle cx="8" cy="12" r=".6" fill="currentColor" stroke="none"/>
      </svg>
      <span class="emergency-label">Emergency</span>
    </a>
  </header>

  <!-- ===== MAIN ===== -->
  <main id="main">
    <div class="profile-page">
      <div class="container">
        <h1 class="visually-hidden">Your profile</h1>
        <div class="profile-grid">

          <!-- Left: avatar card -->
          <aside>
            <div class="avatar-card" id="avatar-card">
              <div class="avatar-wrapper">
                <div class="avatar-img" id="avatar-circle" style="width:96px;height:96px;border-radius:50%;background:var(--color-primary-tint);border:3px solid var(--color-border);display:flex;align-items:center;justify-content:center;">
                  <span id="avatar-big-initials" style="font-size:2rem;font-weight:800;color:var(--color-primary);">?</span>
                </div>
                <label for="avatar-file-input" class="avatar-upload-label" aria-label="Change profile photo">
                  <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M2 5h2l1.2-2h5.6L12 5h2v8H2z"/><circle cx="8" cy="9" r="2.5"/>
                  </svg>
                </label>
                <input id="avatar-file-input" class="visually-hidden" type="file" accept="image/*" aria-label="Choose a profile photo">
              </div>
              <button type="button" id="avatar-remove-btn" class="btn btn-outline btn-sm" hidden>Remove photo</button>
              <span id="avatar-error" class="avatar-upload-status" role="status" aria-live="polite"></span>
              <p id="avatar-name" class="avatar-name"></p>
              <span id="avatar-role-badge" class="avatar-role"></span>
              <p id="avatar-email" class="avatar-email"></p>
            </div>
          </aside>

          <!-- Right: details -->
          <div class="profile-details">

            <!-- Account information -->
            <section class="profile-section" aria-labelledby="info-heading">
              <div class="profile-section__header">
                <h2 id="info-heading" class="profile-section__title">Account information</h2>
              </div>
              <div class="profile-section__body">
                <dl>
                  <div class="info-row">
                    <dt class="info-row__label">Full name</dt>
                    <dd id="profile-name" class="info-row__value">—</dd>
                  </div>
                  <div class="info-row">
                    <dt class="info-row__label">Email</dt>
                    <dd id="profile-email" class="info-row__value">—</dd>
                  </div>
                  <div class="info-row">
                    <dt class="info-row__label">Student ID</dt>
                    <dd id="profile-id" class="info-row__value">—</dd>
                  </div>
                  <div class="info-row">
                    <dt class="info-row__label">Faculty</dt>
                    <dd id="profile-faculty" class="info-row__value">—</dd>
                  </div>
                  <div class="info-row">
                    <dt class="info-row__label">Role</dt>
                    <dd id="profile-role" class="info-row__value">—</dd>
                  </div>
                </dl>
              </div>
            </section>

            <!-- Change password -->
            <section class="profile-section" aria-labelledby="password-heading">
              <div class="profile-section__header">
                <h2 id="password-heading" class="profile-section__title">Change password</h2>
              </div>
              <div class="profile-section__body">
                <div id="cp-success" class="alert alert-success" role="status">Password updated successfully.</div>
                <div id="cp-error"   class="alert alert-error"   role="alert"></div>
                <form id="change-password-form" class="profile-form" novalidate>
                  <div class="form-group">
                    <label for="cp-current" class="form-label">Current password <span class="required-mark" aria-hidden="true">*</span></label>
                    <input type="password" id="cp-current" class="form-input" autocomplete="current-password" required>
                    <span id="cp-current-error" class="form-error" role="alert"></span>
                    <div style="margin-top:6px;">
                      <button type="button" id="cp-forgot-toggle" style="background:none;border:none;padding:0;color:var(--color-primary);font-size:13px;font-weight:600;cursor:pointer;text-decoration:underline;">
                        Forgot current password? Reset via email code
                      </button>
                    </div>
                  </div>
                  <div class="form-group">
                    <label for="cp-new" class="form-label">New password <span class="required-mark" aria-hidden="true">*</span></label>
                    <input type="password" id="cp-new" class="form-input" autocomplete="new-password" required>
                    <span id="cp-new-error" class="form-error" role="alert"></span>
                  </div>
                  <div class="form-group">
                    <label for="cp-confirm" class="form-label">Confirm new password <span class="required-mark" aria-hidden="true">*</span></label>
                    <input type="password" id="cp-confirm" class="form-input" autocomplete="new-password" required>
                    <span id="cp-confirm-error" class="form-error" role="alert"></span>
                  </div>
                  <button type="submit" id="cp-submit" class="btn btn-primary">Update password</button>
                </form>

                <!-- Inline Forgot Current Password (OTP Reset) -->
                <div id="cp-forgot-panel" hidden>
                  <div id="cp-forgot-error" class="alert alert-error" role="alert"></div>
                  <div id="cp-forgot-info"  class="alert alert-success" role="status"></div>

                  <div id="cp-forgot-step1" class="profile-form">
                    <p style="font-size:var(--text-sm);color:var(--color-muted);margin:0;">
                      Send a 6-digit verification code to <strong id="cp-forgot-email-display"></strong> to reset your password without your current one.
                    </p>
                    <div style="display:flex;flex-wrap:wrap;gap:var(--space-2);align-items:center;">
                      <button type="button" id="cp-send-otp-btn" class="btn btn-primary">Send reset code</button>
                      <button type="button" id="cp-cancel-forgot-1" class="btn btn-outline">Back</button>
                    </div>
                  </div>

                  <form id="cp-forgot-reset-form" class="profile-form" hidden novalidate>
                    <div class="form-group">
                      <label for="cp-reset-otp" class="form-label">6-digit reset code <span class="required-mark" aria-hidden="true">*</span></label>
                      <input type="text" id="cp-reset-otp" class="form-input" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" autocomplete="one-time-code" placeholder="Enter 6-digit code from your email" required>
                      <span id="cp-reset-otp-error" class="form-error" role="alert"></span>
                    </div>
                    <div class="form-group">
                      <label for="cp-reset-new" class="form-label">New password <span class="required-mark" aria-hidden="true">*</span></label>
                      <input type="password" id="cp-reset-new" class="form-input" autocomplete="new-password" required>
                      <span id="cp-reset-new-error" class="form-error" role="alert"></span>
                    </div>
                    <div class="form-group">
                      <label for="cp-reset-confirm" class="form-label">Confirm new password <span class="required-mark" aria-hidden="true">*</span></label>
                      <input type="password" id="cp-reset-confirm" class="form-input" autocomplete="new-password" required>
                      <span id="cp-reset-confirm-error" class="form-error" role="alert"></span>
                    </div>
                    <div style="display:flex;flex-wrap:wrap;gap:var(--space-2);">
                      <button type="submit" id="cp-reset-submit" class="btn btn-primary">Set new password</button>
                      <button type="button" id="cp-cancel-forgot-2" class="btn btn-outline">Cancel</button>
                    </div>
                  </form>
                </div>
              </div>
            </section>

            <!-- Notification settings -->
            <section class="profile-section" aria-labelledby="notif-heading">
              <div class="profile-section__header">
                <h2 id="notif-heading" class="profile-section__title">Notification settings</h2>
              </div>
              <div class="profile-section__body">
                <div id="notif-status" class="alert alert-success" role="status"></div>
                <div class="toggle-group">
                  <div class="toggle-item">
                    <div class="toggle-label">
                      <span class="toggle-label__name">Maintenance updates</span>
                      <span class="toggle-label__desc">Get notified when your maintenance report changes status.</span>
                    </div>
                    <label class="toggle-switch">
                      <input type="checkbox" id="notif-maintenance" checked aria-label="Maintenance updates notifications">
                      <span class="toggle-switch__track" aria-hidden="true"></span>
                    </label>
                  </div>
                  <div class="toggle-item">
                    <div class="toggle-label">
                      <span class="toggle-label__name">Lost &amp; Found matches</span>
                      <span class="toggle-label__desc">Get notified when a match is found for your lost item report.</span>
                    </div>
                    <label class="toggle-switch">
                      <input type="checkbox" id="notif-lost-found" checked aria-label="Lost and Found match notifications">
                      <span class="toggle-switch__track" aria-hidden="true"></span>
                    </label>
                  </div>
                  <div class="toggle-item">
                    <div class="toggle-label">
                      <span class="toggle-label__name">Campus announcements</span>
                      <span class="toggle-label__desc">Receive important notices from the university.</span>
                    </div>
                    <label class="toggle-switch">
                      <input type="checkbox" id="notif-announcements" aria-label="Campus announcement notifications">
                      <span class="toggle-switch__track" aria-hidden="true"></span>
                    </label>
                  </div>
                </div>
              </div>
            </section>

            <!-- Log out -->
            <div class="danger-zone">
              <button type="button" class="btn btn-outline" id="logout-page-btn">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 14H3a1 1 0 0 1-1-1V3a1 1 0 0 1 1-1h3"/><polyline points="11,11 14,8 11,5"/><line x1="14" y1="8" x2="6" y2="8"/></svg>
                Log out
              </button>
            </div>
          </div>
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
      <nav class="app-footer__links" data-ssr-menu="1" aria-label="Footer navigation">
        <?php echo renderDynamicFooterNav($currentUser); ?>
      </nav>
      <span class="app-footer__copy">© 2026 Misr International University</span>
    </div>
  </footer>

  <script src="../public/js/avatar.js" defer></script>
  <script>
    (function () {
      // ── Read session ───────────────────────────────────────────────────
      var session = window.CURRENT_USER || null;
      if (!session) { window.location.replace('login.php'); return; }

      var el = function (id) { return document.getElementById(id); };
      function getInitials(name) {
        return (name || '?').trim().split(/\s+/).map(function (w) { return w[0]; }).slice(0, 2).join('').toUpperCase();
      }
      function applyUserDisplay(user) {
        var ini = getInitials(user.name);
        if (el('nav-initials'))        el('nav-initials').textContent        = ini;
        if (el('nav-user-name'))       el('nav-user-name').textContent       = user.name      || '';
        if (el('nav-user-email'))      el('nav-user-email').textContent      = user.email     || '';
        if (el('avatar-big-initials')) el('avatar-big-initials').textContent = ini;
        if (el('avatar-name'))         el('avatar-name').textContent         = user.name      || '';
        if (el('avatar-email'))        el('avatar-email').textContent        = user.email     || '';
        if (el('avatar-role-badge'))   el('avatar-role-badge').textContent   = user.role      || '';
        if (el('profile-name'))        el('profile-name').textContent        = user.name      || '—';
        if (el('profile-email'))       el('profile-email').textContent       = user.email     || '—';
        if (el('profile-id'))          el('profile-id').textContent          = user.studentId || '—';
        if (el('profile-faculty'))     el('profile-faculty').textContent     = user.faculty   || '—';
        if (el('profile-role'))        el('profile-role').textContent        = user.role      || '—';
        if (window.CampusOneAvatar && typeof window.CampusOneAvatar.render === 'function') {
          window.CampusOneAvatar.render(user);
        }
      }

      // ── Initial nav/profile display ────────────────────────────────────
      applyUserDisplay(session);

      // ── Role-aware header ───────────────────────────────────────────────
      var STAFF_ROLES = ['supervisor', 'staff', 'admin', 'technician', 'manager', 'lost-found-staff', 'lost-found-manager'];
      var isStaff = STAFF_ROLES.indexOf(session.role) !== -1;

      if (window.CURRENT_MENU && window.CURRENT_MENU.homeUrl) {
        var logoEl = document.querySelector('.app-header__logo');
        if (logoEl) logoEl.href = window.CURRENT_MENU.homeUrl;
      }

      if (isStaff) {
        // Nav links are rendered dynamically from PostgreSQL via renderDynamicHeaderNav().
        // Dropdown: replace "My Reports" with role dashboard
        var reportsLink = el('nav-reports-link');
        if (reportsLink) {
          reportsLink.href = (window.CURRENT_MENU && window.CURRENT_MENU.homeUrl) ? window.CURRENT_MENU.homeUrl : 'manager-dashboard.php';
          reportsLink.querySelector('svg').outerHTML = '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="1" y="1" width="6" height="6" rx="1"/><rect x="9" y="1" width="6" height="6" rx="1"/><rect x="1" y="9" width="6" height="6" rx="1"/><rect x="9" y="9" width="6" height="6" rx="1"/></svg>';
          reportsLink.childNodes[reportsLink.childNodes.length - 1].textContent = ' Dashboard';
        }

        // Hide emergency button (not relevant for staff)
        var emergencyBtn = el('emergency-btn');
        if (emergencyBtn) emergencyBtn.style.display = 'none';
      }

      // ── Shared field validation helpers ────────────────────────────────
      function showFieldError(fieldId, message) {
        var field = el(fieldId);
        var error = el(fieldId + '-error');
        if (field) { field.classList.add('is-error'); field.setAttribute('aria-invalid', 'true'); }
        if (error) { error.textContent = message; error.classList.add('is-visible'); }
      }

      function clearFieldError(fieldId) {
        var field = el(fieldId);
        var error = el(fieldId + '-error');
        if (field) { field.classList.remove('is-error'); field.removeAttribute('aria-invalid'); }
        if (error) { error.textContent = ''; error.classList.remove('is-visible'); }
      }

      // ── Dropdowns ──────────────────────────────────────────────────────
      function initDropdown(triggerId, panelId) {
        var trigger = el(triggerId), panel = el(panelId);
        if (!trigger || !panel) return;
        trigger.addEventListener('click', function (e) {
          e.stopPropagation();
          var open = panel.classList.toggle('is-open');
          trigger.setAttribute('aria-expanded', String(open));
          ['notif-panel','profile-panel'].forEach(function (pid) {
            if (pid !== panelId) { var p = el(pid); if (p) p.classList.remove('is-open'); }
          });
        });
      }
      initDropdown('notif-trigger', 'notif-panel');
      initDropdown('profile-trigger', 'profile-panel');

      document.addEventListener('click', function () {
        ['notif-panel','profile-panel'].forEach(function (pid) { var p = el(pid); if (p) p.classList.remove('is-open'); });
        ['notif-trigger','profile-trigger'].forEach(function (tid) { var t = el(tid); if (t) t.setAttribute('aria-expanded','false'); });
      });

      // ── Logout ─────────────────────────────────────────────────────────
      function doLogout() { fetch('/includes/logout-handler.php', { method: 'POST' }).then(function() { window.location.replace('/views/login.php'); }).catch(function() { window.location.replace('/views/login.php'); }); }
      if (el('logout-btn'))      el('logout-btn').addEventListener('click', doLogout);
      if (el('logout-page-btn')) el('logout-page-btn').addEventListener('click', doLogout);

      // ── Mobile hamburger ───────────────────────────────────────────────
      var toggle = el('app-menu-toggle'), nav = el('app-nav');
      if (toggle && nav) {
        toggle.addEventListener('click', function () {
          var open = nav.classList.toggle('is-open');
          toggle.setAttribute('aria-expanded', String(open));
        });
      }

      // ── Change password form ───────────────────────────────────────────
      var cpForm = el('change-password-form');
      if (cpForm) {
        function checkSameAsCurrent() {
          var cur = el('cp-current').value;
          var nw  = el('cp-new').value;
          if (cur && nw && nw === cur) {
            showFieldError('cp-new', 'New password cannot be the same as your current password.');
            return true;
          }
          clearFieldError('cp-new');
          return false;
        }
        el('cp-new').addEventListener('input', checkSameAsCurrent);
        el('cp-current').addEventListener('input', function () {
          clearFieldError('cp-current');
          if (el('cp-new').value) checkSameAsCurrent();
        });

        cpForm.addEventListener('submit', function (e) {
          e.preventDefault();
          var current = el('cp-current').value;
          var newPw   = el('cp-new').value;
          var confirm = el('cp-confirm').value;
          var errEl   = el('cp-error');
          var okEl    = el('cp-success');
          var submitBtn = el('cp-submit');
          ['cp-current', 'cp-new', 'cp-confirm'].forEach(clearFieldError);
          errEl.textContent = '';
          errEl.classList.remove('is-visible');
          okEl.classList.remove('is-visible');

          var hasError = false;
          if (!current) { showFieldError('cp-current', 'Enter your current password.'); hasError = true; }
          if (!newPw) { showFieldError('cp-new', 'Enter a new password.'); hasError = true; }
          else if (newPw.length < 8) { showFieldError('cp-new', 'New password must be at least 8 characters.'); hasError = true; }
          else if (current && newPw === current) { showFieldError('cp-new', 'New password cannot be the same as your current password.'); hasError = true; }
          if (!confirm) { showFieldError('cp-confirm', 'Confirm your new password.'); hasError = true; }
          else if (newPw && newPw !== confirm) { showFieldError('cp-confirm', 'New passwords do not match.'); hasError = true; }
          if (hasError) return;

          submitBtn.disabled = true;
          submitBtn.textContent = 'Updating\u2026';

          var formData = new FormData();
          formData.append('currentPassword', current);
          formData.append('newPassword', newPw);
          formData.append('confirmPassword', confirm);

          fetch('/includes/change-password-handler.php', {
            method: 'POST',
            body: formData
          })
          .then(function (res) { return res.json(); })
          .then(function (data) {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Update password';
            if (data.success) {
              okEl.textContent = 'Password updated successfully.';
              okEl.classList.add('is-visible');
              cpForm.reset();
            } else if (data.errors) {
              if (data.errors.currentPassword) showFieldError('cp-current', data.errors.currentPassword);
              if (data.errors.newPassword) showFieldError('cp-new', data.errors.newPassword);
              if (data.errors.confirmPassword) showFieldError('cp-confirm', data.errors.confirmPassword);
            } else {
              errEl.textContent = data.error || 'Could not update password. Please try again.';
              errEl.classList.add('is-visible');
            }
          })
          .catch(function () {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Update password';
            errEl.textContent = 'A network error occurred. Please try again.';
            errEl.classList.add('is-visible');
          });
        });

        // ── Inline Forgot Current Password (OTP Reset) ───────────────────
        var forgotToggle  = el('cp-forgot-toggle');
        var forgotPanel   = el('cp-forgot-panel');
        var forgotStep1   = el('cp-forgot-step1');
        var forgotForm2   = el('cp-forgot-reset-form');
        var forgotErr     = el('cp-forgot-error');
        var forgotInfo    = el('cp-forgot-info');
        var sendOtpBtn    = el('cp-send-otp-btn');
        var cancelBtn1    = el('cp-cancel-forgot-1');
        var cancelBtn2    = el('cp-cancel-forgot-2');

        if (el('cp-forgot-email-display')) {
          el('cp-forgot-email-display').textContent = session.email || '';
        }

        function closeForgotPanel() {
          if (forgotPanel) forgotPanel.hidden = true;
          if (forgotStep1) forgotStep1.hidden = false;
          if (forgotForm2) { forgotForm2.hidden = true; forgotForm2.reset(); }
          if (forgotErr) { forgotErr.textContent = ''; forgotErr.classList.remove('is-visible'); }
          if (forgotInfo) { forgotInfo.textContent = ''; forgotInfo.classList.remove('is-visible'); }
          ['cp-reset-otp', 'cp-reset-new', 'cp-reset-confirm'].forEach(clearFieldError);
          cpForm.hidden = false;
        }

        if (forgotToggle && forgotPanel) {
          forgotToggle.addEventListener('click', function () {
            el('cp-success').classList.remove('is-visible');
            el('cp-error').textContent = '';
            el('cp-error').classList.remove('is-visible');
            cpForm.hidden = true;
            forgotPanel.hidden = false;
          });
        }
        if (cancelBtn1) cancelBtn1.addEventListener('click', closeForgotPanel);
        if (cancelBtn2) cancelBtn2.addEventListener('click', closeForgotPanel);

        if (sendOtpBtn) {
          sendOtpBtn.addEventListener('click', function () {
            if (forgotErr) { forgotErr.textContent = ''; forgotErr.classList.remove('is-visible'); }
            if (forgotInfo) { forgotInfo.textContent = ''; forgotInfo.classList.remove('is-visible'); }
            sendOtpBtn.disabled = true;
            sendOtpBtn.textContent = 'Sending code\u2026';

            var fd = new FormData();
            fd.append('email', session.email || '');

            fetch('/includes/forgot-password-handler.php', {
              method: 'POST',
              body: fd
            })
            .then(function (res) { return res.json(); })
            .then(function (data) {
              sendOtpBtn.disabled = false;
              sendOtpBtn.textContent = 'Send reset code';
              if (data.success) {
                forgotStep1.hidden = true;
                forgotForm2.hidden = false;
                forgotInfo.textContent = 'Verification code sent to ' + (session.email || 'your email') + '. Check your inbox.';
                forgotInfo.classList.add('is-visible');
              } else {
                forgotErr.textContent = data.error || 'Could not send reset code. Please try again.';
                forgotErr.classList.add('is-visible');
              }
            })
            .catch(function () {
              sendOtpBtn.disabled = false;
              sendOtpBtn.textContent = 'Send reset code';
              forgotErr.textContent = 'A network error occurred. Please try again.';
              forgotErr.classList.add('is-visible');
            });
          });
        }

        if (forgotForm2) {
          forgotForm2.addEventListener('submit', function (e) {
            e.preventDefault();
            if (forgotErr) { forgotErr.textContent = ''; forgotErr.classList.remove('is-visible'); }
            ['cp-reset-otp', 'cp-reset-new', 'cp-reset-confirm'].forEach(clearFieldError);

            var otp       = (el('cp-reset-otp').value || '').trim();
            var newPw     = el('cp-reset-new').value;
            var confirmPw = el('cp-reset-confirm').value;
            var submitBtn = el('cp-reset-submit');
            var bad       = false;

            if (!otp || !/^\d{6}$/.test(otp)) {
              showFieldError('cp-reset-otp', 'Enter the 6-digit code sent to your email.');
              bad = true;
            }
            if (!newPw || newPw.length < 8) {
              showFieldError('cp-reset-new', 'Password must be at least 8 characters.');
              bad = true;
            }
            if (!confirmPw) {
              showFieldError('cp-reset-confirm', 'Confirm your new password.');
              bad = true;
            } else if (newPw !== confirmPw) {
              showFieldError('cp-reset-confirm', 'Passwords do not match.');
              bad = true;
            }
            if (bad) return;

            submitBtn.disabled = true;
            submitBtn.textContent = 'Resetting\u2026';

            var fd = new FormData();
            fd.append('otp', otp);
            fd.append('newPassword', newPw);
            fd.append('confirmPassword', confirmPw);

            fetch('/includes/reset-password-handler.php', {
              method: 'POST',
              body: fd
            })
            .then(function (res) { return res.json(); })
            .then(function (data) {
              submitBtn.disabled = false;
              submitBtn.textContent = 'Set new password';
              if (data.success) {
                closeForgotPanel();
                el('cp-success').textContent = 'Password updated successfully via email code.';
                el('cp-success').classList.add('is-visible');
              } else if (data.errors) {
                if (data.errors.otp) showFieldError('cp-reset-otp', data.errors.otp);
                if (data.errors.newPassword) showFieldError('cp-reset-new', data.errors.newPassword);
                if (data.errors.confirmPassword) showFieldError('cp-reset-confirm', data.errors.confirmPassword);
              } else {
                forgotErr.textContent = data.error || 'Could not reset password. Please try again.';
                forgotErr.classList.add('is-visible');
              }
            })
            .catch(function () {
              submitBtn.disabled = false;
              submitBtn.textContent = 'Set new password';
              forgotErr.textContent = 'A network error occurred. Please try again.';
              forgotErr.classList.add('is-visible');
            });
          });
        }
      }

      // ── Notification settings ──────────────────────────────────────────
      var notifInputs = [
        { el: el('notif-maintenance'),   key: 'maintenance',   def: true  },
        { el: el('notif-lost-found'),    key: 'lostFound',     def: true  },
        { el: el('notif-announcements'), key: 'announcements', def: false },
      ];
      var notifStatus = el('notif-status');
      var prefs = session.notifPrefs || {};

      function showNotifStatus(msg, isError) {
        if (!notifStatus) return;
        notifStatus.textContent = msg;
        notifStatus.classList.toggle('alert-error', Boolean(isError));
        notifStatus.classList.toggle('alert-success', !isError);
        notifStatus.classList.add('is-visible');
      }

      notifInputs.forEach(function (item) {
        if (!item.el) return;
        item.el.checked = (item.key in prefs) ? Boolean(prefs[item.key]) : item.def;

        item.el.addEventListener('change', function () {
          var changedInput = item.el;
          var prevChecked = !changedInput.checked;
          var formData = new FormData();
          formData.append('action', 'update_notifications');
          notifInputs.forEach(function (entry) {
            if (entry.el) formData.append(entry.key, entry.el.checked ? '1' : '0');
          });

          fetch('/includes/profile-handler.php', {
            method: 'POST',
            body: formData
          })
          .then(function (res) { return res.json(); })
          .then(function (data) {
            if (data.success) {
              if (data.user) {
                session = data.user;
                window.CURRENT_USER = data.user;
              } else if (data.notifPrefs) {
                session.notifPrefs = data.notifPrefs;
              }
              showNotifStatus('Notification preferences saved.', false);
            } else {
              changedInput.checked = prevChecked;
              showNotifStatus(data.error || 'Could not save notification settings.', true);
            }
          })
          .catch(function () {
            changedInput.checked = prevChecked;
            showNotifStatus('Network error. Could not save notification settings.', true);
          });
        });
      });
    })();
  </script>
<script src="../public/js/back-button.js"></script>
<script src="../public/js/nav-switcher.js"></script>
</body>
</html>
