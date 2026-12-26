(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  // Misma regla que el servidor: tres cifras tras un separador son miles.
  function monto(t) {
    t = t.replace(/[\s\u00a0$]|Bs\.?|USD/g, '');
    if (!/^\d[\d.,]*$/.test(t)) return null;
    var p = Math.max(t.lastIndexOf('.'), t.lastIndexOf(','));
    if (p > 0) { var d = t.slice(p + 1), ent = t.slice(0, p).replace(/\D/g, ''); t = d.length <= 2 ? ent + '.' + d : ent + d.replace(/\D/g, ''); }
    return Math.round(parseFloat(t) * 100) / 100;
  }
  function formato(n) {
    var p = n.toFixed(2).split('.');
    return p[0].replace(/\B(?=(\d{3})+$)/g, '.') + ',' + p[1];
  }
  $$('[data-eco]').forEach(function (o) {
    var c = o.closest('form').elements[o.dataset.eco];
    var ver = function () { var n = monto(c.value); o.textContent = c.value && n !== null ? formato(n) : ''; };
    c.addEventListener('input', ver); ver();
  });

  // Muestra solo las categorías del tipo elegido.
  function categorias(f, tipo) {
    var s = $('[data-categorias]', f); if (!s) return;
    if (!s._todas) { s._todas = $$('option', s); s._elegida = s.value; }
    var previa = s.value || s._elegida; s.textContent = '';
    s._todas.forEach(function (o) { if (o.dataset.tipo === tipo) s.appendChild(o); });
    s.value = previa; if (s.selectedIndex < 0) s.selectedIndex = 0;
  }
  $$('form[data-tipos]').forEach(function (f) {
    var a = function () { categorias(f, f.elements.tipo.value); };
    f.elements.tipo.addEventListener('change', a); a();
  });

  // En el teléfono, deja a la vista el día elegido.
  var tira = $('.tira'), dia = $('.tira [aria-current]');
  if (dia) tira.scrollLeft = dia.offsetLeft - (tira.clientWidth - dia.offsetWidth) / 2;

  var f = $('#f-mov');
  if (f) {
    var moneda = function (s) { var o = s.options[s.selectedIndex]; return o ? o.dataset.moneda : ''; };
    var tocado = f.elements.monto_destino.value !== '';
    var sugerir = function () {
      var n = monto(f.elements.monto.value), tc = parseFloat(f.elements.tc.value.replace(',', '.'));
      if (tocado || n === null || !tc) return;
      f.elements.monto_destino.value = (moneda(f.elements.cuenta_id) === 'USD' ? n * tc : n / tc).toFixed(2).replace('.', ',');
      f.elements.monto_destino.dispatchEvent(new Event('input'));
    };
    var ajustar = function () {
      var t = f.elements.tipo.value, tr = t === 'traspaso', usd = moneda(f.elements.cuenta_id) === 'USD';
      var cruce = tr && moneda(f.elements.cuenta_id) !== moneda(f.elements.destino_id);
      var ver = { traspaso: tr, resultado: !tr, dolar: usd && !tr, cruce: cruce };
      $$('[data-solo]', f).forEach(function (x) { x.hidden = !ver[x.dataset.solo]; });
      f.elements.monto_destino.required = cruce;
      $('[data-texto-cuenta]', f).textContent = tr ? 'Desde' : 'Cuenta';
      f.dataset.tipo = t;
      if (!tr) categorias(f, t);
      if (cruce) sugerir();
      var b = $('[data-guardar]', f); if (b) b.textContent = 'Guardar ' + t;
    };
    f.addEventListener('change', ajustar);
    f.elements.monto.addEventListener('input', function () { if (!$('[data-solo=cruce]', f).hidden) sugerir(); });
    f.elements.monto_destino.addEventListener('input', function (ev) { if (ev.isTrusted) tocado = true; });
    ajustar();
  }

  $$('input[name=color]').forEach(function (c) {
    c.addEventListener('input', function () { c.form.elements.color_tipo.checked = false; });
  });
  $$('input[name=prestamo]').forEach(function (c) {
    var d = $('[data-prestamo]', c.form), a = function () { d.hidden = !c.checked; };
    c.addEventListener('change', a); a();
  });
  $$('form').forEach(function (x) {
    x.addEventListener('submit', function (ev) {
      if (x.dataset.confirmar && !window.confirm(x.dataset.confirmar)) { ev.preventDefault(); return; }
      if (x.method === 'post' && !/a=respaldo/.test(x.action)) $$('button', x).forEach(function (b) { setTimeout(function () { b.disabled = true; }); });
    });
  });
  window.addEventListener('pageshow', function (ev) { if (ev.persisted) location.reload(); });
})();
