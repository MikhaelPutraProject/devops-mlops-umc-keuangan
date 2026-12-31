// src/assets/js/login.js
// Interaksi halaman Login (toggle password & cegah double-submit) tanpa inline JS

(function () {
    'use strict';

    const toggleBtn = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('passwordInput');
    const eyeIcon = document.getElementById('eyeIcon');

    if (toggleBtn && passwordInput) {
        toggleBtn.addEventListener('click', function () {
            const showPlain = passwordInput.getAttribute('type') === 'password';
            passwordInput.setAttribute('type', showPlain ? 'text' : 'password');
            toggleBtn.setAttribute('aria-pressed', showPlain ? 'true' : 'false');
            if (eyeIcon) {
                eyeIcon.classList.toggle('bi-eye', !showPlain);
                eyeIcon.classList.toggle('bi-eye-slash', showPlain);
            }
        });
    }

    const loginForm = document.getElementById('loginForm');
    const submitBtn = document.getElementById('btnLoginSubmit');
    if (loginForm && submitBtn) {
        loginForm.addEventListener('submit', function () {
            submitBtn.setAttribute('disabled', 'disabled');
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Memverifikasi...';
        });
    }
})();
