/**
 * CLIVES Catering – Client-Side UI Enhancements
 * Password visibility toggle and live validation helpers.
 */

(function () {
  'use strict';

  // Password visibility toggle buttons
  document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
    button.addEventListener('click', function () {
      var targetId = button.getAttribute('data-toggle-password');
      var input = document.getElementById(targetId);
      if (!input) {
        return;
      }

      var isHidden = input.type === 'password';
      input.type = isHidden ? 'text' : 'password';
      button.textContent = isHidden ? 'Hide' : 'Show';
      button.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
      button.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
    });
  });

  // Live confirm-password match check
  var passwordInput = document.getElementById('password');
  var confirmInput = document.getElementById('confirm_password');
  var matchFeedback = document.getElementById('confirm-password-feedback');

  if (passwordInput && confirmInput && matchFeedback) {
    var checkMatch = function () {
      if (confirmInput.value === '') {
        matchFeedback.textContent = '';
        confirmInput.classList.remove('is-invalid');
        return;
      }
      if (passwordInput.value !== confirmInput.value) {
        matchFeedback.textContent = 'Passwords do not match.';
        confirmInput.classList.add('is-invalid');
      } else {
        matchFeedback.textContent = '';
        confirmInput.classList.remove('is-invalid');
      }
    };

    passwordInput.addEventListener('input', checkMatch);
    confirmInput.addEventListener('input', checkMatch);
  }
})();
