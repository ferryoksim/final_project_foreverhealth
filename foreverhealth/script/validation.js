document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    function setFieldError(input, message) {
        if (!input) return;
        const group = input.closest('.form-group');
        const errEl = group ? group.querySelector('.field-error') : null;
        if (message) {
            input.classList.add('is-invalid');
            if (errEl) errEl.textContent = message;
        } else {
            input.classList.remove('is-invalid');
            if (errEl) errEl.textContent = '';
        }
    }

    function isValidEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) && email.length <= 150;
    }

    function isValidPassword(password) {
        // Minimal 8 karakter, minimal 1 huruf dan 1 angka
        return password.length >= 8 && /[A-Za-z]/.test(password) && /[0-9]/.test(password);
    }

    // Validasi Form Register
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        const nameInput = registerForm.querySelector('[name="name"]');
        const emailInput = registerForm.querySelector('[name="email"]');
        const passInput = registerForm.querySelector('[name="password"]');
        const confirmInput = registerForm.querySelector('[name="confirm_password"]');

        function validateRegister() {
            let valid = true;

            const nameVal = nameInput.value.trim();
            if (nameVal.length < 3 || nameVal.length > 100) {
                setFieldError(nameInput, 'Nama harus terdiri dari 3 sampai 100 karakter.');
                valid = false;
            } else {
                setFieldError(nameInput, '');
            }

            const emailVal = emailInput.value.trim();
            if (!isValidEmail(emailVal)) {
                setFieldError(emailInput, 'Masukkan alamat email yang valid (maks. 150 karakter).');
                valid = false;
            } else {
                setFieldError(emailInput, '');
            }

            const passVal = passInput.value;
            if (!isValidPassword(passVal)) {
                setFieldError(passInput, 'Password minimal 8 karakter dan mengandung minimal 1 huruf serta 1 angka.');
                valid = false;
            } else {
                setFieldError(passInput, '');
            }

            const confirmVal = confirmInput.value;
            if (confirmVal !== passVal || confirmVal === '') {
                setFieldError(confirmInput, 'Konfirmasi password tidak cocok dengan password.');
                valid = false;
            } else {
                setFieldError(confirmInput, '');
            }

            return valid;
        }

        [nameInput, emailInput, passInput, confirmInput].forEach(function (el) {
            if (el) {
                el.addEventListener('input', validateRegister);
            }
        });

        registerForm.addEventListener('submit', function (e) {
            if (!validateRegister()) {
                e.preventDefault();
            }
        });
    }

    // Validasi Form Login
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        const emailInput = loginForm.querySelector('[name="email"]');
        const passInput = loginForm.querySelector('[name="password"]');

        function validateLogin() {
            let valid = true;

            const emailVal = emailInput.value.trim();
            if (!isValidEmail(emailVal)) {
                setFieldError(emailInput, 'Format email tidak valid.');
                valid = false;
            } else {
                setFieldError(emailInput, '');
            }

            const passVal = passInput.value;
            if (passVal.length < 8) {
                setFieldError(passInput, 'Password minimal 8 karakter.');
                valid = false;
            } else {
                setFieldError(passInput, '');
            }

            return valid;
        }

        [emailInput, passInput].forEach(function (el) {
            if (el) {
                el.addEventListener('input', validateLogin);
            }
        });

        loginForm.addEventListener('submit', function (e) {
            if (!validateLogin()) {
                e.preventDefault();
            }
        });
    }
});
