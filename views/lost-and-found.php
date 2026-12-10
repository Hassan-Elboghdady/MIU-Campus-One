<?php
require_once __DIR__ . '/../middleware/auth.php';
$currentUser = requireAuth();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Lost &amp; Found - CampusOne</title>
  <meta name="description" content="Report a lost or found item on the MIU campus. AI matching helps reunite students with their belongings.">
  <meta name="theme-color" content="#B80008">
  <meta name="robots" content="noindex">
  <link rel="icon" type="image/svg+xml" href="../public/favicon.svg">
  <link rel="icon" type="image/x-icon" href="../public/favicon.ico">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
  <!-- CampusOne base styles (for header/dropdown) -->
  <link rel="stylesheet" href="../public/css/style.css">
  <link rel="stylesheet" href="../public/css/profile.css">
  <!-- Lost & Found page styles -->
  <link rel="stylesheet" href="../public/css/lost-and-found.css">
  <script src="../public/js/avatar.js" defer></script>

<script>var CURRENT_USER = <?php echo json_encode($currentUser); ?>;</script>
</head>
<body>

  <a class="skip-link" href="#main">Skip to content</a>

  <!-- ===== APP HEADER (same as home.php) ===== -->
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

      <nav class="app-nav" id="app-nav" aria-label="Main navigation">
        <a href="map.php"             class="app-nav__link" id="nav-map">Campus Map</a>
        <a href="emergency.php"       class="app-nav__link" id="nav-emergency">Emergency Map</a>
        <a href="my-reports.php"      class="app-nav__link" id="nav-maintenance">My Reports</a>
        <a href="lost-and-found.php"  class="app-nav__link" aria-current="page" id="nav-lostfound">Lost &amp; Found</a>
        <a href="report.php"          class="app-nav__link app-nav__report-link" id="nav-report">Report an Issue</a>
      </nav>

      <div class="app-header__actions">
        <div class="dropdown" id="notif-dropdown">
          <button type="button" class="dropdown__trigger" id="notif-trigger"
                  aria-haspopup="true" aria-expanded="false"
                  aria-controls="notif-panel" aria-label="Notifications">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M9 2a5 5 0 0 1 5 5v3l1.5 2.5H2.5L4 10V7a5 5 0 0 1 5-5z"/>
              <path d="M7 15a2 2 0 0 0 4 0"/>
            </svg>
          </button>
          <div class="dropdown__panel" id="notif-panel" role="menu">
            <div class="dropdown__header">Notifications</div>
            <div class="dropdown__empty">No new notifications</div>
          </div>
        </div>

        <div class="dropdown" id="profile-dropdown">
          <button type="button" class="dropdown__trigger profile-trigger" id="profile-trigger"
                  aria-haspopup="true" aria-expanded="false"
                  aria-controls="profile-panel" aria-label="Account menu">
            <span class="profile-trigger__avatar" aria-hidden="true">
              <span class="avatar-initials" id="nav-initials">?</span>
            </span>
            <span class="profile-trigger__name" id="nav-user-name"></span>
            <svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M3 5l4 4 4-4"/>
            </svg>
          </button>
          <div class="dropdown__panel" id="profile-panel" role="menu">
            <div class="dropdown__header" id="nav-user-email"></div>
            <a href="profile.php" class="dropdown__item" role="menuitem">
              <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="8" cy="6" r="3"/><path d="M2 14c0-3.3 2.7-6 6-6s6 2.7 6 6"/>
              </svg>
              Profile
            </a>
            <div class="dropdown__divider" role="separator"></div>
            <button type="button" class="dropdown__item dropdown__item--danger" id="logout-btn" role="menuitem">
              <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M7 3H3a1 1 0 0 0-1 1v8a1 1 0 0 0 1 1h4"/>
                <polyline points="11,11 14,8 11,5"/><line x1="7" y1="8" x2="14" y2="8"/>
              </svg>
              Log out
            </button>
          </div>
        </div>

        <button type="button" class="app-menu-toggle" id="app-menu-toggle"
                aria-label="Open navigation menu" aria-expanded="false" aria-controls="app-nav">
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
        <path d="M8 1.5L1 14.5h14L8 1.5z"/>
        <line x1="8" y1="7" x2="8" y2="10"/>
        <circle cx="8" cy="12" r=".6" fill="currentColor" stroke="none"/>
      </svg>
      <span class="emergency-label">Emergency</span>
    </a>
  </header>

  <!-- ===== MAIN APP ===== -->
  <div class="app-shell">
    <main id="app" class="page"></main>
  </div>

  <div id="toast" class="toast" role="status" aria-live="polite"></div>

  <!-- ── Templates (unchanged from original — JS renders these) ── -->
  <template id="new-view-template">
    <a class="back-link" href="home.php">← Back to home</a>
    <div class="new-layout">
      <section class="form-intro">
        <p class="eyebrow">Your campus. Your community.</p>
        <h1 data-title></h1>
        <p class="lead">Give your item a few details and our matching assistant will look through recent reports to help bring it back to you.</p>
        <div class="type-switch" aria-label="Report type">
          <button data-type="lost" type="button">I lost something</button>
          <button data-type="found" type="button">I found something</button>
          <button class="browse-tab" type="button" data-route="browse">Browse lost items</button>
          <button class="browse-tab" type="button" data-route="claim">Claim an item</button>
          <button class="browse-tab" type="button" data-route="my-claims">My claims</button>
        </div>
        <form id="report-form" class="form-card">
          <h3>Tell us about the item</h3>
          <div class="field-grid">
            <div class="field full">
              <label for="item-name">Item name <span>*</span></label>
              <input id="item-name" name="itemName" placeholder="e.g. Blue North Face backpack" required>
            </div>
            <div class="field">
              <label for="category">Category <span>*</span></label>
              <select id="category" name="category" required>
                <option value="">Select category</option>
                <option>Phone</option><option>Wallet</option><option>ID card</option>
                <option>Keys</option><option>Bag</option><option>Laptop</option>
                <option>Clothes</option><option>Other</option>
              </select>
            </div>
            <div class="field">
              <label for="color">Color</label>
              <input id="color" name="color" placeholder="e.g. Navy blue">
            </div>
            <div class="field">
              <label for="item-date" data-date-label>Date lost <span>*</span></label>
              <input id="item-date" name="date" type="date" required>
            </div>
            <div class="field">
              <label for="building">Building &amp; location <span>*</span></label>
              <input id="building" name="building" placeholder="e.g. Main Building, room 302" required>
            </div>
            <div class="field full">
              <label for="description">Description</label>
              <textarea id="description" name="description" placeholder="Add identifying details, marks, or what was inside..."></textarea>
            </div>
            <div class="field full">
              <label for="photo">Photo</label>
              <label class="photo-drop" for="photo">
                <span class="photo-icon">▧</span>
                <span class="photo-copy"><strong>Click to upload or drag a photo</strong><small>JPG, PNG, or WebP, up to 5 MB</small></span>
              </label>
              <input id="photo" name="photo" type="file" accept="image/png,image/jpeg,image/webp" hidden>
            </div>
          </div>
          <div class="security-row" hidden>
            <p><strong>Handed to security office?</strong><br>Let students know where to collect this item.</p>
            <div class="radio-group">
              <label><input type="radio" name="security" value="yes"> Yes</label>
              <label><input type="radio" name="security" value="no" checked> No</label>
            </div>
          </div>
          <div class="form-footer">
            <span class="required-note">* Required fields</span>
            <button class="button button-primary button-large" type="submit">Submit &amp; find matches →</button>
          </div>
        </form>
      </section>
      <aside class="side-visual">
        <div class="visual-copy">
          <p class="eyebrow">CampusOne assist</p>
          <h2>Small details can make a big difference.</h2>
          <p>We compare descriptions, images, places, and dates to surface the most likely matches.</p>
        </div>
        <span class="visual-sticker">✦ Your community is looking out for you</span>
      </aside>
    </div>
  </template>

  <template id="claims-status-template">
    <a class="back-link" href="#new">← Back to report</a>
    <div class="browse-heading">
      <div>
        <p class="eyebrow">Your Lost &amp; Found requests</p>
        <h1>My claims.</h1>
        <p class="lead">Track verification here. Once staff approves your claim, your one-time pickup code will appear on this page.</p>
      </div>
    </div>
    <section class="claims-status-list" data-my-claims></section>
  </template>

  <template id="claim-view-template">
    <a class="back-link" href="#new">← Back to report</a>
    <div class="browse-heading">
      <div>
        <p class="eyebrow">Secure return process</p>
        <h1>Claim your item.</h1>
        <p class="lead">Answer private questions about the item. Staff will review your answers before issuing a one-time pickup code.</p>
      </div>
    </div>
    <form id="claim-form" class="form-card claim-form">
      <h3>Tell us why this item belongs to you</h3>
      <div class="field-grid">
        <div class="field full">
          <label for="claim-item">Found item <span>*</span></label>
          <select id="claim-item" name="itemId" required></select>
          <small class="claim-help">If you cannot see your item, ask Lost &amp; Found staff to add it to the inventory first.</small>
        </div>
        <div class="field">
          <label for="claim-student-id">Student ID <span>*</span></label>
          <input id="claim-student-id" name="studentId" required inputmode="numeric" minlength="10" maxlength="10" pattern="[0-9]{4}-[0-9]{5}" title="Enter your student ID in the format 2022-00001" placeholder="e.g. 2022-00001">
        </div>
        <div class="field">
          <label for="claim-location">Where did you lose it? <span>*</span></label>
          <input id="claim-location" name="location" required placeholder="Building or location">
        </div>
        <div class="field full">
          <label for="claim-unique-details">Private identifying details <span>*</span></label>
          <textarea id="claim-unique-details" name="uniqueDetails" required placeholder="Describe details that are not visible in the inventory listing."></textarea>
        </div>
        <div class="field">
          <label for="claim-question-one">What makes this item unique? <span>*</span></label>
          <input id="claim-question-one" name="answerOne" required>
        </div>
        <div class="field">
          <label for="claim-question-two">What was inside or attached to it? <span>*</span></label>
          <input id="claim-question-two" name="answerTwo" required>
        </div>
      </div>
      <div class="form-footer">
        <span class="required-note">Staff will verify your answers and your student ID.</span>
        <button class="button button-primary button-large" type="submit">Send for verification →</button>
      </div>
    </form>
  </template>

  <template id="browse-view-template">
    <a class="back-link" href="#new">← Back to report</a>
    <div class="browse-heading">
      <div>
        <p class="eyebrow" data-browse-eyebrow>Community board</p>
        <h1 data-browse-title></h1>
        <p class="lead" data-browse-lead></p>
      </div>
      <span class="browse-count" data-browse-count></span>
    </div>
    <div class="browse-toolbar">
      <div class="browse-search">⌕ <input data-search placeholder="Search item, building, or category"></div>
      <select data-category-filter>
        <option value="all">All categories</option>
        <option>Phone</option><option>Wallet</option><option>ID card</option>
        <option>Keys</option><option>Bag</option><option>Laptop</option>
        <option>Clothes</option><option>Other</option>
      </select>
    </div>
    <section class="lost-grid" data-card-grid></section>
    <p class="no-results" data-no-results hidden>No reports match your search.</p>
  </template>

  <template id="browse-card-template">
    <article class="lost-card">
      <div data-photo></div>
      <div class="lost-card-body">
        <div class="lost-card-top">
          <span class="category-tag" data-card-category></span>
          <span class="lost-date" data-card-date></span>
        </div>
        <h3 data-card-name></h3>
        <p data-card-detail></p>
        <div class="lost-meta" data-card-place></div>
        <button class="button button-primary button-wide" data-card-action type="button"></button>
      </div>
    </article>
  </template>

  <!-- ── Inline auth guard + header wiring (no module required) ── -->
  <script>
    (function () {
      var s = window.CURRENT_USER || null;
      if (!s) { window.location.replace('login.php'); return; }
      /* Allow students, lost-found-staff, and admin. Redirect everyone else. */
      var _RHM = { supervisor:'manager-dashboard.php', manager:'manager-dashboard.php', technician:'staff-dashboard.php', staff:'staff-dashboard.php', 'lost-found-manager':'maneger-lost-found.php' };
      if (s.role && _RHM[s.role]) { window.location.replace(_RHM[s.role]); return; }

      var el = function (id) { return document.getElementById(id); };
      var ini = (s.name || '?').trim().split(/\s+/).map(function (w) { return w[0]; }).slice(0, 2).join('').toUpperCase();

      if (el('nav-initials'))   el('nav-initials').textContent   = ini;
      if (el('nav-user-name'))  el('nav-user-name').textContent  = s.name  || '';
      if (el('nav-user-email')) el('nav-user-email').textContent = s.email || '';

      function initDrop(tid, pid) {
        var t = el(tid), p = el(pid);
        if (!t || !p) return;
        t.addEventListener('click', function (e) {
          e.stopPropagation();
          var open = p.classList.toggle('is-open');
          t.setAttribute('aria-expanded', String(open));
          ['notif-panel', 'profile-panel'].forEach(function (x) {
            if (x !== pid) { var q = el(x); if (q) q.classList.remove('is-open'); }
          });
        });
      }
      initDrop('notif-trigger', 'notif-panel');
      initDrop('profile-trigger', 'profile-panel');

      document.addEventListener('click', function () {
        ['notif-panel', 'profile-panel'].forEach(function (pid) { var p = el(pid); if (p) p.classList.remove('is-open'); });
        ['notif-trigger', 'profile-trigger'].forEach(function (tid) { var t = el(tid); if (t) t.setAttribute('aria-expanded', 'false'); });
      });

      var lb = el('logout-btn');
      if (lb) lb.addEventListener('click', function () { fetch('/includes/logout-handler.php', { method: 'POST' }).then(function() { window.location.replace('/views/login.php'); }).catch(function() { window.location.replace('/views/login.php'); }); });

      var tog = el('app-menu-toggle'), nav = el('app-nav');
      if (tog && nav) tog.addEventListener('click', function () { var o = nav.classList.toggle('is-open'); tog.setAttribute('aria-expanded', String(o)); });
    })();
  </script>

  <!-- Lost & Found page logic -->
  <script src="../public/js/lost-and-found.js"></script>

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
<script src="../public/js/back-button.js"></script>
<script src="../public/js/nav-switcher.js"></script>
</body>
</html>