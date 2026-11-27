/* TAX TALK — páginas internas. Compatível com a CSP do site (sem scripts nem estilos inline). */
(function () {
  'use strict';
  var d = document;
  var $ = function (s, r) { return (r || d).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || d).querySelectorAll(s)); };
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var raf = window.requestAnimationFrame.bind(window);

  /* 1) Título: palavra a palavra (um único momento de entrada por página) */
  $$('.pg-h1').forEach(function (h) {
    if (reduce) return;
    var words = h.textContent.trim().split(/\s+/);
    h.setAttribute('aria-label', words.join(' '));
    h.textContent = '';
    words.forEach(function (w, i) {
      var o = d.createElement('span'), s = d.createElement('span');
      o.className = 'pw'; o.setAttribute('aria-hidden', 'true');
      s.className = 'w'; s.style.setProperty('--i', String(i)); s.textContent = w;
      o.appendChild(s); h.appendChild(o); h.appendChild(d.createTextNode(' '));
    });
  });

  /* Nome da idealizadora: sempre numa só linha */
  $$('.pg-h1--name').forEach(function (h) {
    var fit = function () {
      h.style.fontSize = '';
      var max = h.parentElement.clientWidth, size = parseFloat(window.getComputedStyle(h).fontSize);
      while (h.scrollWidth > max && size > 12) { size -= 0.5; h.style.fontSize = size + 'px'; }
    };
    fit();
    window.addEventListener('resize', fit);
    window.addEventListener('load', fit);
    if (d.fonts && d.fonts.ready) d.fonts.ready.then(fit);
  });

  /* 3) Linha do tempo: o fio dourado acompanha o scroll */
  var tls = $$('.pg-tl');
  if (tls.length) {
    var tick = false;
    var upd = function () {
      tick = false;
      tls.forEach(function (t) {
        var r = t.getBoundingClientRect(), p = reduce ? 1 : (window.innerHeight * 0.62 - r.top) / r.height;
        t.style.setProperty('--p', Math.min(1, Math.max(0, p)).toFixed(3));
      });
    };
    window.addEventListener('scroll', function () { if (!tick) { tick = true; raf(upd); } }, { passive: true });
    window.addEventListener('resize', upd);
    upd();
  }

  /* 4) Formulário de contacto → api/contact.php (mesmo protocolo do formulário da página inicial) */
  var form = $('#pg-form');
  if (!form) return;
  var MAIL = 'contacto@taxtalkmz.com';
  var t0 = Date.now(), last = null;
  var status = $('#pg-status'), btn = $('button[type="submit"]', form), busy = false;
  var fields = ['nome', 'email', 'mensagem', 'consent'];
  var msgs = {
    nome: 'Indique o seu nome completo.',
    email: 'Indique um endereço de e-mail válido.',
    mensagem: 'Escreva uma mensagem com pelo menos 10 caracteres.',
    consent: 'Para enviar, aceite o tratamento dos dados para lhe respondermos.'
  };
  var err = function (n, text) {
    var el = $('[data-err="' + n + '"]', form), inp = form.elements[n];
    if (el) el.textContent = text || '';
    if (inp) { if (text) inp.setAttribute('aria-invalid', 'true'); else inp.removeAttribute('aria-invalid'); }
  };
  var validate = function (v) {
    var e = {};
    if (v.nome.length < 2) e.nome = msgs.nome;
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.email) || v.email.length > 160) e.email = msgs.email;
    if (v.mensagem.length < 10) e.mensagem = msgs.mensagem;
    if (v.mensagem.length > 3000) e.mensagem = 'A mensagem é demasiado longa (máximo de 3000 caracteres).';
    if (!form.elements.consent.checked) e.consent = msgs.consent;
    return e;
  };
  var fail = function (text, withMail) {
    status.textContent = text;
    if (withMail) {
      status.appendChild(d.createTextNode(' Pode escrever-nos para '));
      var a = d.createElement('a'); a.href = 'mailto:' + MAIL + (last ? '?subject=' + encodeURIComponent('[TAX TALK] ' + (last.assunto || 'Contacto')) + '&body=' + encodeURIComponent('Nome: ' + last.nome + '\nE-mail: ' + last.email + '\nPerfil: ' + (last.perfil || '') + '\n\nMensagem: ' + last.mensagem.slice(0, 1500)) : ''); a.textContent = MAIL;
      status.appendChild(a); status.appendChild(d.createTextNode('.'));
    }
  };
  var setBusy = function (on) {
    busy = on; btn.disabled = on; btn.setAttribute('aria-busy', String(on));
    $('.pg-lb', btn).textContent = on ? 'A enviar…' : 'Enviar mensagem';
  };

  var q = new URLSearchParams(window.location.search).get('assunto');
  if (q) $$('input[name="assunto"]', form).forEach(function (r) { if (r.value === q) r.checked = true; });

  form.addEventListener('input', function (e) { if (e.target.name && fields.indexOf(e.target.name) > -1) err(e.target.name, ''); });
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (busy) return;
    status.textContent = '';
    var checked = $('input[name="assunto"]:checked', form);
    var v = {
      nome: form.elements.nome.value.trim(),
      email: form.elements.email.value.trim(),
      perfil: form.elements.perfil.value,
      assunto: checked ? checked.value : '',
      mensagem: form.elements.mensagem.value.trim(),
      website: form.elements.website.value
    };
    last = v; var errors = validate(v), first = null;
    fields.forEach(function (n) { err(n, errors[n] || ''); if (errors[n] && !first) first = form.elements[n]; });
    if (first) { first.focus(); return; }
    setBusy(true);
    // o servidor ignora envios feitos em menos de ~2,5 s (anti-spam): garante o intervalo mínimo
    var wait = Math.max(0, 2800 - (Date.now() - t0));
    setTimeout(function () {
      v.t = String(t0); v.ts = String(Date.now());
      var ctl = window.AbortController ? new AbortController() : null;
      var to = setTimeout(function () { if (ctl) ctl.abort(); }, 15000);
      fetch('/api/contact.php', {
        method: 'POST', credentials: 'same-origin', signal: ctl ? ctl.signal : undefined,
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify(v)
      }).then(function (r) {
        return r.json().catch(function () { return {}; }).then(function (j) { return { r: r, j: j }; });
      }).then(function (o) {
        if (o.r.ok && o.j && o.j.ok) {
          form.classList.add('is-ok'); form.reset(); t0 = Date.now();
          var h = $('#pg-ok-title'); if (h) { h.setAttribute('tabindex', '-1'); h.focus(); }
          return;
        }
        var es = o.j && (o.j.fields || o.j.errors);
        if (es && typeof es === 'object') {
          var f2 = null;
          fields.forEach(function (n) { if (es[n]) { err(n, String(es[n])); if (!f2) f2 = form.elements[n]; } });
          if (f2) { f2.focus(); return; }
        }
        fail(o.r.status === 429 ? 'Recebemos muitos pedidos deste dispositivo. Tente novamente dentro de alguns minutos.' : (o.j && o.j.error) || 'Não foi possível enviar a mensagem.', o.r.status !== 429);
      }).catch(function () {
        fail('Sem ligação ao servidor neste momento.', true);
      }).then(function () { clearTimeout(to); setBusy(false); });
    }, wait);
  });
  var again = $('#pg-again');
  if (again) again.addEventListener('click', function () { form.classList.remove('is-ok'); var n = form.elements.nome; if (n) n.focus(); });
})();
