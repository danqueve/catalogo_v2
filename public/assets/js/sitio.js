/* Sitio público (etapa 6): galería de la ficha, filtro de la lista y "Compartir con foto". */
(() => {
  'use strict';

  const avisoEl = document.getElementById('aviso');
  let avisoTimer;
  function aviso(texto, ms = 4000) {
    if (!avisoEl) return;
    avisoEl.textContent = texto;
    avisoEl.hidden = false;
    clearTimeout(avisoTimer);
    avisoTimer = setTimeout(() => { avisoEl.hidden = true; }, ms);
  }

  /* ── Galería: deslizar con el dedo + miniaturas ─────────────────── */
  document.querySelectorAll('[data-galeria]').forEach((g) => {
    const tira = g.querySelector('.galeria-fotos');
    const botones = [...g.querySelectorAll('[data-ir]')];
    if (!tira || !botones.length) return;
    const marcar = (i) => botones.forEach((b, j) => b.setAttribute('aria-current', String(i === j)));
    botones.forEach((b) => b.addEventListener('click', () => {
      const i = Number(b.dataset.ir);
      tira.scrollTo({ left: i * tira.clientWidth, behavior: 'smooth' });
      marcar(i);
    }));
    let t;
    tira.addEventListener('scroll', () => {
      clearTimeout(t);
      t = setTimeout(() => marcar(Math.round(tira.scrollLeft / tira.clientWidth)), 60);
    }, { passive: true });
  });

  /* ── Lista de precios: filtro por texto y "solo en stock" ───────── */
  const lista = document.querySelector('[data-lista]');
  if (lista) {
    const filtro = lista.querySelector('[data-filtro]');
    const soloStock = lista.querySelector('[data-solo-stock]');
    const items = [...lista.querySelectorAll('[data-item]')];
    const grupos = [...lista.querySelectorAll('[data-grupo]')];
    const sinRes = lista.querySelector('[data-sin-resultados]');
    const normal = (s) => s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
    items.forEach((it) => { it._txt = normal(it.dataset.buscar || ''); });

    const aplicar = () => {
      const palabras = normal(filtro?.value.trim() || '').split(/\s+/).filter(Boolean);
      const stock = !!soloStock?.checked;
      let visibles = 0;
      items.forEach((it) => {
        const ok = palabras.every((p) => it._txt.includes(p)) && (!stock || it.dataset.stock === '1');
        it.hidden = !ok;
        if (ok) visibles++;
      });
      grupos.forEach((g) => { g.hidden = !g.querySelector('[data-item]:not([hidden])'); });
      if (sinRes) sinRes.hidden = visibles > 0;
    };
    filtro?.addEventListener('input', aplicar);
    soloStock?.addEventListener('change', aplicar);

    // Al abrir un producto, se baja su foto para que "Compartir" responda al instante.
    lista.addEventListener('toggle', (e) => {
      if (e.target.open) e.target.querySelectorAll('[data-compartir]').forEach(precargar);
    }, true);
  }

  /* ── Compartir con foto ─────────────────────────────────────────── *
   * Android: WhatsApp recibe la foto con el texto como descripción.
   * iPhone:  WhatsApp toma solo la foto; el texto se copia para pegarlo.
   * PC o navegador sin soporte: se abre WhatsApp Web con el texto y el link.
   * Nunca va un número del negocio: quien comparte elige contacto o estado.
   */
  const esIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) ||
                (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  const esCelular = esIOS || /Android/i.test(navigator.userAgent);
  const fotos = new WeakMap();

  function datos(btn) {
    try { return JSON.parse(btn.dataset.compartir); } catch { return null; }
  }

  function precargar(btn) {
    if (fotos.has(btn)) return fotos.get(btn);
    const d = datos(btn);
    if (!d || !d.foto || !esCelular || !navigator.canShare) return null;
    const p = fetch(d.foto, { credentials: 'same-origin' })
      .then((r) => (r.ok ? r.blob() : null))
      .then((b) => (b ? new File([b], d.archivo || 'producto.jpg', { type: b.type || 'image/jpeg' }) : null))
      .catch(() => null);
    fotos.set(btn, p);
    return p;
  }

  async function copiar(texto) {
    try { await navigator.clipboard.writeText(texto); return true; } catch { /* sigue */ }
    const ta = document.createElement('textarea');
    ta.value = texto;
    ta.setAttribute('readonly', '');
    ta.style.cssText = 'position:fixed;top:0;left:0;opacity:0';
    document.body.appendChild(ta);
    ta.select();
    let ok = false;
    try { ok = document.execCommand('copy'); } catch { ok = false; }
    ta.remove();
    return ok;
  }

  function abrirWhatsapp(texto) {
    window.open('https://wa.me/?text=' + encodeURIComponent(texto), '_blank', 'noopener');
  }

  /* Medición: cada compartida suma un evento en Meta y Google (si los píxeles están cargados). */
  function medir(btn) {
    const d = datos(btn);
    const nombre = d ? d.titulo : '';
    try { if (window.fbq) window.fbq('trackCustom', 'CompartirProducto', { content_name: nombre }); } catch { /* sin píxel */ }
    try { if (window.gtag) window.gtag('event', 'share', { method: 'whatsapp', content_type: 'producto', item_id: nombre }); } catch { /* sin etiqueta */ }
  }

  async function compartir(btn) {
    const d = datos(btn);
    if (!d) return;
    const archivo = await (precargar(btn) || Promise.resolve(null));

    try {
      if (archivo && navigator.canShare({ files: [archivo] })) {
        if (esIOS) {
          const copiado = await copiar(d.texto);
          await navigator.share({ files: [archivo] });
          aviso(copiado ? 'Texto copiado: pegalo en WhatsApp debajo de la foto.' : 'Foto enviada. El texto no se pudo copiar.', 6000);
        } else {
          await navigator.share({ files: [archivo], text: d.texto });
        }
        return;
      }
      if (navigator.share && esCelular) {
        await navigator.share({ title: d.titulo, text: d.texto });
        return;
      }
      abrirWhatsapp(d.texto);
    } catch (err) {
      if (err && err.name === 'AbortError') return; // el usuario cerró el menú de compartir
      // Si el navegador no dejó compartir (p. ej. pasó mucho tiempo desde el toque), reintento simple.
      if (await copiar(d.texto)) {
        aviso('No se pudo abrir el menú de compartir. Copiamos el texto: tocá de nuevo o pegalo en WhatsApp.', 6000);
      } else {
        abrirWhatsapp(d.texto);
      }
    }
  }

  document.querySelectorAll('[data-compartir]').forEach((btn) => {
    // En la ficha la foto se prepara apenas carga la página.
    if (!lista) precargar(btn);
    btn.addEventListener('pointerdown', () => precargar(btn), { passive: true });
    btn.addEventListener('click', async () => {
      btn.disabled = true;
      try { await compartir(btn); medir(btn); } finally { btn.disabled = false; }
    });
  });
})();
