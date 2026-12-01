<?php
require_once __DIR__ . '/../middleware/auth.php';
$currentUser = requireRole(['student']);
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Home - CampusOne</title>
  <meta name="description"
    content="Your CampusOne student home. Access the campus map, emergency map, maintenance reports and Lost and Found.">
  <meta name="theme-color" content="#B80008">
  <meta name="robots" content="noindex">
  <link rel="icon" type="image/svg+xml" href="../public/favicon.svg">
  <link rel="icon" type="image/x-icon" href="../public/favicon.ico">
  <link rel="apple-touch-icon" href="../public/apple-touch-icon.png">
  <link rel="stylesheet" href="../public/css/style.css">
  <link rel="stylesheet" href="../public/css/profile.css">
  <link rel="stylesheet" href="../public/css/student.css">
  <link rel="stylesheet" href="../public/css/home.css">
  <script src="../public/js/avatar.js" defer></script>

<script>var CURRENT_USER = <?php echo json_encode($currentUser); ?>;</script>
</head>

<body>
  <a class="skip-link" href="#main">Skip to content</a>

  <!-- ===== APP HEADER ===== -->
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
        <a href="map.php" class="app-nav__link" id="nav-map">Campus Map</a>
        <a href="emergency.php" class="app-nav__link" id="nav-emergency">Emergency Map</a>
        <a href="my-reports.php" class="app-nav__link" id="nav-maintenance">My Reports</a>
        <a href="lost-and-found.php" class="app-nav__link" id="nav-lostfound">Lost &amp; Found</a>
        <a href="report.php" class="app-nav__link app-nav__report-link" id="nav-report">Report an Issue</a>
      </nav>

      <div class="app-header__actions">

        <!-- Notifications -->
        <div class="dropdown" id="notif-dropdown">
          <button type="button" class="dropdown__trigger" id="notif-trigger" aria-haspopup="true" aria-expanded="false"
            aria-controls="notif-panel" aria-label="Notifications">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.75"
              stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M9 2a5 5 0 0 1 5 5v3l1.5 2.5H2.5L4 10V7a5 5 0 0 1 5-5z" />
              <path d="M7 15a2 2 0 0 0 4 0" />
            </svg>
          </button>
          <div class="dropdown__panel" id="notif-panel" role="menu" aria-labelledby="notif-trigger">
            <div class="dropdown__header">Notifications</div>
            <div class="dropdown__empty">No new notifications</div>
          </div>
        </div>

        <!-- Profile -->
        <div class="dropdown" id="profile-dropdown">
          <button type="button" class="dropdown__trigger profile-trigger" id="profile-trigger" aria-haspopup="true"
            aria-expanded="false" aria-controls="profile-panel" aria-label="Account menu">
            <span class="profile-trigger__avatar" aria-hidden="true">
              <span class="avatar-initials" id="nav-initials">?</span>
            </span>
            <span class="profile-trigger__name" id="nav-user-name"></span>
            <svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="1.75"
              stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M3 5l4 4 4-4" />
            </svg>
          </button>
          <div class="dropdown__panel" id="profile-panel" role="menu" aria-labelledby="profile-trigger">
            <div class="dropdown__header" id="nav-user-email">Loading…</div>
            <a href="profile.php" class="dropdown__item" role="menuitem" id="nav-profile-link">
              <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="8" cy="6" r="3" />
                <path d="M2 14c0-3.3 2.7-6 6-6s6 2.7 6 6" />
              </svg>
              Profile
            </a>
            <a href="my-reports.php" class="dropdown__item" role="menuitem" id="nav-reports-link">
              <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="2" width="10" height="12" rx="1" />
                <line x1="6" y1="5" x2="10" y2="5" />
                <line x1="6" y1="8" x2="10" y2="8" />
                <line x1="6" y1="11" x2="8" y2="11" />
              </svg>
              My Reports
            </a>
            <div class="dropdown__divider" role="separator"></div>
            <button type="button" class="dropdown__item dropdown__item--danger" id="logout-btn" role="menuitem">
              <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M7 3H3a1 1 0 0 0-1 1v8a1 1 0 0 0 1 1h4" />
                <polyline points="11,11 14,8 11,5" />
                <line x1="7" y1="8" x2="14" y2="8" />
              </svg>
              Log out
            </button>
          </div>
        </div>

        <!-- Mobile hamburger -->
        <button type="button" class="app-menu-toggle" id="app-menu-toggle" aria-label="Open navigation menu"
          aria-expanded="false" aria-controls="app-nav">
          <svg width="22" height="22" viewBox="0 0 22 22" fill="none" aria-hidden="true">
            <line x1="3" y1="6" x2="19" y2="6" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" />
            <line x1="3" y1="11" x2="19" y2="11" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" />
            <line x1="3" y1="16" x2="19" y2="16" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" />
          </svg>
        </button>
      </div>
    </div>

    <a href="emergency.php" class="emergency-btn" id="emergency-btn" aria-label="Emergency map">
      <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75"
        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M8 1.5L1 14.5h14L8 1.5z" />
        <line x1="8" y1="7" x2="8" y2="10" />
        <circle cx="8" cy="12" r=".6" fill="currentColor" stroke="none" />
      </svg>
      <span class="emergency-label">Emergency</span>
    </a>
  </header>

  <!-- ===== MAIN ===== -->
  <main id="main">

    <!-- Hero -->
    <section class="portal-hero" aria-labelledby="portal-hero-title">
      <div class="container">
        <div class="portal-hero__grid">

          <div class="portal-hero__col-left">
            <div class="portal-eyebrow">
              <span class="portal-eyebrow__dash" aria-hidden="true">—</span>
              <span class="portal-eyebrow__text">YOUR MIU CAMPUS COMPANION</span>
            </div>

            <h1 class="portal-hero__title" id="portal-hero-title">
              Your campus,<br>
              <span class="portal-hero__title-accent">made easier.</span>
            </h1>

            <p class="portal-hero__greeting" id="portal-hero-greeting" aria-live="polite"></p>

            <p class="portal-hero__desc">
              Navigate campus, report problems, and find lost belongings.
              Everything you need for a better day at MIU, in one place.
            </p>

            <form class="portal-search" id="portal-search-form" action="map.php" method="get" role="search">
              <span class="portal-search__icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="9" cy="9" r="6" />
                  <line x1="13.5" y1="13.5" x2="18" y2="18" />
                </svg>
              </span>
              <input type="search" class="portal-search__input" name="q" id="portal-search-input"
                placeholder="Search buildings, rooms, and facilities..."
                aria-label="Search buildings, rooms, and facilities" autocomplete="off">
              <button type="submit" class="portal-search__btn" id="portal-search-btn">Search</button>
            </form>

            <div class="portal-suggestions">
              <span class="portal-suggestions__label">Looking for:</span>
              <div class="portal-suggestions__chips">
                <a href="map.php?q=Library" class="suggestion-chip" id="chip-library">Library</a>
                <a href="map.php?q=Student+Affairs" class="suggestion-chip" id="chip-sa">Student Affairs</a>
                <a href="map.php?q=Cafeteria" class="suggestion-chip" id="chip-caf">Cafeteria</a>
              </div>
            </div>
          </div>

          <div class="portal-hero__col-right">
            <div class="portal-media-card">
              <img src="../public/images/campus_hero.png" alt="Misr International University campus grounds"
                class="portal-media-card__img" width="640" height="400">
              <a class="portal-media-card__badge portal-media-card__location"
                href="https://www.google.com/maps/place/Misr+International+University+(MIU)/@30.1667369,31.2117468,11z/data=!4m10!1m2!2m1!1smiu+location!3m6!1s0x14581bab30f3291d:0x1b138aefe2d8bedb!8m2!3d30.1667369!4d31.4918982!15sCgxtaXUgbG9jYXRpb25aBSIDbWl1kgEKdW5pdmVyc2l0eZoBRENpOURRVWxSUVVOdlpFTm9kSGxqUmpsdlQycG5kMk5ZWnpKVmJWWk1UVWhXY21OSFVtdFNNRkkwVTBjMU5WZ3lZeEFC4AEA-gEECAAQHA!16s%2Fm%2F027d70q?entry=ttu&amp;g_ep=EgoyMDI2MTAxMy4wIKXMDSoASAFQAw%3D%3D"
                target="_blank" rel="noopener noreferrer"
                aria-label="Open Misr International University in Google Maps (opens in a new tab)">
                <span class="badge-pin" aria-hidden="true">
                  <svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="9" cy="8" r="3" />
                    <path d="M9 1C5.13 1 2 4.13 2 8c0 5.5 7 10 7 10s7-4.5 7-10c0-3.87-3.13-7-7-7z" />
                  </svg>
                </span>
                <div class="badge-text">
                  <strong class="badge-title">Misr International University</strong>
                  <span class="badge-sub">View campus location</span>
                </div>
                <svg class="badge-external" width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor"
                  stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M9 2h5v5" />
                  <path d="M14 2 7 9" />
                  <path d="M12 9v4a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h4" />
                </svg>
              </a>
            </div>
          </div>

        </div>
      </div>
    </section>

    <!-- Five Essentials (4 cards + Report an Issue) -->
    <section class="essentials-section" aria-labelledby="essentials-heading">
      <div class="container">
        <div class="essentials-header">
          <div class="essentials-header__left">
            <h2 class="essentials-header__title" id="essentials-heading">A little help for every campus day.</h2>
            <span class="essentials-header__caption">Four essentials. One connected campus.</span>
          </div>
          <div class="essentials-header__right">
            <a href="my-reports.php" class="essentials-view-reports" id="view-my-reports-link">
              View my reports
              <svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M2 7h9M7 3l4 4-4 4" />
              </svg>
            </a>
          </div>
        </div>

        <div class="essentials-grid essentials-grid--four">

          <!-- Campus Map -->
          <a href="map.php" class="essential-card" id="essential-map">
            <span class="essential-card__icon" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 21h18M3 10h18M5 6l7-3 7 3M4 10v11M20 10v11M8 14v4M12 14v4M16 14v4" />
              </svg>
            </span>
            <span class="essential-card__title">Campus Map</span>
            <span class="essential-card__desc">Find buildings, classrooms, and the best way to your next stop.</span>
            <span class="essential-card__link">Explore <svg width="14" height="14" viewBox="0 0 14 14" fill="none"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                aria-hidden="true">
                <path d="M2 7h9M7 3l4 4-4 4" />
              </svg></span>
          </a>

          <!-- Emergency Map -->
          <a href="emergency.php" class="essential-card" id="essential-emergency">
            <span class="essential-card__icon" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                <circle cx="12" cy="11" r="1.5" fill="currentColor" />
              </svg>
            </span>
            <span class="essential-card__title">Emergency Map</span>
            <span class="essential-card__desc">Locate emergency exits, first-aid points, and safe assembly areas.</span>
            <span class="essential-card__link">Explore <svg width="14" height="14" viewBox="0 0 14 14" fill="none"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                aria-hidden="true">
                <path d="M2 7h9M7 3l4 4-4 4" />
              </svg></span>
          </a>


          <!-- AI Lost & Found -->
          <a href="lost-and-found.php" class="essential-card" id="essential-lost-found">
            <span class="essential-card__icon" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="8" />
                <line x1="21" y1="21" x2="16.65" y2="16.65" />
                <line x1="11" y1="8" x2="11" y2="14" />
                <line x1="8" y1="11" x2="14" y2="11" />
              </svg>
            </span>
            <span class="essential-card__title">Lost &amp; Found</span>
            <span class="essential-card__desc">Find what's missing with smart matches for lost and found items.</span>
            <span class="essential-card__link">Explore <svg width="14" height="14" viewBox="0 0 14 14" fill="none"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                aria-hidden="true">
                <path d="M2 7h9M7 3l4 4-4 4" />
              </svg></span>
          </a>

          <!-- Report an Issue (5th card) -->
          <a href="report.php" class="essential-card" id="essential-report">
            <span class="essential-card__icon" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6z" />
                <path d="M14 2v6h6" />
                <line x1="12" y1="11" x2="12" y2="17" />
                <line x1="9" y1="14" x2="15" y2="14" />
              </svg>
            </span>
            <span class="essential-card__title">Report an Issue</span>
            <span class="essential-card__desc">Submit a new maintenance request for any campus problem quickly.</span>
            <span class="essential-card__link">Report now <svg width="14" height="14" viewBox="0 0 14 14" fill="none"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                aria-hidden="true">
                <path d="M2 7h9M7 3l4 4-4 4" />
              </svg></span>
          </a>

        </div>
      </div>
    </section>

    <!-- Tagline bar -->
    <div class="portal-tagline-bar" aria-hidden="true">
      <div class="container">
        <div class="portal-tagline-content">
          <span class="portal-tagline-title">
            <svg class="portal-tagline-icon" width="18" height="18" viewBox="0 0 20 20" fill="none"
              stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
              <path d="M10 2L3 5v5c0 4.5 3.5 8.5 7 9.5 3.5-1 7-5 7-9.5V5l-7-3z" />
              <path d="M7 10l2 2 4-4" />
            </svg>
            Built to make campus life safer, simpler, and more organized.
          </span>
          <span class="portal-tagline-sub">CampusOne · Misr International University</span>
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

  <!-- ===== INLINE SCRIPT (works on file://, no module needed) ===== -->
  <script>
    (function () {
      var s = window.CURRENT_USER || null;
      if (!s) { window.location.replace('login.php'); return; }

      /* Role guard: non-students (except admin) go to their own dashboard */
      var ROLE_HOME_MAP = { supervisor:'manager-dashboard.php', manager:'manager-dashboard.php', technician:'staff-dashboard.php', staff:'staff-dashboard.php', 'lost-found-staff':'staff-lost-found.php', 'lost-found-manager':'maneger-lost-found.php' };
      if (s.role && ROLE_HOME_MAP[s.role]) { window.location.replace(ROLE_HOME_MAP[s.role]); return; }

      var el = function (id) { return document.getElementById(id); };
      var ini = (s.name || '?').trim().split(/\s+/).map(function (w) { return w[0]; }).slice(0, 2).join('').toUpperCase();
      if (el('nav-initials')) el('nav-initials').textContent = ini;
      if (el('nav-user-name')) el('nav-user-name').textContent = s.name || '';
      if (el('nav-user-email')) el('nav-user-email').textContent = s.email || '';

      var greetEl = el('portal-hero-greeting');
      if (greetEl) {
        var h = new Date().getHours();
        var g = h < 12 ? 'Good morning' : h < 17 ? 'Good afternoon' : 'Good evening';
        greetEl.textContent = g + ', ' + (s.name || 'there') + ' 👋';
      }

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
<script src="../public/js/back-button.js"></script>
<script src="../public/js/nav-switcher.js"></script>
</body>

</html>