/* Lista de precios del panel: filtro instantáneo, ver ganancia, ocultar costo,
   imprimir y edición rápida del costo. */
'use strict';

(function () {
  const tabla = document.getElementById('tablaLista');

  // ── Preferencias que se recuerdan en este navegador ──
  const pref = {
    leer: (k) => { try { return localStorage.getItem(k) === '1'; } catch (e) { return false; } },
    guardar: (k, v) => { try { localStorage.setItem(k, v ? '1' : '0'); } catch (e) { /* sin storage */ } },
  };
  [['[data-ver-ganancia]', 'lista.ganancia', 'ver-ganancia'], ['[data-ocultar-costo]', 'lista.sinCosto', 'sin-costo']].forEach(([sel, clave, clase]) => {
    const cb = document.querySelector(sel);
    if (!cb || !tabla) return;
    cb.checked = pref.leer(clave);
    tabla.classList.toggle(clase, cb.checked);
    cb.addEventListener('change', () => { tabla.classList.toggle(clase, cb.checked); pref.guardar(clave, cb.checked); });
  });

  const imprimir = document.querySelector('[data-imprimir]');
  if (imprimir) imprimir.addEventListener('click', () => window.print());

  if (!tabla) return;

  // ── Filtro instantáneo por nombre o código ──
  const filtro = document.querySelector('[data-filtro-rapido]');
  if (filtro) {
    filtro.addEventListener('input', () => {
      const q = filtro.value.trim().toLowerCase();
      tabla.querySelectorAll('tbody[data-grupo]').forEach((grupo) => {
        let visibles = 0;
        grupo.querySelectorAll('tr[data-id]').forEach((tr) => {
          const ok = q === '' || tr.dataset.nombre.includes(q);
          tr.hidden = !ok;
          if (ok) visibles++;
        });
        grupo.hidden = visibles === 0;
      });
    });
  }

  // ── Edición rápida del costo ──
  const csrf = tabla.dataset.csrf;
  const base = tabla.dataset.url;

  tabla.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-editar-costo]');
    if (!btn || btn.querySelector('input')) return;
    const tr = btn.closest('tr');
    const span = btn.querySelector('[data-celda="costo"]');
    const original = span.textContent;
    const input = document.createElement('input');
    input.type = 'number';
    input.min = '0';
    input.step = '0.01';
    input.value = btn.dataset.valor;
    input.className = 'adm-lista-input';
    input.setAttribute('aria-label', 'Nuevo costo');
    span.hidden = true;
    btn.appendChild(input);
    input.focus();
    input.select();

    let terminado = false;
    const cerrar = (texto) => {
      terminado = true;
      input.remove();
      span.textContent = texto;
      span.hidden = false;
    };

    async function guardar() {
      if (terminado) return;
      const valor = input.value.trim();
      if (valor === '' || Number(valor) === Number(btn.dataset.valor)) { cerrar(original); return; }
      terminado = true;
      input.disabled = true;
      const datos = new FormData();
      datos.append('_csrf', csrf);
      datos.append('costo', valor);
      try {
        const r = await fetch(base + '/' + tr.dataset.id + '/costo', { method: 'POST', body: datos, credentials: 'same-origin' });
        const j = await r.json();
        if (!r.ok || !j.ok) throw new Error(j.error || 'No se pudo guardar.');
        btn.dataset.valor = valor;
        input.remove();
        span.hidden = false;
        Object.entries(j.fila).forEach(([celda, texto]) => {
          const el = tr.querySelector('[data-celda="' + celda + '"]');
          if (el) el.textContent = texto;
        });
        tr.classList.remove('is-guardado');
        void tr.offsetWidth; // reinicia la animación
        tr.classList.add('is-guardado');
      } catch (err) {
        alert(err.message);
        cerrar(original);
      }
    }

    input.addEventListener('keydown', (ev) => {
      if (ev.key === 'Enter') { ev.preventDefault(); guardar(); }
      if (ev.key === 'Escape') { cerrar(original); }
    });
    input.addEventListener('blur', guardar);
  });
})();
