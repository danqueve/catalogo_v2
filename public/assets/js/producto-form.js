/* Ficha de producto: cálculo de precios en vivo, cuotas manuales y fotos. */
'use strict';

(function () {
  const form = document.getElementById('formProducto');
  const cfgEl = document.getElementById('finConfig');
  if (!form || !cfgEl || !window.Financiacion) return;

  const F = window.Financiacion(JSON.parse(cfgEl.textContent));
  const esAdmin = form.dataset.admin === '1';
  const costo = document.getElementById('fCosto');
  const contado = document.getElementById('fContado');
  const contadoInfo = document.getElementById('fContadoInfo');

  const num = (el) => {
    const v = parseFloat(String(el.value).replace(',', '.'));
    return Number.isFinite(v) ? v : null;
  };

  const planes = [...form.querySelectorAll('[data-plan]')].map((box) => ({
    box,
    tipo: box.dataset.tipo,
    n: parseInt(box.dataset.n, 10),
    input: box.querySelector('[data-cuota]'),
    flag: box.querySelector('[data-manual]'),
    meta: box.querySelector('[data-meta]'),
    revert: box.querySelector('[data-revert]'),
  }));

  const valores = () => {
    const c = num(costo);
    if (c === null || c <= 0) return null;
    const ctAuto = F.contadoAuto(c);
    const ctMan = num(contado);
    return { c, ctAuto, ct: ctMan && ctMan > 0 ? ctMan : ctAuto, ctMan };
  };

  function marcar(p, manual) {
    p.flag.value = manual ? '1' : '0';
    p.box.classList.toggle('is-manual', manual);
  }

  function recalcular() {
    const v = valores();
    if (!v) {
      contado.placeholder = 'Automático';
      contadoInfo.textContent = '';
      planes.forEach((p) => { if (p.flag.value !== '1') p.input.value = ''; p.meta.textContent = ''; });
      return;
    }
    contado.placeholder = String(v.ctAuto);
    contadoInfo.textContent = v.ctMan && v.ctMan > 0 && Math.abs(v.ctMan - v.ctAuto) >= 0.005
      ? 'Fijado a mano (automático ' + F.pesos(v.ctAuto) + ')'
      : 'Automático: ' + F.pesos(v.ctAuto);

    planes.forEach((p) => {
      const auto = F.cuotaAuto(p.tipo, p.n, v.c, v.ct);
      if (p.flag.value !== '1') p.input.value = auto;
      const cuota = num(p.input) ?? auto;
      const total = cuota * p.n;
      let meta = 'Total ' + F.pesos(total);
      if (esAdmin) {
        if (p.tipo === 'tarjeta') {
          const neto = F.netoTarjeta(p.n, total);
          const dif = neto - v.ct;
          meta += ' · Neto ' + F.pesos(neto) + ' (' + (dif >= 0 ? '+' : '−') + F.pesos(Math.abs(dif)) + ' vs contado)';
        } else {
          const g = total / v.c - 1;
          meta += ' · Ganancia ' + F.porcentaje(g) + ' · ' + F.porcentaje(g / p.n, 1) + '/' + (p.tipo === 'semanal' ? 'sem' : 'mes');
        }
      }
      p.meta.textContent = meta;
      p.box.title = p.flag.value === '1' ? 'Fijada a mano. Automático: ' + F.pesos(auto) : '';
    });
  }

  // Mostrar / ocultar un plan en este producto (no cambia el cálculo, solo si se ofrece).
  form.querySelectorAll('[data-mostrar]').forEach((cb) => {
    cb.addEventListener('change', () => cb.closest('[data-plan]').classList.toggle('is-oculto', !cb.checked));
  });
  form.querySelectorAll('[data-mostrar-todos]').forEach((btn) => {
    btn.addEventListener('click', () => {
      form.querySelectorAll('[data-mostrar]').forEach((cb) => { cb.checked = true; cb.closest('[data-plan]').classList.remove('is-oculto'); });
    });
  });

  costo.addEventListener('input', recalcular);
  contado.addEventListener('input', recalcular);

  if (esAdmin) {
    planes.forEach((p) => {
      p.input.addEventListener('input', () => {
        const v = valores();
        const auto = v ? F.cuotaAuto(p.tipo, p.n, v.c, v.ct) : null;
        const escrito = num(p.input);
        // Si escribe justo el valor automático, deja de ser manual.
        marcar(p, escrito !== null && (auto === null || Math.abs(escrito - auto) >= 0.005));
        recalcular();
      });
      if (p.revert) p.revert.addEventListener('click', () => { marcar(p, false); recalcular(); });
    });
    const todo = form.querySelector('[data-todo-auto]');
    if (todo) todo.addEventListener('click', () => { contado.value = ''; planes.forEach((p) => marcar(p, false)); recalcular(); });
  }

  recalcular();
})();

/* ── Fotos: se achican en el navegador antes de subir (rápido aunque sean de 10 MB) ── */
(function () {
  const input = document.querySelector('[data-fotos]');
  const preview = document.querySelector('[data-fotos-preview]');
  if (!input) return;
  const LADO = 2000;

  async function achicar(file) {
    if (!/^image\/(jpeg|png|webp)$/.test(file.type) || !window.createImageBitmap) return file;
    try {
      const bmp = await createImageBitmap(file, { imageOrientation: 'from-image' });
      const escala = Math.min(1, LADO / Math.max(bmp.width, bmp.height));
      if (escala === 1 && file.size < 2.5 * 1024 * 1024) return file;
      const canvas = document.createElement('canvas');
      canvas.width = Math.round(bmp.width * escala);
      canvas.height = Math.round(bmp.height * escala);
      const ctx = canvas.getContext('2d');
      ctx.fillStyle = '#fff';
      ctx.fillRect(0, 0, canvas.width, canvas.height);
      ctx.drawImage(bmp, 0, 0, canvas.width, canvas.height);
      const blob = await new Promise((ok) => canvas.toBlob(ok, 'image/jpeg', 0.9));
      if (!blob) return file;
      return new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' });
    } catch (e) {
      return file; // si el navegador no puede, se sube la original y la achica el servidor
    }
  }

  input.addEventListener('change', async () => {
    const max = parseInt(input.dataset.max, 10) || 4;
    let files = [...input.files];
    if (files.length > max) {
      alert('Podés agregar hasta ' + max + ' foto(s) más. Se toman las primeras ' + max + '.');
      files = files.slice(0, max);
    }
    preview.innerHTML = '';
    files.forEach((f) => {
      const img = document.createElement('img');
      img.src = URL.createObjectURL(f);
      img.alt = '';
      const fig = document.createElement('figure');
      fig.className = 'adm-foto';
      fig.appendChild(img);
      preview.appendChild(fig);
    });
    if (typeof DataTransfer === 'undefined') return;
    const dt = new DataTransfer();
    for (const f of files) dt.items.add(await achicar(f));
    input.files = dt.files;
  });
})();
