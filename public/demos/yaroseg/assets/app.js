/* Yaroseg Services — comportamiento del sitio.
   Todo es opcional: sin JS la página se lee completa y el WhatsApp funciona. */
(function () {
  'use strict';

  var d = document;
  d.documentElement.classList.add('js');

  function guardar(clave, valor) {
    try { sessionStorage.setItem(clave, valor); } catch (e) {}
  }
  function leido(clave) {
    try { return sessionStorage.getItem(clave); } catch (e) { return null; }
  }

  /* ------------------------------------------------ aviso de muestra */
  var aviso = d.querySelector('.aviso-demo');
  if (aviso) {
    if (leido('yaroseg-aviso') === 'no') { aviso.hidden = true; }
    var cerrarAviso = aviso.querySelector('button');
    if (cerrarAviso) {
      cerrarAviso.addEventListener('click', function () {
        aviso.hidden = true;
        guardar('yaroseg-aviso', 'no');
      });
    }
  }

  /* ------------------------------------------------ menú móvil */
  var btnMenu = d.querySelector('.menu-btn');
  var nav = d.querySelector('.nav');
  if (btnMenu && nav) {
    btnMenu.addEventListener('click', function () {
      var abierto = nav.classList.toggle('abierto');
      btnMenu.setAttribute('aria-expanded', abierto ? 'true' : 'false');
    });
    nav.addEventListener('click', function (ev) {
      if (ev.target.tagName === 'A') {
        nav.classList.remove('abierto');
        btnMenu.setAttribute('aria-expanded', 'false');
      }
    });
  }

  /* ------------------------------------------------ entrada al hacer scroll */
  var porVer = d.querySelectorAll('.rev');
  if (porVer.length) {
    if (!('IntersectionObserver' in window)) {
      for (var i = 0; i < porVer.length; i++) { porVer[i].classList.add('visto'); }
    } else {
      var obs = new IntersectionObserver(function (filas) {
        filas.forEach(function (fila) {
          if (fila.isIntersecting) {
            fila.target.classList.add('visto');
            obs.unobserve(fila.target);
          }
        });
      }, { rootMargin: '0px 0px -8% 0px', threshold: 0.06 });
      for (var j = 0; j < porVer.length; j++) { obs.observe(porVer[j]); }
    }
  }

  /* ------------------------------------------------ formulario de cotización */
  var form = d.getElementById('cotizacion');
  if (!form) { return; }

  var destino = form.getAttribute('action');
  var caja = form.parentNode;
  var avisado = false;

  function faltantes() {
    var lista = [];
    var obl = form.querySelectorAll('[data-obligatorio]');
    for (var i = 0; i < obl.length; i++) {
      if (!String(obl[i].value || '').trim()) { lista.push(obl[i]); }
    }
    return lista;
  }

  function mostrarAviso(texto) {
    var viejo = form.querySelector('.avisa');
    if (viejo) { viejo.parentNode.removeChild(viejo); }
    var p = d.createElement('p');
    p.className = 'avisa';
    p.setAttribute('role', 'status');
    p.textContent = texto;
    form.insertBefore(p, form.firstChild);
    p.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
  }

  function resumen() {
    var partes = ['SOLICITUD DE COTIZACION — YAROSEG SERVICES', ''];
    var campos = form.querySelectorAll('[data-etiqueta]');
    for (var i = 0; i < campos.length; i++) {
      var c = campos[i];
      var v = String(c.value || '').trim();
      partes.push(c.getAttribute('data-etiqueta') + ': ' + (v || '—'));
    }
    return partes.join('\n');
  }

  function gracias() {
    caja.innerHTML =
      '<div class="listo">' +
      '<div class="tic"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" ' +
      'stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" ' +
      'aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></div>' +
      '<h3>Recibido</h3>' +
      '<p>Le vamos a escribir al WhatsApp o al correo que dejó. Si lo necesita hoy, ' +
      'escríbanos directo por WhatsApp y le contestamos más rápido.</p>' +
      '<div class="acciones"><a class="btn btn-wa" href="' + form.dataset.wa + '">' +
      'Escribir por WhatsApp</a></div>' +
      '</div>';
    caja.scrollIntoView({ block: 'center', behavior: 'smooth' });
  }

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();

    var faltan = faltantes();
    if (faltan.length && !avisado) {
      avisado = true;
      mostrarAviso(
        'Falta' + (faltan.length > 1 ? 'n ' + faltan.length + ' datos' : ' 1 dato') +
        '. Si no los tiene a mano, vuelva a tocar Enviar y lo mandamos así.'
      );
      faltan[0].focus();
      return;
    }

    var boton = form.querySelector('button[type="submit"]');
    if (boton) { boton.disabled = true; boton.textContent = 'Enviando…'; }

    // enviar.php lee el cuerpo crudo con php://input y espera
    // { formulario, resumen, datos, trampa }. No acepta FormData.
    var datos = {};
    var campos = form.querySelectorAll('[data-etiqueta]');
    for (var i = 0; i < campos.length; i++) {
      datos[campos[i].name] = String(campos[i].value || '').trim();
    }
    var trampa = form.querySelector('#trampa');

    fetch(destino, {
      method: 'POST',
      headers: { 'content-type': 'application/json' },
      body: JSON.stringify({
        formulario: 'yaroseg-servicios',
        resumen: resumen(),
        datos: datos,
        trampa: trampa ? String(trampa.value || '').trim() : ''
      })
    })
      .then(function (r) { return r.json().catch(function () { return { ok: r.ok }; }); })
      .then(function (res) {
        if (res && res.ok) { gracias(); return; }
        throw new Error('rechazado');
      })
      .catch(function () {
        if (boton) { boton.disabled = false; boton.textContent = 'Enviar solicitud'; }
        mostrarAviso(
          'No se pudo enviar desde aquí. Escríbanos por WhatsApp al ' +
          (form.dataset.waVis || '') + ' y con gusto lo atendemos.'
        );
      });
  });
})();
