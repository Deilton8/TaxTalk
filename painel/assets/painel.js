/* TAX TALK — Painel da newsletter. Sem dependências; compatível com a política de segurança (CSP) do painel. */
(function () {
  'use strict';
  var d = document, root = d.documentElement;
  root.classList.add('js');
  var $ = function (s, r) { return (r || d).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || d).querySelectorAll(s)); };
  var csrf = d.body.getAttribute('data-csrf') || '';

  /* 1) Menu lateral em ecrãs pequenos */
  var side = $('#pn-side'), burger = $('[data-nav-toggle]');
  if (side && burger) {
    var setNav = function (open) {
      side.classList.toggle('is-open', open);
      burger.setAttribute('aria-expanded', open ? 'true' : 'false');
    };
    burger.addEventListener('click', function (e) { e.stopPropagation(); setNav(!side.classList.contains('is-open')); });
    d.addEventListener('click', function (e) { if (side.classList.contains('is-open') && !side.contains(e.target)) setNav(false); });
    d.addEventListener('keydown', function (e) { if (e.key === 'Escape') setNav(false); });
  }

  /* 2) Confirmações antes de acções destrutivas */
  d.addEventListener('click', function (e) {
    var el = e.target.closest ? e.target.closest('[data-confirm]') : null;
    if (el && !window.confirm(el.getAttribute('data-confirm'))) { e.preventDefault(); return; }
    var sel = e.target.closest ? e.target.closest('[data-confirm-select]') : null;
    if (sel) {
      var parts = sel.getAttribute('data-confirm-select').split('|');
      var form = sel.form, action = form && form.elements.action ? form.elements.action.value : '';
      if (action === '') { e.preventDefault(); window.alert('Escolha primeiro uma acção.'); return; }
      if (action === parts[0] && !window.confirm(parts.slice(1).join('|'))) e.preventDefault();
    }
  });

  /* 3) Seleccionar todos (lista de subscritores) */
  var all = $('[data-check-all]');
  if (all) {
    all.addEventListener('change', function () {
      $$('input[name="ids[]"]').forEach(function (c) { c.checked = all.checked; });
    });
  }

  /* 4) Editor de campanhas */
  var form = $('#camp-form');
  if (form) {
    var ed = $('[data-editor]', form), src = $('#ed-src', form), frame = $('#preview'), tools = $('.pn-ed-tools', form);
    var sourceMode = false, timer = null;
    ed.innerHTML = src.value;

    var sync = function () { if (!sourceMode) src.value = ed.innerHTML; };
    var exec = function (cmd, val) { ed.focus(); d.execCommand(cmd, false, val || null); sync(); schedule(); };

    var preview = function () {
      if (!frame) return;
      sync();
      var fd = new FormData();
      fd.append('_csrf', csrf);
      fd.append('subject', form.elements.subject.value);
      fd.append('preheader', form.elements.preheader.value);
      fd.append('body_html', src.value);
      fetch(form.getAttribute('data-preview-url'), { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.text(); })
        .then(function (t) { frame.srcdoc = t; })
        .catch(function () { frame.srcdoc = '<p style="font-family:sans-serif;padding:1rem">Não foi possível gerar a pré-visualização.</p>'; });
    };
    var schedule = function () { clearTimeout(timer); timer = setTimeout(preview, 900); };

    ed.addEventListener('input', function () { sync(); schedule(); });
    src.addEventListener('input', schedule);
    form.elements.subject.addEventListener('input', schedule);
    form.elements.preheader.addEventListener('input', schedule);

    // colar sempre como texto simples (evita HTML sujo vindo do Word / sites)
    ed.addEventListener('paste', function (e) {
      var cd = e.clipboardData || window.clipboardData;
      if (!cd) return;
      e.preventDefault();
      d.execCommand('insertText', false, cd.getData('text/plain') || cd.getData('text'));
    });

    tools.addEventListener('mousedown', function (e) { if (e.target.closest('button')) e.preventDefault(); });
    tools.addEventListener('click', function (e) {
      var b = e.target.closest('button');
      if (!b) return;
      if (b.hasAttribute('data-ins')) {
        if (sourceMode) { var s = src, a = s.selectionStart; s.value = s.value.slice(0, a) + b.getAttribute('data-ins') + s.value.slice(s.selectionEnd); schedule(); return; }
        exec('insertText', b.getAttribute('data-ins'));
        return;
      }
      var cmd = b.getAttribute('data-cmd');
      if (cmd === 'source') {
        if (!sourceMode) { sync(); root.classList.add('ed-source'); sourceMode = true; }
        else { ed.innerHTML = src.value; root.classList.remove('ed-source'); sourceMode = false; }
        b.setAttribute('aria-pressed', sourceMode ? 'true' : 'false');
        return;
      }
      if (sourceMode) return;
      if (cmd === 'h2' || cmd === 'h3' || cmd === 'p' || cmd === 'blockquote') exec('formatBlock', '<' + cmd + '>');
      else if (cmd === 'link') {
        var url = window.prompt('Endereço da ligação (comece por https://, mailto: ou tel:)', 'https://');
        if (url === null) return;
        url = url.trim();
        if (!/^(https?:\/\/|mailto:|tel:)/i.test(url)) { window.alert('Endereço inválido. Use https://… , mailto:… ou tel:…'); return; }
        exec('createLink', url);
      }
      else if (cmd === 'hr') exec('insertHorizontalRule');
      else if (cmd === 'clear') { exec('removeFormat'); exec('formatBlock', '<p>'); }
      else exec(cmd);
    });

    form.addEventListener('submit', function () { if (!sourceMode) src.value = ed.innerHTML; });
    var pb = $('[data-preview]', form);
    if (pb) pb.addEventListener('click', preview);
    preview();
  }

  /* 5) Envio em lotes (página do relatório) */
  var run = $('#runner');
  if (run) {
    var id = run.getAttribute('data-id'), url = run.getAttribute('data-url');
    var bar = $('[data-bar]', run), msg = $('[data-msg]', run), btn = $('[data-run-btn]', run);
    var running = false, idle = 0;

    var setMsg = function (t) { if (msg) msg.textContent = t || ''; };
    var setText = function (sel, v) { $$(sel).forEach(function (el) { el.textContent = v; }); };
    var update = function (j) {
      var s = j.stats, done = s.sent + s.failed + s.skipped, pct = s.total > 0 ? Math.floor(done * 100 / s.total) : 0;
      if (bar) bar.style.width = pct + '%';
      var pbar = $('[role=progressbar]', run); if (pbar) pbar.setAttribute('aria-valuenow', pct);
      setText('[data-pct]', pct + '%'); setText('[data-done]', done); setText('[data-total]', s.total);
      ['sent', 'failed', 'opened', 'clicked', 'total'].forEach(function (k) { setText('[data-stat="' + k + '"]', s[k]); });
      var st = $('[data-status] .pn-badge'); if (st && j.label) st.textContent = j.label;
    };
    var stop = function (t) {
      running = false; setMsg(t);
      if (btn) btn.disabled = false;
    };
    var step = function () {
      if (!running) return;
      var fd = new FormData(); fd.append('id', id); fd.append('_csrf', csrf);
      fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json().catch(function () { return { ok: false, error: 'Resposta inválida do servidor.' }; }); })
        .then(function (j) {
          if (!j.ok) { stop(j.error || 'Erro ao enviar.'); return; }
          update(j);
          if (j.status === 'sent') { stop('Envio concluído.'); setTimeout(function () { window.location.href = 'report.php?id=' + id; }, 1200); return; }
          if (j.status !== 'sending') { stop(''); return; }
          if (j.limited) { stop('Limite de envios por hora atingido. O envio continua sozinho se o cron estiver activo; caso contrário, volte mais tarde e clique em «Continuar envio».'); return; }
          idle = (j.batch.sent + j.batch.failed === 0) ? idle + 1 : 0;
          if (idle >= 5) { stop('Sem progresso. Clique em «Continuar envio» para tentar novamente.'); return; }
          setMsg('A enviar… não feche esta página.');
          setTimeout(step, idle ? 2000 : 300);
        })
        .catch(function () { stop('Falha de ligação. Clique em «Continuar envio» para tentar novamente.'); });
    };
    var start = function () {
      if (running) return;
      running = true; idle = 0;
      if (btn) btn.disabled = true;
      setMsg('A enviar… não feche esta página.');
      step();
    };
    if (btn) btn.addEventListener('click', start);
    if (run.getAttribute('data-run') === '1' && run.getAttribute('data-sending') === '1') start();
  }
})();
