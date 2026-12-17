/* TAX TALK — formulário de subscrição da newsletter → api/newsletter/subscribe.php
   Sem scripts nem estilos inline (compatível com a CSP do site). Sem JavaScript, o formulário envia-se de forma clássica. */
(function () {
  'use strict';
  var d = document;
  var form = d.getElementById('nl-form');
  if (!form) return;

  var $ = function (s, r) { return (r || d).querySelector(s); };
  var status = $('.nl-status', form), btn = $('button[type="submit"]', form), label = $('.nl-lb', btn);
  var t0 = Date.now(), busy = false;
  var msgs = {
    email: 'Indique um endereço de e-mail válido.',
    consent: 'Confirme que aceita receber a newsletter.',
    net: 'Não foi possível subscrever neste momento. Tente novamente ou escreva para contacto@taxtalkmz.com.'
  };
  var fields = ['email', 'consent'];

  function err(name, text) {
    var el = $('[data-err="' + name + '"]', form), inp = form.elements[name];
    if (el) el.textContent = text || '';
    if (inp) { if (text) inp.setAttribute('aria-invalid', 'true'); else inp.removeAttribute('aria-invalid'); }
  }
  function setStatus(t) { if (status) status.textContent = t || ''; }
  function setBusy(on) {
    busy = on;
    btn.disabled = on;
    if (label) label.textContent = on ? 'A enviar…' : 'Subscrever';
  }
  function validate() {
    var e = {};
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(form.elements.email.value.trim())) e.email = msgs.email;
    if (!form.elements.consent.checked) e.consent = msgs.consent;
    return e;
  }

  form.addEventListener('input', function (e) {
    if (e.target.name && fields.indexOf(e.target.name) > -1) err(e.target.name, '');
  });
  form.addEventListener('change', function (e) {
    if (e.target.name === 'consent') err('consent', '');
  });

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    if (busy) return;
    // WebMCP (API declarativa): quando é um agente a submeter, devolve-lhe o resultado.
    var agentDone = null;
    if (ev.agentInvoked && typeof ev.respondWith === 'function') {
      ev.respondWith(new Promise(function (resolve) { agentDone = resolve; }));
    }
    function finish(msg) { if (agentDone) { agentDone(msg); agentDone = null; } }
    setStatus('');
    var errors = validate(), first = null;
    fields.forEach(function (n) {
      err(n, errors[n] || '');
      if (errors[n] && !first) first = form.elements[n];
    });
    if (first) { first.focus(); finish('Erro: ' + Object.keys(errors).map(function (k) { return errors[k]; }).join(' ')); return; }

    var payload = {
      nome: form.elements.nome.value.trim(),
      email: form.elements.email.value.trim(),
      perfil: form.elements.perfil.value,
      consent: true,
      website: form.elements.website.value,
      t: t0,
      ts: Date.now()
    };
    setBusy(true);
    fetch(form.getAttribute('data-endpoint'), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify(payload),
      credentials: 'same-origin'
    }).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (j) { return { status: r.status, body: j }; });
    }).then(function (res) {
      setBusy(false);
      if (res.body && res.body.ok) {
        var shown = $('[data-nl-email]', form);
        if (shown) shown.textContent = payload.email;
        form.classList.add('is-ok');
        form.reset();
        t0 = Date.now();
        var h = $('.nl-ok h3', form);
        if (h) { h.setAttribute('tabindex', '-1'); h.focus(); }
        finish('Pedido enviado. Foi enviado um e-mail de confirmação para ' + payload.email + '; a subscrição só fica activa depois de o utilizador clicar na ligação.');
        return;
      }
      var f = res.body && res.body.fields, f1 = null;
      if (f) {
        fields.forEach(function (n) { if (f[n]) { err(n, String(f[n])); if (!f1) f1 = form.elements[n]; } });
        if (f1) f1.focus();
      }
      if (!f1) setStatus((res.body && res.body.error) || msgs.net);
      finish('Erro: ' + ((res.body && res.body.error) || msgs.net));
    }).catch(function () {
      setBusy(false);
      setStatus(msgs.net);
      finish('Erro: ' + msgs.net);
    });
  });

  var again = $('[data-nl-again]', form);
  if (again) again.addEventListener('click', function () {
    form.classList.remove('is-ok');
    t0 = Date.now();
    form.elements.email.focus();
  });
})();
