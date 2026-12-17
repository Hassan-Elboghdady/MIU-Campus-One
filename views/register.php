<?php
require_once __DIR__ . '/../middleware/auth.php';
if ($user = getCurrentUser()) {
    header('Location: ' . getRoleHome($user['role']));
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create Account - CampusOne</title>
  <meta name="description" content="Create your CampusOne student account to access the MIU campus map, report issues and find lost items.">
  <meta name="theme-color" content="#B80008">
  <link rel="icon" type="image/svg+xml" href="../public/favicon.svg">
  <link rel="icon" type="image/x-icon" href="../public/favicon.ico">
  <link rel="apple-touch-icon" href="../public/apple-touch-icon.png">
  <meta property="og:title" content="Create Account - CampusOne">
  <meta property="og:description" content="Sign up for CampusOne, the campus app for Misr International University.">
  <meta property="og:image" content="../public/images/logo.png">
  <link rel="stylesheet" href="../public/css/style.css">
  <link rel="stylesheet" href="../public/css/auth.css">
  <style>
    /* Password requirements checklist */
    .pw-rules {
      list-style: none;
      padding: 0;
      margin: 8px 0 0 0;
      display: grid;
      gap: 4px;
      font-size: 12px;
      color: var(--color-muted, #6b7280);
    }
    .pw-rules li {
      display: flex;
      align-items: center;
      gap: 6px;
      transition: color .15s ease;
    }
    .pw-rules li.pass {
      color: #15803D;
    }
    .pw-rules li.fail {
      color: #B91C1C;
    }
    .pw-icon {
      font-weight: 700;
      font-size: 11px;
      width: 14px;
      text-align: center;
      flex-shrink: 0;
    }
    .pw-strength-bar {
      height: 4px;
      border-radius: 2px;
      background: #e5e7eb;
      margin-top: 8px;
      overflow: hidden;
    }
    .pw-strength-fill {
      height: 100%;
      border-radius: 2px;
      width: 0;
      transition: width .25s ease, background .25s ease;
    }
    .pw-strength-label {
      font-size: 11px;
      font-weight: 600;
      margin-top: 2px;
    }
  </style>
</head>
<body>
  <a class="skip-link" href="#main">Skip to content</a>

  <main id="main" class="auth-page">

    <!-- Left: campus image panel -->
    <div class="auth-side">
      <img src="../public/images/campus_hero.png" alt="MIU campus building" class="auth-side__img">
      <div class="auth-side__overlay"></div>
      <div class="auth-side__content">

        <a href="index.php" class="auth-side__logo-link" aria-label="Go to CampusOne home">
          <img src="../public/images/logo.png" alt="Misr International University logo" width="48" height="48">
          <span class="auth-side__logo-name">CampusOne</span>
        </a>

        <div class="auth-side__body">
          <h2 class="auth-side__title">Join your<br>campus community.</h2>
          <p class="auth-side__sub">Create your MIU student account to access the campus map, report issues and track lost items.</p>

          <ul class="auth-side__features">
            <li class="auth-side__feature">
              <span class="auth-side__feature-icon" aria-hidden="true">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="8" cy="6" r="3"/><path d="M2 14c0-3.3 2.7-6 6-6s6 2.7 6 6"/>
                </svg>
              </span>
              <span>Student accounts only &mdash; verify with MIU email</span>
            </li>
            <li class="auth-side__feature">
              <span class="auth-side__feature-icon" aria-hidden="true">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                  <rect x="3" y="7" width="10" height="8" rx="1"/>
                  <path d="M5 7V5a3 3 0 0 1 6 0v2"/>
                </svg>
              </span>
              <span>Your data stays private and secure</span>
            </li>
            <li class="auth-side__feature">
              <span class="auth-side__feature-icon" aria-hidden="true">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="2,9 6,13 14,4"/>
                </svg>
              </span>
              <span>Free &mdash; no subscription needed</span>
            </li>
          </ul>
        </div>

        <div class="auth-side__footer">
          <p>Misr International University &mdash; established 1996</p>
        </div>

      </div>
    </div>

    <!-- Right: registration form -->
    <div class="auth-main">
      <div class="auth-card">

        <div class="auth-logo">
          <a href="index.php" aria-label="Go to CampusOne home">
            <img src="../public/images/logo.png" alt="Misr International University logo" width="56" height="56">
          </a>
        </div>

        <h1 class="auth-heading">Create account</h1>
        <p class="auth-subtext">Register with your MIU university email address.</p>

        <div id="reg-summary-error" class="alert alert-error" role="alert" aria-live="assertive"></div>

        <form id="register-form" class="auth-form" novalidate>

          <!-- Full name -->
          <div class="form-group">
            <label for="reg-name" class="form-label">
              Full name
              <span class="required-mark" aria-hidden="true">*</span>
            </label>
            <input
              type="text"
              id="reg-name"
              name="name"
              class="form-input"
              autocomplete="name"
              required
              aria-describedby="reg-name-error"
              placeholder="e.g. Ahmed Mohamed">
            <span id="reg-name-error" class="form-error" role="alert"></span>
          </div>

          <!-- University email -->
          <div class="form-group">
            <label for="reg-email" class="form-label">
              University email
              <span class="required-mark" aria-hidden="true">*</span>
            </label>
            <input
              type="email"
              id="reg-email"
              name="email"
              class="form-input"
              autocomplete="email"
              required
              aria-describedby="reg-email-error"
              placeholder="yourname@miuegypt.edu.eg">
            <span id="reg-email-error" class="form-error" role="alert"></span>
          </div>

          <!-- Student ID -->
          <div class="form-group">
            <label for="reg-student-id" class="form-label">
              Student ID
              <span class="required-mark" aria-hidden="true">*</span>
            </label>
            <input
              type="text"
              id="reg-student-id"
              name="studentId"
              class="form-input"
              autocomplete="off"
              required
              pattern="[0-9]{4}-[0-9]{5}"
              maxlength="10"
              inputmode="numeric"
              aria-describedby="reg-student-id-error"
              placeholder="e.g. 2022-00001">
            <span id="reg-student-id-error" class="form-error" role="alert"></span>
          </div>

          <!-- Faculty -->
          <div class="form-group">
            <label for="reg-faculty" class="form-label">
              Faculty
              <span class="required-mark" aria-hidden="true">*</span>
            </label>
            <select id="reg-faculty" name="faculty" class="form-select" required aria-describedby="reg-faculty-error">
              <option value="">Select your faculty…</option>
              <option value="Engineering">Engineering</option>
              <option value="Computer Science">Computer Science</option>
              <option value="Business">Business Administration</option>
              <option value="Mass Communication">Mass Communication</option>
              <option value="Pharmacy">Pharmacy</option>
              <option value="Dentistry">Dentistry</option>
              <option value="Language & Translation">Language &amp; Translation</option>
            </select>
            <span id="reg-faculty-error" class="form-error" role="alert"></span>
          </div>

          <!-- Password -->
          <div class="form-group">
            <label for="reg-password" class="form-label">
              Password
              <span class="required-mark" aria-hidden="true">*</span>
            </label>
            <div class="password-wrapper">
              <input
                type="password"
                id="reg-password"
                name="password"
                class="form-input"
                autocomplete="new-password"
                required
                aria-describedby="reg-password-error"
                placeholder="At least 8 characters">
              <button type="button" id="reg-pass-toggle" class="password-toggle" aria-label="Show password">
                <svg class="icon-eye" width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                  <path d="M1 9s3-5 8-5 8 5 8 5-3 5-8 5-8-5-8-5z"/><circle cx="9" cy="9" r="2"/>
                </svg>
                <svg class="icon-eye-off visually-hidden" width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                  <path d="M1 1l16 16M7.5 7.6A2 2 0 0 0 10.4 10.5M5.2 5.2C3 6.5 1 9 1 9s3 5 8 5a8.7 8.7 0 0 0 3.8-.9M9 4c4.1.5 6.5 3.6 7 5a11 11 0 0 1-1.3 2"/>
                </svg>
              </button>
            </div>
            <span id="reg-password-error" class="form-error" role="alert"></span>
            <!-- Password requirements checklist -->
            <ul id="pw-rules" class="pw-rules" aria-label="Password requirements">
              <li id="pw-len"><span class="pw-icon">&#10005;</span> At least 8 characters</li>
              <li id="pw-upper"><span class="pw-icon">&#10005;</span> One uppercase letter (A-Z)</li>
              <li id="pw-lower"><span class="pw-icon">&#10005;</span> One lowercase letter (a-z)</li>
              <li id="pw-digit"><span class="pw-icon">&#10005;</span> One number (0-9)</li>
              <li id="pw-special"><span class="pw-icon">&#10005;</span> One special character (!@#$%...)</li>
            </ul>
            <div class="pw-strength-bar"><div class="pw-strength-fill" id="pw-strength-fill"></div></div>
            <div class="pw-strength-label" id="pw-strength-label"></div>
          </div>

          <!-- Confirm password -->
          <div class="form-group">
            <label for="reg-confirm-password" class="form-label">
              Confirm password
              <span class="required-mark" aria-hidden="true">*</span>
            </label>
            <div class="password-wrapper">
              <input
                type="password"
                id="reg-confirm-password"
                name="confirmPassword"
                class="form-input"
                autocomplete="new-password"
                required
                aria-describedby="reg-confirm-error">
              <button type="button" id="reg-confirm-toggle" class="password-toggle" aria-label="Show password">
                <svg class="icon-eye" width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                  <path d="M1 9s3-5 8-5 8 5 8 5-3 5-8 5-8-5-8-5z"/><circle cx="9" cy="9" r="2"/>
                </svg>
                <svg class="icon-eye-off visually-hidden" width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                  <path d="M1 1l16 16M7.5 7.6A2 2 0 0 0 10.4 10.5M5.2 5.2C3 6.5 1 9 1 9s3 5 8 5a8.7 8.7 0 0 0 3.8-.9M9 4c4.1.5 6.5 3.6 7 5a11 11 0 0 1-1.3 2"/>
                </svg>
              </button>
            </div>
            <span id="reg-confirm-error" class="form-error" role="alert"></span>
          </div>

          <div class="auth-links">
            <label class="form-checkbox-group">
              <input type="checkbox" id="reg-remember" name="remember" class="form-checkbox">
              <span>Remember me</span>
            </label>
          </div>

          <button type="submit" id="reg-submit" class="btn btn-primary btn-lg">Create account</button>

        </form>

        <div class="auth-back-link">
          <a href="login.php" id="reg-to-login-link">Already have an account? Sign in</a>
        </div>

      </div>
    </div>

  </main>

  <script>
    // Plain script (no module) so it works when opened from file:// directly.
    document.addEventListener('DOMContentLoaded', function () {
      var form          = document.getElementById('register-form');
      var nameInput     = document.getElementById('reg-name');
      var emailInput    = document.getElementById('reg-email');
      var idInput       = document.getElementById('reg-student-id');
      var facultySelect = document.getElementById('reg-faculty');
      var passInput     = document.getElementById('reg-password');
      var confirmInput  = document.getElementById('reg-confirm-password');
      var rememberInput = document.getElementById('reg-remember');
      var summaryAlert  = document.getElementById('reg-summary-error');
      var submitBtn     = document.getElementById('reg-submit');
      if (!form) return;

      // Password toggles
      setupToggle('reg-pass-toggle', passInput);
      setupToggle('reg-confirm-toggle', confirmInput);

      function setupToggle(btnId, input) {
        var btn = document.getElementById(btnId);
        if (!btn || !input) return;
        btn.addEventListener('click', function () {
          var show = input.type === 'password';
          input.type = show ? 'text' : 'password';
          btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
          var eye    = btn.querySelector('.icon-eye');
          var eyeOff = btn.querySelector('.icon-eye-off');
          if (eye)    eye.classList.toggle('visually-hidden', show);
          if (eyeOff) eyeOff.classList.toggle('visually-hidden', !show);
        });
      }

      /* ── Password strength rules ── */
      var pwRules = [
        { id: 'pw-len',     test: function(p){ return p.length >= 8; } },
        { id: 'pw-upper',   test: function(p){ return /[A-Z]/.test(p); } },
        { id: 'pw-lower',   test: function(p){ return /[a-z]/.test(p); } },
        { id: 'pw-digit',   test: function(p){ return /[0-9]/.test(p); } },
        { id: 'pw-special', test: function(p){ return /[^A-Za-z0-9]/.test(p); } }
      ];

      var strengthFill  = document.getElementById('pw-strength-fill');
      var strengthLabel = document.getElementById('pw-strength-label');

      function checkPasswordRules(pw) {
        var passed = 0;
        pwRules.forEach(function(rule) {
          var el   = document.getElementById(rule.id);
          var ok   = rule.test(pw);
          var icon = el.querySelector('.pw-icon');
          if (ok) {
            el.classList.add('pass');
            el.classList.remove('fail');
            icon.innerHTML = '&#10003;';
            passed++;
          } else {
            el.classList.remove('pass');
            if (pw.length > 0) el.classList.add('fail');
            else el.classList.remove('fail');
            icon.innerHTML = '&#10005;';
          }
        });
        /* Strength bar */
        var pct = (passed / pwRules.length) * 100;
        strengthFill.style.width = pct + '%';
        if (passed <= 1)      { strengthFill.style.background = '#DC2626'; strengthLabel.textContent = pw.length ? 'Very weak' : ''; strengthLabel.style.color = '#DC2626'; }
        else if (passed <= 2) { strengthFill.style.background = '#EA580C'; strengthLabel.textContent = 'Weak';        strengthLabel.style.color = '#EA580C'; }
        else if (passed <= 3) { strengthFill.style.background = '#CA8A04'; strengthLabel.textContent = 'Fair';        strengthLabel.style.color = '#CA8A04'; }
        else if (passed <= 4) { strengthFill.style.background = '#16A34A'; strengthLabel.textContent = 'Good';        strengthLabel.style.color = '#16A34A'; }
        else                  { strengthFill.style.background = '#15803D'; strengthLabel.textContent = 'Strong';      strengthLabel.style.color = '#15803D'; }
        return passed === pwRules.length;
      }

      passInput.addEventListener('input', function() {
        checkPasswordRules(passInput.value);
        clearErr(passInput, 'reg-password-error');
      });

      function validateStudentIdField(val) {
        if (!val) return 'Student ID is required.';
        if (!/^\d{4}-\d{5}$/.test(val)) return 'Enter your student ID as year-5 numbers (e.g. 2022-00001).';
        var year = parseInt(val.slice(0, 4), 10);
        if (year < 2022) return 'Students with an ID below 2022 cannot sign up.';
        if (year > 2026) return 'Student ID year must be between 2022 and 2026.';
        return '';
      }

      idInput.addEventListener('blur', function () {
        var msg = validateStudentIdField(idInput.value.trim());
        if (msg) showErr(idInput, 'reg-student-id-error', msg);
        else clearErr(idInput, 'reg-student-id-error');
      });

      idInput.addEventListener('input', function () {
        clearErr(idInput, 'reg-student-id-error');
      });

      function showErr(field, errId, msg) {
        field.classList.add('is-error');
        field.setAttribute('aria-invalid', 'true');
        var el = document.getElementById(errId);
        if (el) { el.textContent = msg; el.classList.add('is-visible'); }
      }

      function clearErr(field, errId) {
        field.classList.remove('is-error');
        field.removeAttribute('aria-invalid');
        var el = document.getElementById(errId);
        if (el) { el.textContent = ''; el.classList.remove('is-visible'); }
      }

      form.addEventListener('submit', function (e) {
        e.preventDefault();
        // Clear errors
        summaryAlert.textContent = '';
        summaryAlert.classList.remove('is-visible');
        clearErr(nameInput,     'reg-name-error');
        clearErr(emailInput,    'reg-email-error');
        clearErr(idInput,       'reg-student-id-error');
        clearErr(facultySelect, 'reg-faculty-error');
        clearErr(passInput,     'reg-password-error');
        clearErr(confirmInput,  'reg-confirm-error');

        var hasError = false;
        var name     = nameInput.value.trim();
        var email    = emailInput.value.trim();
        var id       = idInput.value.trim();
        var faculty  = facultySelect.value;
        var pass     = passInput.value;
        var confirm  = confirmInput.value;

        if (!name)    { showErr(nameInput,     'reg-name-error',       'Full name is required.');        hasError = true; }
        if (!email)   { showErr(emailInput,    'reg-email-error',      'Email is required.');             hasError = true; }
        else if (!/^[^\s@]+@miuegypt\.edu\.eg$/i.test(email)) {
                        showErr(emailInput,    'reg-email-error',      'Use your @miuegypt.edu.eg email address.'); hasError = true; }
        var idMsg = validateStudentIdField(id);
        if (idMsg) { showErr(idInput, 'reg-student-id-error', idMsg); hasError = true; }
        if (!faculty) { showErr(facultySelect, 'reg-faculty-error',    'Please select your faculty.');   hasError = true; }
        if (!pass)    { showErr(passInput,     'reg-password-error',   'Password is required.');         hasError = true; }
        else if (!checkPasswordRules(pass)) {
                        showErr(passInput,     'reg-password-error',   'Password does not meet all requirements above.'); hasError = true; }
        if (!confirm) { showErr(confirmInput,  'reg-confirm-error',    'Please confirm your password.'); hasError = true; }
        else if (pass !== confirm) {
                        showErr(confirmInput,  'reg-confirm-error',    'Passwords do not match.');       hasError = true; }
        if (hasError) return;

        submitBtn.disabled = true;
        submitBtn.textContent = 'Creating account…';

        // Send registration to backend
        var formData = new FormData();
        formData.append('name', name);
        formData.append('email', email);
        formData.append('password', pass);
        formData.append('confirmPassword', confirm);
        formData.append('studentId', id);
        formData.append('faculty', faculty);
        formData.append('remember', (rememberInput && rememberInput.checked) ? '1' : '0');

        fetch('/includes/register-handler.php', {
          method: 'POST',
          body: formData
        })
        .then(function (res) { return res.json(); })
        .then(function (data) {
          if (data.success) {
            try {
              if (rememberInput && rememberInput.checked) {
                localStorage.setItem('campusone_remembered_email', email);
              } else {
                localStorage.removeItem('campusone_remembered_email');
              }
            } catch (err) {}
            window.location.replace(data.redirect || '/views/home.php');
          } else if (data.errors) {
            // Show field-specific errors from backend
            var fieldMap = {
              name:            { field: nameInput,     errId: 'reg-name-error' },
              email:           { field: emailInput,    errId: 'reg-email-error' },
              studentId:       { field: idInput,       errId: 'reg-student-id-error' },
              faculty:         { field: facultySelect, errId: 'reg-faculty-error' },
              password:        { field: passInput,     errId: 'reg-password-error' },
              confirmPassword: { field: confirmInput,  errId: 'reg-confirm-error' }
            };
            Object.keys(data.errors).forEach(function (key) {
              var m = fieldMap[key];
              if (m) showErr(m.field, m.errId, data.errors[key]);
            });
            submitBtn.disabled = false;
            submitBtn.textContent = 'Create account';
          } else {
            summaryAlert.textContent = data.error || 'Registration failed. Please try again.';
            summaryAlert.classList.add('is-visible');
            submitBtn.disabled = false;
            submitBtn.textContent = 'Create account';
          }
        })
        .catch(function () {
          summaryAlert.textContent = 'A network error occurred. Please try again.';
          summaryAlert.classList.add('is-visible');
          submitBtn.disabled = false;
          submitBtn.textContent = 'Create account';
        });
      });
    });
  </script>

</body>
</html>
