import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

// Stop forms being sent twice when someone clicks Save/Log in again while the
// page is still loading. A second POST would carry an old CSRF token and fail
// with "419 Page Expired". Applies to every POST form in the app.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form.method.toLowerCase() !== 'post') {
        return;
    }

    if (form.dataset.submitting) {
        event.preventDefault();
        return;
    }

    form.dataset.submitting = 'true';
    form.querySelectorAll('button[type="submit"], button:not([type])').forEach((button) => {
        button.disabled = true;
        button.classList.add('opacity-60', 'cursor-wait');
    });
});

// If the browser restores a page from its back/forward cache, re-enable its forms.
window.addEventListener('pageshow', (event) => {
    if (!event.persisted) {
        return;
    }

    document.querySelectorAll('form[data-submitting]').forEach((form) => {
        delete form.dataset.submitting;
        form.querySelectorAll('button').forEach((button) => {
            button.disabled = false;
            button.classList.remove('opacity-60', 'cursor-wait');
        });
    });
});
