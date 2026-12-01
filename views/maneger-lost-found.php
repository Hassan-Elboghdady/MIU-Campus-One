<?php
require_once __DIR__ . '/../middleware/auth.php';
$currentUser = requireRole(['lost-found-manager', 'admin']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manager Lost &amp; Found - CampusOne</title>
  <meta name="robots" content="noindex">
  <link rel="stylesheet" href="../public/css/style.css">
  <link rel="stylesheet" href="../public/css/profile.css">
  <link rel="stylesheet" href="../public/css/roles.css">
  <link rel="stylesheet" href="../public/css/staff-lost-and-found.css">

<script>var CURRENT_USER = <?php echo json_encode($currentUser); ?>;</script>
</head>
<body>
  <a class="skip-link" href="#main">Skip to content</a>
  <header class="app-header">
    <div class="container">
      <a href="manager-dashboard.php" class="app-header__logo" aria-label="Go to Manager Dashboard">
        <img src="../public/images/logo.png" alt="MIU logo" width="36" height="36">
        <div class="app-header__logo-text"><span class="app-header__logo-abbr">MIU</span><span class="app-header__logo-sub">Misr International University</span></div>
        <span class="app-header__logo-divider" aria-hidden="true"></span><span class="app-header__logo-brand">CampusOne</span>
      </a>
      <nav class="app-nav" aria-label="Main navigation">
        <a href="manager-dashboard.php" class="app-nav__link">Overview</a>
        <a href="maneger-lost-found.php" class="app-nav__link" aria-current="page">Lost &amp; Found</a>
        <a href="maintenance-team.php" class="app-nav__link">Team</a>
        <a href="manager-dashboard.php" class="app-nav__link">All Tasks</a>
        <a href="map.php" class="app-nav__link">Campus Map</a>
        <a href="emergency.php" class="app-nav__link">Emergency Map</a>
      </nav>
      <div class="app-header__actions">
        <span class="role-badge role-badge--manager" id="nav-role-badge">Manager</span>
        <div class="dropdown" id="profile-dropdown">
          <button type="button" class="dropdown__trigger profile-trigger" id="profile-trigger" aria-haspopup="true" aria-expanded="false" aria-controls="profile-panel">
            <span class="profile-trigger__avatar" aria-hidden="true"><span class="avatar-initials" id="nav-initials">?</span></span>
            <span class="profile-trigger__name" id="nav-user-name"></span>
            <span aria-hidden="true">⌄</span>
          </button>
          <div class="dropdown__panel" id="profile-panel" role="menu">
            <div class="dropdown__header" id="nav-user-email"></div>
            <a href="profile.php" class="dropdown__item" role="menuitem"><svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="6" r="3"/><path d="M2 14c0-3.3 2.7-6 6-6s6 2.7 6 6"/></svg> Profile</a>
            <button type="button" class="dropdown__item dropdown__item--danger" id="logout-btn" role="menuitem">Log out</button>
          </div>
        </div>
      </div>
    </div>
  </header>

  <main id="main" class="staff-page">
    <div class="container">
      <div class="page-header-row">
        <div><p class="eyebrow">Manager workspace</p><h1 class="page-title">Lost &amp; Found verification</h1><p class="page-subtitle">Confirm the item is in inventory, then approve the student claim to issue a pickup code.</p></div>
        <div class="staff-stats"><strong id="pending-count">0</strong><span>pending reviews</span></div>
      </div>
      <nav class="staff-tabs manager-tabs" aria-label="Manager inventory sections">
        <button type="button" class="staff-tab is-active" data-manager-view="inventory">Inventory</button>
        <button type="button" class="staff-tab" data-manager-view="approvals">Inventory approvals</button>
        <button type="button" class="staff-tab" data-manager-view="claims">Student claims</button>
      </nav>
      <section data-manager-panel="inventory" aria-labelledby="inventory-heading">
        <div class="section-heading"><div><h2 id="inventory-heading">Inventory</h2><p>View and manage all items currently recorded in the Lost &amp; Found inventory.</p></div><button type="button" class="button button-primary" id="manager-add-item-btn">+ Add item</button></div>
        <form id="manager-inventory-form" class="inventory-form" hidden>
          <input type="hidden" id="manager-inventory-id">
          <div class="field"><label for="manager-inventory-name">Item name *</label><input id="manager-inventory-name" required></div>
          <div class="field"><label for="manager-inventory-type">Type</label><select id="manager-inventory-type"><option value="found">Found item</option><option value="lost">Lost item</option></select></div>
          <div class="field"><label for="manager-inventory-category">Category *</label><input id="manager-inventory-category" required placeholder="e.g. Phone"></div>
          <div class="field"><label for="manager-inventory-color">Color</label><input id="manager-inventory-color" placeholder="e.g. Black"></div>
          <div class="field"><label for="manager-inventory-location">Location *</label><input id="manager-inventory-location" required></div>
          <div class="field"><label for="manager-inventory-date">Date *</label><input id="manager-inventory-date" type="date" required></div>
          <div class="field full"><label for="manager-inventory-details">Details</label><textarea id="manager-inventory-details"></textarea></div>
          <div class="form-actions"><button type="submit" class="button button-primary">Save item</button><button type="button" class="button button-ghost" id="manager-cancel-item-btn">Cancel</button></div>
        </form>
        <div id="all-inventory-list" class="inventory-list" aria-live="polite"></div>
      </section>
      <section data-manager-panel="approvals" aria-labelledby="inventory-approval-heading" hidden>
        <div class="section-heading"><div><h2 id="inventory-approval-heading">Inventory approval</h2><p>Approve or reject new items before students can claim them.</p></div></div>
        <div id="inventory-list" class="inventory-list" aria-live="polite"></div>
      </section>
      <section data-manager-panel="claims" aria-labelledby="claims-heading" hidden>
        <div class="section-heading"><div><h2 id="claims-heading">Student claims</h2><p>Only claims linked to an inventory item can be approved.</p></div><button type="button" class="button button-ghost" id="refresh-btn">Refresh</button></div>
        <div id="claims-list" class="claims-list" aria-live="polite"></div>
      </section>
    </div>
  </main>
  <div id="toast" class="toast" role="status" aria-live="polite"></div>
  <div class="confirm-modal" id="confirm-modal" hidden role="dialog" aria-modal="true" aria-labelledby="confirm-title" aria-describedby="confirm-message">
    <div class="confirm-modal__card">
      <div class="confirm-modal__icon" aria-hidden="true">!</div>
      <h2 id="confirm-title">Please confirm</h2>
      <p id="confirm-message"></p>
      <div class="confirm-modal__actions">
        <button type="button" class="button button-ghost" id="confirm-cancel">Cancel</button>
        <button type="button" class="button button-primary" id="confirm-accept">Confirm</button>
      </div>
    </div>
  </div>
  <script src="../public/js/back-button.js"></script>
  <script src="../public/js/maneger-lost-found.js"></script>
  <script src="../public/js/nav-switcher.js"></script>
</body>
</html>
