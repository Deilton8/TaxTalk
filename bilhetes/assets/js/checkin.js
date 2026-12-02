/* TAX TALK — Portaria: validação de entradas por código ou câmara (QR). */
(function () {
  'use strict';
  var d = document, $ = function (s) { return d.querySelector(s); };
  var form = $('#ck-form'); if (!form) return;
  var input = $('#ck-code'), eventSel = $('#ck-event'), result = $('#ck-result'), hist = $('#ck-hist'), counter = $('#ck-count');
  var csrf = d.body.getAttribute('data-csrf'), url = form.getAttribute('data-url'), busy = false, last = '', lastAt = 0, count = 0;

  function paint(cls, title, line) {
    result.className = 'ck-result ' + cls;
    result.innerHTML = '';
    var s = d.createElement('strong'); s.textContent = title; result.appendChild(s);
    if (line) { var p = d.createElement('span'); p.textContent = line; result.appendChild(p); }
  }
  function beep(ok) {
    try {
      var C = window.AudioContext || window.webkitAudioContext; if (!C) return;
      var c = new C(), o = c.createOscillator(), g = c.createGain();
      o.frequency.value = ok ? 880 : 220; g.gain.value = 0.08; o.connect(g); g.connect(c.destination); o.start(); o.stop(c.currentTime + (ok ? 0.12 : 0.35));
    } catch (e) { /* sem som */ }
    if (navigator.vibrate) navigator.vibrate(ok ? 60 : [120, 60, 120]);
  }
  function log(ok, code, msg) {
    var li = d.createElement('li');
    var a = d.createElement('span'); a.textContent = code; var b = d.createElement('span'); b.textContent = msg;
    li.appendChild(a); li.appendChild(b); hist.insertBefore(li, hist.firstChild);
    while (hist.children.length > 12) hist.removeChild(hist.lastChild);
  }

  function validate(code) {
    code = (code || '').trim(); if (!code || busy) return;
    busy = true; paint('', 'A validar…', '');
    fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': csrf }, body: JSON.stringify({ code: code, event_id: eventSel ? eventSel.value : '0' }) })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        busy = false;
        if (!j.ok && !j.state) { paint('is-bad', 'Erro', j.error || 'Tente novamente.'); beep(false); return; }
        var t = j.ticket ? (j.ticket.type_name + ' · ' + j.ticket.buyer_name) : '';
        if (j.state === 'ok') { count++; counter.textContent = count; paint('is-ok', 'ENTRADA AUTORIZADA', t); beep(true); log(true, j.code, 'OK'); }
        else if (j.state === 'used') { paint('is-used', 'JÁ UTILIZADO', (t ? t + ' · ' : '') + 'entrou às ' + (j.ticket.checked_in_local || '')); beep(false); log(false, j.code, 'repetido'); }
        else if (j.state === 'void') { paint('is-bad', 'BILHETE ANULADO', t); beep(false); log(false, j.code, 'anulado'); }
        else if (j.state === 'wrong_event') { paint('is-bad', 'OUTRO EVENTO', j.ticket ? j.ticket.event_title : ''); beep(false); log(false, j.code, 'outro evento'); }
        else { paint('is-bad', 'CÓDIGO INVÁLIDO', 'Bilhete não encontrado.'); beep(false); log(false, code, 'inválido'); }
        input.value = ''; input.focus();
      })
      .catch(function () { busy = false; paint('is-bad', 'Sem ligação', 'Verifique a internet e tente de novo.'); });
  }
  form.addEventListener('submit', function (e) { e.preventDefault(); validate(input.value); });

  /* Câmara (BarcodeDetector: Chrome/Edge em Android e computadores) */
  var video = $('#ck-video'), camBtn = $('#ck-cam'), stream = null, timer = null, detector = null;
  if (camBtn && 'BarcodeDetector' in window && navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
    camBtn.hidden = false;
    camBtn.addEventListener('click', function () {
      if (stream) { stop(); return; }
      detector = new window.BarcodeDetector({ formats: ['qr_code'] });
      navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false }).then(function (s) {
        stream = s; video.srcObject = s; video.hidden = false; video.play(); camBtn.textContent = 'Parar câmara';
        timer = setInterval(scan, 350);
      }).catch(function () { paint('is-bad', 'Câmara indisponível', 'Autorize o acesso à câmara ou escreva o código.'); });
    });
  }
  function stop() {
    clearInterval(timer); if (stream) stream.getTracks().forEach(function (t) { t.stop(); });
    stream = null; video.hidden = true; camBtn.textContent = 'Ler QR com a câmara';
  }
  function scan() {
    if (busy || !video.videoWidth) return;
    detector.detect(video).then(function (codes) {
      if (!codes.length) return;
      var v = codes[0].rawValue, now = Date.now();
      if (v === last && now - lastAt < 4000) return;   // evita ler o mesmo bilhete várias vezes seguidas
      last = v; lastAt = now; validate(v);
    }).catch(function () { /* ignora */ });
  }
})();
