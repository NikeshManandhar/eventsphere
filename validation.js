/*
 * EventSphere client-side form validation.
 *
 * This is UX validation only. Every POST is still validated in PHP.
 * The script is intentionally form-aware so login and registration can
 * have different password rules while the same file can validate the rest
 * of the application forms.
 */
(() => {
    'use strict';

    const REGEX = {
        name: /^[A-Za-z]+(?:[ '-][A-Za-z]+)*$/,
        email: /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
        phone: /^\d{10}$/,
        passwordLetter: /[A-Za-z]/,
        passwordNumber: /\d/,
        passwordSpecial: /[^A-Za-z0-9\s]/
    };

    const $ = (form, selector) => form.querySelector(selector);
    const valueOf = field => field ? field.value.trim() : '';

    function clearErrors(form) {
        form.querySelectorAll('.field-error').forEach(el => el.remove());
        form.querySelectorAll('.input-error').forEach(el => {
            el.classList.remove('input-error');
            el.removeAttribute('aria-invalid');
            el.removeAttribute('aria-describedby');
        });
    }

    function showError(form, field, message) {
        if (!field) return false;

        const old = field.nextElementSibling;
        if (old?.classList.contains('field-error')) old.remove();

        const id = `${field.id || field.name || 'field'}-error`;
        field.classList.add('input-error');
        field.setAttribute('aria-invalid', 'true');
        field.setAttribute('aria-describedby', id);

        const error = document.createElement('div');
        error.id = id;
        error.className = 'field-error';
        error.setAttribute('role', 'alert');
        error.textContent = message;
        field.insertAdjacentElement('afterend', error);

        // Focus only when validation is triggered by submit. This keeps typing
        // comfortable and avoids fighting the browser while the user edits.
        field.focus({ preventScroll: false });
        return false;
    }

    function required(form) {
        for (const field of form.querySelectorAll('[required]')) {
            if (field.disabled || field.type === 'hidden') continue;

            if (field.type === 'checkbox' && !field.checked) {
                return showError(form, field, `${field.dataset.label || field.name || 'This field'} is required.`);
            }
            if (field.type === 'file' && (!field.files || !field.files.length)) {
                return showError(form, field, `${field.dataset.label || field.name || 'This file'} is required.`);
            }
            if (field.type !== 'checkbox' && field.type !== 'file' && valueOf(field) === '') {
                return showError(form, field, `${field.dataset.label || field.name || 'This field'} is required.`);
            }
        }
        return true;
    }

    function validateName(form, name, label) {
        const field = $(form, `[name="${name}"]`);
        if (!field || valueOf(field) === '') return true;
        const value = valueOf(field);
        if (value.length < 2 || value.length > 50) {
            return showError(form, field, `${label} must be between 2 and 50 characters.`);
        }
        if (!REGEX.name.test(value)) {
            return showError(form, field, `${label} can contain only letters, spaces, hyphens and apostrophes.`);
        }
        return true;
    }

    function validateEmail(form) {
        const field = $(form, '[name="email"]');
        if (!field || valueOf(field) === '') return true;
        const value = valueOf(field);
        if (value.length > 191) return showError(form, field, 'Email address must not exceed 191 characters.');
        if (!REGEX.email.test(value)) return showError(form, field, 'Please enter a valid email address.');
        return true;
    }

    function validatePhone(form) {
        const field = $(form, '[name="phone"]');
        if (!field || valueOf(field) === '') return true;
        if (!REGEX.phone.test(valueOf(field))) return showError(form, field, 'Phone number must contain exactly 10 digits.');
        return true;
    }

    function validatePassword(form) {
        const field = $(form, '[name="password"]');
        if (!field || field.value === '') return true;

        const value = field.value;
        const formType = (form.dataset.form || '').toLowerCase();
        const isRegister = formType === 'register' || form.id === 'registerForm';

        if (value.length < 8) return showError(form, field, 'Password must be at least 8 characters.');
        if (value.length > 72) return showError(form, field, 'Password must not exceed 72 characters.');
        if (!REGEX.passwordLetter.test(value)) return showError(form, field, 'Password must contain at least one letter.');
        if (!REGEX.passwordNumber.test(value)) return showError(form, field, 'Password must contain at least one number.');
        if (isRegister && !REGEX.passwordSpecial.test(value)) {
            return showError(form, field, 'Password must contain at least one special character (for example !, @ or #).');
        }
        return true;
    }

    function validateConfirmPassword(form) {
        const password = $(form, '[name="password"]');
        const confirm = $(form, '[name="confirm_password"]');
        if (!password || !confirm || confirm.value === '') return true;
        if (password.value !== confirm.value) return showError(form, confirm, 'Passwords do not match.');
        return true;
    }

    function validateFullName(form) {
        const field = $(form, '[name="full_name"]');
        if (!field || valueOf(field) === '') return true;
        const value = valueOf(field);
        if (value.length < 2 || value.length > 120) return showError(form, field, 'Full name must be between 2 and 120 characters.');
        return true;
    }

    function validateTitle(form) {
        const field = $(form, '[name="title"]');
        if (!field || valueOf(field) === '') return true;
        const value = valueOf(field);
        if (value.length < 3 || value.length > 150) return showError(form, field, 'Title must be between 3 and 150 characters.');
        return true;
    }

    function validateDescription(form) {
        const field = $(form, '[name="description"]');
        if (!field || !field.required) return true;
        if (valueOf(field).length < 20) return showError(form, field, 'Description must contain at least 20 characters.');
        return true;
    }

    function validateVenue(form) {
        const field = $(form, '[name="venue"]');
        if (!field) return true;
        if (field.required && valueOf(field) === '') return showError(form, field, 'Please enter the venue.');
        return true;
    }

    function validateEventDate(form) {
        const field = $(form, '[name="event_date"]');
        if (!field) return true;
        if (field.required && !field.value) return showError(form, field, 'Please select an event date.');
        if (field.value && field.dataset.allowPast !== 'true') {
            const selected = new Date(`${field.value}T00:00:00`);
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            if (Number.isNaN(selected.getTime())) return showError(form, field, 'Please select a valid event date.');
            if (selected < today) return showError(form, field, 'Event date cannot be in the past.');
        }
        return true;
    }

    function validateEventTime(form) {
        const field = $(form, '[name="event_time"]');
        if (!field) return true;
        if (field.required && !field.value) return showError(form, field, 'Please select an event time.');
        return true;
    }

    function validateCapacity(form) {
        const field = $(form, '[name="capacity"]');
        if (!field || field.value === '') return true;
        const number = Number(field.value);
        if (!Number.isInteger(number) || number < 1 || number > 1000000) return showError(form, field, 'Capacity must be a whole number between 1 and 1,000,000.');
        return true;
    }

    function validatePrice(form) {
        const field = $(form, '[name="price"]');
        if (!field || field.value === '') return true;
        const number = Number(field.value);
        if (!Number.isFinite(number) || number < 0 || number > 999999999) return showError(form, field, 'Please enter a valid non-negative price.');
        return true;
    }

    function validateQuantity(form) {
        const field = $(form, '[name="quantity"]');
        if (!field || field.value === '') return true;
        const number = Number(field.value);
        if (!Number.isInteger(number) || number < 1) return showError(form, field, 'Quantity must be at least 1.');
        return true;
    }

    function validateMessage(form) {
        const field = $(form, '[name="message"]');
        if (!field || !field.required) return true;
        if (valueOf(field).length < 10) return showError(form, field, 'Please enter at least 10 characters.');
        return true;
    }

    function validateSubject(form) {
        const field = $(form, '[name="subject"]');
        if (!field || !field.required) return true;
        if (valueOf(field).length < 3) return showError(form, field, 'Subject must be at least 3 characters.');
        return true;
    }

    function validateImage(form) {
        const field = $(form, 'input[type="file"]');
        if (!field || !field.files?.length) return true;
        const file = field.files[0];
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) return showError(form, field, 'Only JPG, PNG, and WebP images are allowed.');
        if (file.size > 5 * 1024 * 1024) return showError(form, field, 'Image size must not exceed 5 MB.');
        return true;
    }

    function validate(form) {
        if (form.dataset.validate === 'false') return true;
        if (!required(form)) return false;
        if (!validateName(form, 'firstname', 'First name')) return false;
        if (!validateName(form, 'lastname', 'Last name')) return false;
        if (!validateFullName(form)) return false;
        if (!validateEmail(form)) return false;
        if (!validatePhone(form)) return false;
        if (!validatePassword(form)) return false;
        if (!validateConfirmPassword(form)) return false;
        if (!validateTitle(form)) return false;
        if (!validateDescription(form)) return false;
        if (!validateVenue(form)) return false;
        if (!validateEventDate(form)) return false;
        if (!validateEventTime(form)) return false;
        if (!validateCapacity(form)) return false;
        if (!validatePrice(form)) return false;
        if (!validateQuantity(form)) return false;
        if (!validateMessage(form)) return false;
        if (!validateSubject(form)) return false;
        if (!validateImage(form)) return false;

        // Respect native constraints (min/max/pattern/type) without relying on
        // browser popups. This also catches future fields added to a form.
        if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
            const invalid = form.querySelector(':invalid');
            if (invalid) return showError(form, invalid, invalid.validationMessage || 'Please enter a valid value.');
            return false;
        }
        return true;
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('form').forEach(form => {
            if (form.dataset.validationBound === 'true') return;
            form.dataset.validationBound = 'true';
            form.addEventListener('submit', event => {
                clearErrors(form);
                if (!validate(form)) event.preventDefault();
            });
        });

        document.addEventListener('input', event => {
            const field = event.target;
            if (!(field instanceof HTMLElement) || !field.classList.contains('input-error')) return;
            field.classList.remove('input-error');
            field.removeAttribute('aria-invalid');
            field.removeAttribute('aria-describedby');
            field.nextElementSibling?.classList.contains('field-error') && field.nextElementSibling.remove();
        });
    });
})();
