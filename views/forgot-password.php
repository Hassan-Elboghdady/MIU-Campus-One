<?php
require_once __DIR__ . '/../utils/https.php';
enforceHttpsAndSecurityHeaders();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Forgot Password - CampusOne</title>
  <meta name="description" content="Reset your CampusOne password. Enter your MIU university email and we will send a reset link.">
  <meta name="theme-color" content="#B80008">
  <link rel="icon" type="image/svg+xml" href="../public/favicon.svg">
  <link rel="icon" type="image/x-icon" href="../public/favicon.ico">
  <link rel="apple-touch-icon" href="../public/apple-touch-icon.png">
  <meta property="og:title" content="Forgot Password - CampusOne">
  <meta property="og:description" content="Reset your CampusOne password.">
  <meta property="og:image" content="../public/images/logo.png">
  <link rel="stylesheet" href="../public/css/style.css">
  <link rel="stylesheet" href="../public/css/auth.css">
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
          <h2 class="auth-side__title">Account access<br>support.</h2>
          <p class="auth-side__sub">We will send a secure link to your MIU email to reset your password.</p>

          <ul class="auth-side__features">
            <li class="auth-side__feature">
              <span class="auth-side__feature-icon" aria-hidden="true">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                  <rect x="3" y="7" width="10" height="8" rx="1"/>
                  <path d="M5 7V5a3 3 0 0 1 6 0v2"/>
                </svg>
              </span>
              <span>Secure, time-limited reset link</span>
            </li>
            <li class="auth-side__feature">
              <span class="auth-side__feature-icon" aria-hidden="true">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M2 4l6 5 6-5"/><rect x="1" y="3" width="14" height="10" rx="1"/>
                </svg>
              </span>
              <span>Sent to your MIU university email</span>
            </li>
            <li class="auth-side__feature">
              <span class="auth-side__feature-icon" aria-hidden="true">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="2,9 6,13 14,4"/>
                </svg>
              </span>
              <span>No account details are ever revealed</span>
            </li>
          </ul>
        </div>

        <div class="auth-side__footer">
          <p>Misr International University &mdash; established 1996</p>
        </div>

      </div>
    </div>

    <!-- Right: form card -->
    <div class="auth-main">
      <div class="auth-card">

        <div class="auth-logo">
          <a href="index.php" aria-label="Go to CampusOne home">
            <img src="../public/images/logo.png" alt="Misr International University logo" width="56" height="56">
          </a>
        </div>

        <!-- Step 1: request reset link (is-active by default; JS removes it if ?step=reset) -->
        <div id="step-request" class="auth-step is-active">

          <h1 class="auth-heading">Reset your password</h1>
          <p class="auth-subtext">Enter your university email and we will send you a link to reset your password.</p>

          <div id="forgot-summary-error" class="alert alert-error" role="alert" aria-live="assertive"></div>

          <form id="forgot-form" class="auth-form" novalidate>
            <div class="form-group">
              <label for="forgot-email" class="form-label">University email</label>
              <input
                type="email"
                id="forgot-email"
                name="email"
                class="form-input"
                autocomplete="email"
                required
                aria-describedby="forgot-email-error"
                placeholder="Enter your university email">
              <span id="forgot-email-error" class="form-error" role="alert"></span>
            </div>

            <button type="submit" id="forgot-submit" class="btn btn-primary btn-lg">Send Reset Link</button>
          </form>

          <div class="auth-back-link">
            <a href="login.php" id="back-to-login-link-1">
              <svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                <polyline points="9,2 4,7 9,12"/>
              </svg>
              Back to Sign In
            </a>
          </div>

          <!-- Confirmation (shown after submit, hides form) -->
          <div id="forgot-confirm" class="auth-confirm" role="status" aria-live="polite">
            <svg class="auth-confirm__icon" viewBox="0 0 56 56" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
              <circle cx="28" cy="28" r="24"/>
              <polyline points="18,28 25,35 38,21"/>
            </svg>
            <p class="auth-confirm__title">Check your inbox</p>
            <p class="auth-confirm__text">If this email is registered, a reset link has been sent. Check your spam folder if you do not see it within a few minutes.</p>
            <a href="login.php" class="btn btn-outline" id="back-to-login-after-email">Back to Sign In</a>
          </div>

        </div>

        <!-- Step 2: OTP verification + set new password -->
        <div id="step-reset" class="auth-step">

          <h1 class="auth-heading">Set new password</h1>
          <p class="auth-subtext">Enter the 6-digit code sent to your email and choose a new password.</p>

          <div id="reset-summary-error" class="alert alert-error" role="alert" aria-live="assertive"></div>

          <form id="reset-form" class="auth-form" novalidate>

            <div class="form-group">
              <label for="reset-otp" class="form-label">Reset code</label>
              <input
                type="text"
                id="reset-otp"
                name="otp"
                class="form-input"
                autocomplete="one-time-code"
                required
                maxlength="6"
                inputmode="numeric"
                pattern="[0-9]{6}"
                aria-describedby="reset-otp-error"
                placeholder="6-digit code from your email">
              <span id="reset-otp-error" class="form-error" role="alert"></span>
            </div>

            <div class="form-group">
              <label for="reset-password" class="form-label">New password</label>
              <div class="password-wrapper">
                <input
                  type="password"
                  id="reset-password"
                  name="password"
                  class="form-input"
                  autocomplete="new-password"
                  required
                  placeholder="At least 8 characters"
                  aria-describedby="reset-password-error">
                <button type="button" id="reset-pass-toggle" class="password-toggle" aria-label="Show password">
                  <svg class="icon-eye" width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <path d="M1 9s3-5 8-5 8 5 8 5-3 5-8 5-8-5-8-5z"/><circle cx="9" cy="9" r="2"/>
                  </svg>
                  <svg class="icon-eye-off visually-hidden" width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <path d="M1 1l16 16M7.5 7.6A2 2 0 0 0 10.4 10.5M5.2 5.2C3 6.5 1 9 1 9s3 5 8 5a8.7 8.7 0 0 0 3.8-.9M9 4c4.1.5 6.5 3.6 7 5a11 11 0 0 1-1.3 2"/>
                  </svg>
                </button>
              </div>
              <span id="reset-password-error" class="form-error" role="alert"></span>
            </div>

            <div class="form-group">
              <label for="reset-confirm-password" class="form-label">Confirm new password</label>
              <div class="password-wrapper">
                <input
                  type="password"
                  id="reset-confirm-password"
                  name="confirmPassword"
                  class="form-input"
                  autocomplete="new-password"
                  required
                  placeholder="Repeat your new password"
                  aria-describedby="reset-confirm-error">
                <button type="button" id="reset-confirm-toggle" class="password-toggle" aria-label="Show password">
                  <svg class="icon-eye" width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <path d="M1 9s3-5 8-5 8 5 8 5-3 5-8 5-8-5-8-5z"/><circle cx="9" cy="9" r="2"/>
                  </svg>
                  <svg class="icon-eye-off visually-hidden" width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <path d="M1 1l16 16M7.5 7.6A2 2 0 0 0 10.4 10.5M5.2 5.2C3 6.5 1 9 1 9s3 5 8 5a8.7 8.7 0 0 0 3.8-.9M9 4c4.1.5 6.5 3.6 7 5a11 11 0 0 1-1.3 2"/>
                  </svg>
                </button>
              </div>
              <span id="reset-confirm-error" class="form-error" role="alert"></span>
            </div>

            <button type="submit" id="reset-submit" class="btn btn-primary btn-lg">Set New Password</button>
          </form>

          <div class="auth-back-link">
            <a href="login.php" id="back-to-login-link-2">
              <svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                <polyline points="9,2 4,7 9,12"/>
              </svg>
              Back to Sign In
            </a>
          </div>

          <!-- Success state -->
          <div id="reset-success" class="auth-confirm" role="status" aria-live="polite">
            <svg class="auth-confirm__icon" viewBox="0 0 56 56" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
              <circle cx="28" cy="28" r="24"/>
              <polyline points="18,28 25,35 38,21"/>
            </svg>
            <p class="auth-confirm__title">Password updated</p>
            <p class="auth-confirm__text">Your password has been changed. You can now log in with your new password.</p>
            <a href="login.php" class="btn btn-primary" id="go-login-after-reset">Go to login</a>
          </div>

        </div>

      </div>
    </div>

  </main>

  <script type="module" src="../public/js/forgot-password.js"></script>

</body>
</html>
