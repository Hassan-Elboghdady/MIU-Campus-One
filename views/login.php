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
  <title>Login - CampusOne</title>
  <meta name="description" content="Log in to CampusOne with your Misr International University email to access the campus map, maintenance reports and Lost &amp; Found.">
  <meta name="theme-color" content="#B80008">
  <link rel="icon" type="image/svg+xml" href="../public/favicon.svg">
  <link rel="icon" type="image/x-icon" href="../public/favicon.ico">
  <link rel="apple-touch-icon" href="../public/apple-touch-icon.png">
  <meta property="og:title" content="Login - CampusOne">
  <meta property="og:description" content="Log in to CampusOne, the campus app for Misr International University.">
  <meta property="og:image" content="../public/images/logo.png">
  <link rel="stylesheet" href="../public/css/style.css">
  <link rel="stylesheet" href="../public/css/auth.css">
</head>
<body>
  <a class="skip-link" href="#main">Skip to content</a>

  <main id="main" class="auth-page">

    <!-- Left: image panel -->
    <div class="auth-side">
      <img src="../public/images/campus_hero.png" alt="" class="auth-side__img">
      <div class="auth-side__content">
        <a href="index.php" class="auth-side__logo" aria-label="Go to CampusOne home">
          <img src="../public/images/logo.png" alt="" width="44" height="44">
          <span style="font-weight:800;font-size:20px;color:#fff;">CampusOne</span>
        </a>
        <h2 class="auth-side__title">Your campus,<br>all in one place.</h2>
        <p class="auth-side__sub">Navigate the MIU campus, report maintenance issues and manage Lost &amp; Found - all from one secure login.</p>
      </div>
    </div>

    <!-- Right: login form -->
    <div class="auth-main">
      <div class="auth-card">

        <div class="auth-logo">
          <a href="index.php" aria-label="Go to CampusOne home">
            <img src="../public/images/logo.png" alt="Misr International University logo" width="56" height="56">
          </a>
        </div>

        <h1 class="auth-heading">Welcome back</h1>
        <p class="auth-subtext">Log in with your MIU university email address.</p>

        <div id="login-summary-error" class="alert alert-error" role="alert" aria-live="assertive"></div>

        <form id="login-form" class="auth-form" novalidate>

          <div class="form-group">
            <label for="login-email" class="form-label">
              University email
              <span class="required-mark" aria-hidden="true">*</span>
            </label>
            <input
              type="email"
              id="login-email"
              name="email"
              class="form-input"
              autocomplete="email"
              required
              aria-describedby="login-email-error"
              placeholder="yourname@miuegypt.edu.eg">
            <span id="login-email-error" class="form-error" role="alert"></span>
          </div>

          <div class="form-group">
            <label for="login-password" class="form-label">
              Password
              <span class="required-mark" aria-hidden="true">*</span>
            </label>
            <div class="password-wrapper">
              <input
                type="password"
                id="login-password"
                name="password"
                class="form-input"
                autocomplete="current-password"
                required
                aria-describedby="login-password-error">
              <button type="button" id="login-pass-toggle" class="password-toggle" aria-label="Show password">
                <svg class="icon-eye" width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                  <path d="M1 9s3-5 8-5 8 5 8 5-3 5-8 5-8-5-8-5z"/><circle cx="9" cy="9" r="2"/>
                </svg>
                <svg class="icon-eye-off visually-hidden" width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                  <path d="M1 1l16 16M7.5 7.6A2 2 0 0 0 10.4 10.5M5.2 5.2C3 6.5 1 9 1 9s3 5 8 5a8.7 8.7 0 0 0 3.8-.9M9 4c4.1.5 6.5 3.6 7 5a11 11 0 0 1-1.3 2"/>
                </svg>
              </button>
            </div>
            <span id="login-password-error" class="form-error" role="alert"></span>
          </div>

          <div class="auth-links">
            <label class="form-checkbox-group">
              <input type="checkbox" id="login-remember" name="remember" class="form-checkbox">
              <span>Remember me</span>
            </label>
            <a href="forgot-password.php" id="forgot-password-link">Forgot password?</a>
          </div>

          <button type="submit" id="login-submit" class="btn btn-primary btn-lg">Login</button>

        </form>

        <div class="auth-links" style="justify-content:center;margin-block-start:var(--space-5);">
          <a href="index.php" id="back-to-home-link">
            <svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display:inline;vertical-align:middle;">
              <polyline points="9,2 4,7 9,12"/>
            </svg>
            Back to home
          </a>
        </div>

        <div class="auth-back-link">
          <a href="register.php" id="go-to-register-link">New student? Create an account</a>
        </div>

        <?php if (getenv('APP_ENV') !== 'production'): ?>
          <div id="dev-hint" class="dev-hint" aria-label="Developer test accounts">
            <p class="dev-hint__title">Test Accounts</p>
            <div class="dev-hint__row"><span class="dev-hint__badge dev-hint__badge--student">Student</span><code>student@miuegypt.edu.eg</code> / <code>student123</code></div>
            <div class="dev-hint__row"><span class="dev-hint__badge dev-hint__badge--staff">Maint. Staff</span><code>a.hassan@miu.edu.eg</code> / <code>staff123</code></div>
            <div class="dev-hint__row"><span class="dev-hint__badge dev-hint__badge--staff">Manager</span><code>manager@miuegypt.edu.eg</code> / <code>manager123</code></div>
            <div class="dev-hint__row"><span class="dev-hint__badge dev-hint__badge--staff">L&amp;F Manager</span><code>manager.lostfound@miuegypt.edu.eg</code> / <code>lostfound2026</code></div>
            <div class="dev-hint__row"><span class="dev-hint__badge dev-hint__badge--staff">L&F Staff</span><code>lf.staff1@miuegypt.edu.eg</code> / <code>lf2026</code></div>
            <div class="dev-hint__row"><span class="dev-hint__badge dev-hint__badge--staff">Admin</span><code>admin@miuegypt.edu.eg</code> / <code>admin123</code></div>
          </div>
        <?php endif; ?>

      </div>
    </div>

  </main>

  <script>
    (function () {
      // Password toggle
      var passInput  = document.getElementById('login-password');
      var passToggle = document.getElementById('login-pass-toggle');
      if (passToggle && passInput) {
        passToggle.addEventListener('click', function () {
          var show = passInput.type === 'password';
          passInput.type = show ? 'text' : 'password';
          passToggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
          var eye    = passToggle.querySelector('.icon-eye');
          var eyeOff = passToggle.querySelector('.icon-eye-off');
          if (eye)    eye.classList.toggle('visually-hidden', show);
          if (eyeOff) eyeOff.classList.toggle('visually-hidden', !show);
        });
      }

      // Form elements
      var form       = document.getElementById('login-form');
      var emailInput = document.getElementById('login-email');
      var emailError = document.getElementById('login-email-error');
      var summaryEl  = document.getElementById('login-summary-error');
      var submitBtn  = document.getElementById('login-submit');
      var passError  = document.getElementById('login-password-error');
      var rememberInput = document.getElementById('login-remember');

      // Restore remembered email
      try {
        var rememberedEmail = localStorage.getItem('campusone_remembered_email');
        if (rememberedEmail && emailInput && rememberInput) {
          emailInput.value = rememberedEmail;
          rememberInput.checked = true;
        }
      } catch (err) {}

      function showErr(field, errorEl, message) {
        field.classList.add('is-error');
        field.setAttribute('aria-invalid', 'true');
        errorEl.textContent = message;
        errorEl.classList.add('is-visible');
      }

      function clearErr(field, errorEl) {
        field.classList.remove('is-error');
        field.removeAttribute('aria-invalid');
        errorEl.textContent = '';
        errorEl.classList.remove('is-visible');
      }

      if (form) {
        form.addEventListener('submit', function (e) {
          e.preventDefault();
          summaryEl.textContent = '';
          summaryEl.classList.remove('is-visible');

          var email    = emailInput ? emailInput.value.trim() : '';
          var password = passInput  ? passInput.value         : '';
          var hasError = false;

          clearErr(emailInput, emailError);
          clearErr(passInput, passError);

          if (!email) {
            showErr(emailInput, emailError, 'Email is required.');
            hasError = true;
          } else if (!/^[^\s@]+@(miuegypt|miu)\.edu\.eg$/i.test(email)) {
            showErr(emailInput, emailError, 'Use your @miuegypt.edu.eg or @miu.edu.eg email.');
            hasError = true;
          }

          if (!password) {
            showErr(passInput, passError, 'Password is required.');
            hasError = true;
          }
          if (hasError) return;

          submitBtn.disabled = true;
          submitBtn.textContent = 'Signing in…';

          // Send credentials to backend
          var formData = new FormData();
          formData.append('email', email);
          formData.append('password', password);
          formData.append('remember', (rememberInput && rememberInput.checked) ? '1' : '0');

          fetch('/includes/login-handler.php', {
            method: 'POST',
            body: formData
          })
          .then(function (res) { return res.json(); })
          .then(function (data) {
            if (data.success) {
              // Handle "remember email"
              try {
                if (rememberInput && rememberInput.checked) {
                  localStorage.setItem('campusone_remembered_email', email);
                } else {
                  localStorage.removeItem('campusone_remembered_email');
                }
              } catch (err) {}
              // Redirect to role-specific home page
              window.location.replace(data.redirect || '/views/home.php');
            } else {
              summaryEl.textContent = data.error || 'Incorrect email or password. Please try again.';
              summaryEl.classList.add('is-visible');
              submitBtn.disabled = false;
              submitBtn.textContent = 'Login';
            }
          })
          .catch(function () {
            summaryEl.textContent = 'A network error occurred. Please try again.';
            summaryEl.classList.add('is-visible');
            submitBtn.disabled = false;
            submitBtn.textContent = 'Login';
          });
        });
      }
    })();
  </script>

</body>
</html>
