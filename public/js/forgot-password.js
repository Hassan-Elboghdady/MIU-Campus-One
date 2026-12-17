/**
 * forgot-password.js — Wired to backend OTP flow
 *
 * Step 1: Enter email → POST /includes/forgot-password-handler.php
 *         Shows confirmation + reveals the OTP / new-password step.
 *
 * Step 2: Enter OTP + new password → POST /includes/reset-password-handler.php
 *         Shows success message.
 */

import {
  renderFooter,
  initPublicMenuToggle,
} from './common.js';

document.addEventListener('DOMContentLoaded', function () {
  renderFooter();
  initPublicMenuToggle();

  var step1 = document.getElementById('step-request');
  var step2 = document.getElementById('step-reset');
  if (!step1 || !step2) return;

  initRequestStep();
  initResetStep();

  // ---------- Step 1: Request OTP ----------
  function initRequestStep() {
    var form       = document.getElementById('forgot-form');
    var emailInput = document.getElementById('forgot-email');
    var emailError = document.getElementById('forgot-email-error');
    var confirmEl  = document.getElementById('forgot-confirm');
    var summaryEl  = document.getElementById('forgot-summary-error');
    var submitBtn  = document.getElementById('forgot-submit');
    if (!form) return;

    var prefillEmail = new URLSearchParams(window.location.search).get('email');
    if (prefillEmail && emailInput && !emailInput.value) {
      emailInput.value = prefillEmail;
    }

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      clearErr(emailInput, emailError);
      if (summaryEl) { summaryEl.textContent = ''; summaryEl.classList.remove('is-visible'); }

      var email = emailInput.value.trim();
      if (!email) { showErr(emailInput, emailError, 'Email is required.'); return; }
      if (!/^[^\s@]+@(miuegypt|miu)\.edu\.eg$/i.test(email)) {
        showErr(emailInput, emailError, 'Use your @miuegypt.edu.eg or @miu.edu.eg email.');
        return;
      }

      submitBtn.disabled = true;
      submitBtn.textContent = 'Sending…';

      var formData = new FormData();
      formData.append('email', email);

      fetch('/includes/forgot-password-handler.php', {
        method: 'POST',
        body: formData
      })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Send Reset Link';
        if (data.success) {
          // Hide the email form, show the "check inbox" message
          form.classList.add('visually-hidden');
          if (confirmEl) confirmEl.classList.add('is-active');
          // Also show step 2 (OTP + new password)
          step1.classList.remove('is-active');
          step2.classList.add('is-active');
        } else {
          if (summaryEl) {
            summaryEl.textContent = data.error || 'Something went wrong. Please try again.';
            summaryEl.classList.add('is-visible');
          }
        }
      })
      .catch(function () {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Send Reset Link';
        if (summaryEl) {
          summaryEl.textContent = 'A network error occurred. Please try again.';
          summaryEl.classList.add('is-visible');
        }
      });
    });
  }

  // ---------- Step 2: Verify OTP + Set new password ----------
  function initResetStep() {
    var form         = document.getElementById('reset-form');
    var otpInput     = document.getElementById('reset-otp');
    var otpError     = document.getElementById('reset-otp-error');
    var passInput    = document.getElementById('reset-password');
    var passError    = document.getElementById('reset-password-error');
    var confirmInput = document.getElementById('reset-confirm-password');
    var confirmError = document.getElementById('reset-confirm-error');
    var successEl    = document.getElementById('reset-success');
    var summaryEl    = document.getElementById('reset-summary-error');
    var submitBtn    = document.getElementById('reset-submit');
    if (!form) return;

    setupPasswordToggle('reset-pass-toggle', passInput);
    setupPasswordToggle('reset-confirm-toggle', confirmInput);

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      clearErr(otpInput, otpError);
      clearErr(passInput, passError);
      clearErr(confirmInput, confirmError);
      if (summaryEl) { summaryEl.textContent = ''; summaryEl.classList.remove('is-visible'); }
      var hasError = false;

      var otp     = otpInput ? otpInput.value.trim() : '';
      var pass    = passInput ? passInput.value : '';
      var confirm = confirmInput ? confirmInput.value : '';

      if (!otp) { showErr(otpInput, otpError, 'Reset code is required.'); hasError = true; }
      else if (!/^\d{6}$/.test(otp)) { showErr(otpInput, otpError, 'Enter the 6-digit code from your email.'); hasError = true; }

      if (!pass) { showErr(passInput, passError, 'New password is required.'); hasError = true; }
      else if (pass.length < 8) { showErr(passInput, passError, 'Password must be at least 8 characters.'); hasError = true; }

      if (!confirm) { showErr(confirmInput, confirmError, 'Please confirm your password.'); hasError = true; }
      else if (pass !== confirm) { showErr(confirmInput, confirmError, 'Passwords do not match.'); hasError = true; }

      if (hasError) return;

      submitBtn.disabled = true;
      submitBtn.textContent = 'Saving…';

      var formData = new FormData();
      formData.append('otp', otp);
      formData.append('newPassword', pass);
      formData.append('confirmPassword', confirm);

      fetch('/includes/reset-password-handler.php', {
        method: 'POST',
        body: formData
      })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (data.success) {
          form.classList.add('visually-hidden');
          if (successEl) successEl.classList.add('is-active');
        } else if (data.errors) {
          if (data.errors.otp) showErr(otpInput, otpError, data.errors.otp);
          if (data.errors.newPassword) showErr(passInput, passError, data.errors.newPassword);
          if (data.errors.confirmPassword) showErr(confirmInput, confirmError, data.errors.confirmPassword);
          submitBtn.disabled = false;
          submitBtn.textContent = 'Set New Password';
        } else {
          if (summaryEl) {
            summaryEl.textContent = data.error || 'Something went wrong. Please try again.';
            summaryEl.classList.add('is-visible');
          }
          submitBtn.disabled = false;
          submitBtn.textContent = 'Set New Password';
        }
      })
      .catch(function () {
        if (summaryEl) {
          summaryEl.textContent = 'A network error occurred. Please try again.';
          summaryEl.classList.add('is-visible');
        }
        submitBtn.disabled = false;
        submitBtn.textContent = 'Set New Password';
      });
    });
  }

  // ---------- Helpers ----------
  function showErr(field, errorEl, msg) {
    if (field) {
      field.classList.add('is-error');
      field.setAttribute('aria-invalid', 'true');
    }
    if (errorEl) {
      errorEl.textContent = msg;
      errorEl.classList.add('is-visible');
    }
  }

  function clearErr(field, errorEl) {
    if (field) {
      field.classList.remove('is-error');
      field.removeAttribute('aria-invalid');
    }
    if (errorEl) {
      errorEl.textContent = '';
      errorEl.classList.remove('is-visible');
    }
  }

  function setupPasswordToggle(toggleId, input) {
    var btn = document.getElementById(toggleId);
    if (!btn || !input) return;
    btn.addEventListener('click', function () {
      var isHidden = input.type === 'password';
      input.type = isHidden ? 'text' : 'password';
      btn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
      var eye    = btn.querySelector('.icon-eye');
      var eyeOff = btn.querySelector('.icon-eye-off');
      if (eye) eye.classList.toggle('visually-hidden', isHidden);
      if (eyeOff) eyeOff.classList.toggle('visually-hidden', !isHidden);
    });
  }
});
