'use strict';

document.addEventListener('submit', event => {
    const message = event.target.dataset.confirm;
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

document.addEventListener('change', event => {
    if (event.target.matches('select[data-auto-submit]')) {
        event.target.form.requestSubmit();
    }
});

document.querySelector('[data-menu]')?.addEventListener('click', event => {
    const toggle = event.currentTarget;
    const menu = document.getElementById(toggle.getAttribute('aria-controls'));
    toggle.setAttribute('aria-expanded', String(menu.classList.toggle('show')));
});
