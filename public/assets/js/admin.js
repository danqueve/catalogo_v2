'use strict';

// Menú lateral en celular
(function () {
  const btn = document.querySelector('[data-menu-toggle]');
  const nav = document.querySelector('[data-menu]');
  if (!btn || !nav) return;
  btn.addEventListener('click', () => nav.classList.toggle('is-open'));
  document.addEventListener('click', (e) => {
    if (nav.classList.contains('is-open') && !nav.contains(e.target) && !btn.contains(e.target)) {
      nav.classList.remove('is-open');
    }
  });
})();

// Confirmación en botones con data-confirmar="¿Seguro?"
document.querySelectorAll('[data-confirmar]').forEach((el) => {
  el.addEventListener('click', (e) => {
    if (!confirm(el.dataset.confirmar)) e.preventDefault();
  });
});

// Los avisos de éxito se ocultan solos; los de error y advertencia quedan.
document.querySelectorAll('.adm-alert--ok').forEach((el) => {
  setTimeout(() => { el.style.transition = 'opacity .4s'; el.style.opacity = '0'; setTimeout(() => el.remove(), 400); }, 4000);
});
