/* Fórmulas de precios — espejo de app/Services/Financiacion.php.
 * Si cambia una fórmula allá, cambiarla acá (y al revés). */
'use strict';

window.Financiacion = function (cfg) {
  const P = cfg.param;
  const planes = {};
  cfg.planes.forEach((p) => { (planes[p.tipo] = planes[p.tipo] || {})[p.cantidad] = p; });
  const tarjeta = {};
  cfg.tarjeta.forEach((t) => { tarjeta[t.cantidad] = t; });

  function redondearArriba(valor, paso) {
    if (!(paso > 0)) return Math.round(valor * 100) / 100;
    return Math.ceil(Number((valor / paso).toFixed(6))) * paso;
  }
  const mult = (pct) => P.mult_base * (1 + pct);

  return {
    contadoAuto: (costo) => redondearArriba(costo * P.mult_contado, P.redondeo_contado),

    cuotaAuto(tipo, n, costo, contado) {
      if (tipo === 'tarjeta') {
        const t = tarjeta[n];
        return redondearArriba(contado * (1 + P.tarjeta_recargo) * t.coeficiente / n, P.redondeo_tarjeta);
      }
      const paso = tipo === 'mensual' ? P.redondeo_cuota_mensual : P.redondeo_cuota;
      return redondearArriba(costo * mult(planes[tipo][n].pct) / n, paso);
    },

    netoTarjeta(n, total) {
      return total - total * tarjeta[n].tasa * (1 + cfg.ivaTasa);
    },

    pesos: (v) => '$' + Math.round(v).toLocaleString('es-AR'),
    porcentaje: (v, d = 0) => (v * 100).toLocaleString('es-AR', { minimumFractionDigits: d, maximumFractionDigits: d }) + '%',
  };
};
