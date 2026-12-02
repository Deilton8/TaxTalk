/* TAX TALK — Bilhetes: comportamento comum (compra, QR, pagamento M-Pesa, painel). Sem scripts inline (CSP do site). */
(function () {
  'use strict';
  var d = document;
  var $ = function (s, r) { return (r || d).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || d).querySelectorAll(s)); };

  function money(v) {
    var s = (Math.round(v * 100) / 100).toFixed(2).replace('.', ',');
    return s.replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' MT';
  }

  /* 1) Página do evento: total e botão "Continuar" */
  var buy = $('[data-buy]');
  if (buy) {
    var selects = $$('select[data-price]', buy), totalEl = $('[data-total]', buy), submit = $('[data-submit]', buy);
    var recalc = function () {
      var total = 0, qty = 0;
      selects.forEach(function (s) { var n = parseInt(s.value, 10) || 0; qty += n; total += n * parseFloat(s.getAttribute('data-price')); });
      totalEl.textContent = money(total);
      submit.disabled = qty === 0;
    };
    selects.forEach(function (s) { s.addEventListener('change', recalc); });
    recalc();
  }

  /* 2) Código QR do bilhete */
  $$('[data-qr]').forEach(function (el) {
    if (window.TTQR) { try { el.appendChild(window.TTQR.svg(el.getAttribute('data-qr'), { borda: 2 })); } catch (e) { el.textContent = el.getAttribute('data-qr'); } }
  });

  /* 3) Imprimir */
  $$('[data-print]').forEach(function (b) { b.addEventListener('click', function () { window.print(); }); });

  /* 4) Painel: menu lateral e confirmações */
  var side = $('#ad-side'), burger = $('[data-nav-toggle]');
  if (side && burger) {
    var setNav = function (o) { side.classList.toggle('is-open', o); burger.setAttribute('aria-expanded', o ? 'true' : 'false'); };
    burger.addEventListener('click', function (e) { e.stopPropagation(); setNav(!side.classList.contains('is-open')); });
    d.addEventListener('click', function (e) { if (side.classList.contains('is-open') && !side.contains(e.target)) setNav(false); });
    d.addEventListener('keydown', function (e) { if (e.key === 'Escape') setNav(false); });
  }
  d.addEventListener('click', function (e) {
    var el = e.target.closest ? e.target.closest('[data-confirm]') : null;
    if (el && !window.confirm(el.getAttribute('data-confirm'))) e.preventDefault();
  });

  /* 5) Pagamento M-Pesa */
  var pay = $('#pay');
  if (pay) {
    var box = $('.bl-pay-state', pay), title = $('[data-title]', pay), text = $('[data-text]', pay);
    var retry = $('[data-retry]', pay), back = $('[data-back]', pay);
    var urlStart = pay.getAttribute('data-start'), urlStatus = pay.getAttribute('data-status'), urlDone = pay.getAttribute('data-done');
    var csrf = pay.getAttribute('data-csrf'), busy = false, pollTimer = null, pollCount = 0, finished = false;

    var show = function (state, t, msg, opts) {
      box.setAttribute('data-state', state);
      title.textContent = t; text.textContent = msg;
      retry.hidden = !(opts && opts.retry); back.hidden = !(opts && opts.back);
    };
    var success = function (redirect) {
      finished = true; clearTimeout(pollTimer);
      show('ok', 'Pagamento confirmado!', 'A abrir os seus bilhetes…');
      window.setTimeout(function () { window.location.href = redirect || urlDone; }, 900);
    };
    var poll = function () {
      if (finished) return;
      pollCount++;
      if (pollCount > 80) { show('review', 'Ainda a aguardar confirmação', 'Se já pagou, receberá os bilhetes por e-mail assim que o M-Pesa confirmar. Pode fechar esta página.', { back: true }); return; }
      fetch(urlStatus, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          if (j.status === 'paid') { success(j.redirect); return; }
          if (j.status === 'review') { show('review', 'A verificar o pagamento', 'Não pague novamente. Receberá os bilhetes por e-mail assim que o pagamento for confirmado.', { back: true }); return; }
          if (j.status === 'expired' || j.status === 'cancelled') { show('fail', 'Reserva terminada', 'O tempo de reserva terminou. Volte ao evento e escolha os bilhetes novamente.', { back: true }); return; }
          if (j.status === 'pending' && j.payment === 'failed') { show('fail', 'Pagamento não concluído', 'Pode tentar novamente.', { retry: true, back: true }); return; }
          pollTimer = setTimeout(poll, 3000);
        })
        .catch(function () { pollTimer = setTimeout(poll, 4000); });
    };
    var start = function () {
      if (busy) return;
      busy = true; finished = false; clearTimeout(pollTimer); pollCount = 0;
      show('wait', 'Confirme no seu telemóvel', 'Introduza o PIN M-Pesa quando o pedido aparecer (tem cerca de 60 segundos).');
      fetch(urlStart, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': csrf }, body: '{}' })
        .then(function (r) { return r.json().catch(function () { return { ok: false, status: 'failed', message: 'Resposta inválida do servidor.' }; }); })
        .then(function (j) {
          busy = false;
          if (j.status === 'paid') { success(j.redirect); return; }
          if (j.status === 'processing') { show('wait', 'A aguardar confirmação', j.message || 'Confirme o pagamento no seu telemóvel.'); pollTimer = setTimeout(poll, 3000); return; }
          if (j.status === 'review') { show('review', 'A verificar o pagamento', j.message || '', { back: true }); return; }
          if (j.status === 'expired') { show('fail', 'Reserva terminada', j.message || '', { back: true }); return; }
          show('fail', 'Pagamento não concluído', j.message || 'Tente novamente.', { retry: true, back: true });
        })
        .catch(function () {
          // a ligação caiu: o pagamento pode ter seguido; acompanhamos o estado
          busy = false;
          show('wait', 'A confirmar o pagamento…', 'Perdemos a ligação por instantes. Estamos a verificar o estado do seu pagamento.');
          pollTimer = setTimeout(poll, 3000);
        });
    };
    retry.addEventListener('click', start);
    if (pay.getAttribute('data-autostart') === '1') start();
  }
})();
