// ---------------- FEUILLE D'ANIMATIONS DU SITE ---------------- //

// ---------- 1. Confirmation avant envoi (suppressions) ---------- //

document.querySelectorAll('[data-confirm]').forEach(form => {
    form.addEventListener('submit', event => {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

// ---------- 2. Menu mobile du site vitrine ---------- //

const menu = document.querySelector('.menu-toggle');

if (menu) {
    menu.addEventListener('click', () => {
        const open = menu.getAttribute('aria-expanded') !== 'true';

        menu.setAttribute('aria-expanded', String(open));
        document.getElementById('site-nav').classList.toggle('open', open);
    });
}

// ---------- 3. Bouton d'impression (bilan) ---------- //

document.querySelectorAll('[data-print]').forEach(button => {
    button.addEventListener('click', () => window.print());
});