/* TAX TALK — ecrã de boas-vindas: aguarda as fontes e o carregamento da página, mostra a animação durante
   o tempo mínimo e levanta a cortina. Seguro: limite máximo de 7 s, restaura sempre o scroll e o foco. */
(function () {
  'use strict';
  var root = document.documentElement, el = document.getElementById('tt-preloader');
  if (!el) { root.classList.remove('tt-preload'); return; }
  if (!root.classList.contains('tt-preload')) { if (el.parentNode) { el.parentNode.removeChild(el); } return; }

  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var MIN = reduce ? 900 : 1500;       // tempo mínimo (ms) com o texto de boas-vindas visível
  var MAX = 7000;                      // nunca prender o visitante mais do que isto
  var started = 0, textStarted = 0, loaded = document.readyState === 'complete', finished = false, timers = [];
  var siblings = [];

  function later(fn, ms) { var t = setTimeout(fn, ms); timers.push(t); return t; }
  function setInert(on) {
    if (on) {
      for (var i = 0; i < document.body.children.length; i++) {
        var c = document.body.children[i];
        if (c !== el && !c.hasAttribute('inert')) { c.setAttribute('inert', ''); siblings.push(c); }
      }
    } else {
      siblings.forEach(function (c) { c.removeAttribute('inert'); });
      siblings = [];
    }
  }
  function cleanup() {
    if (finished) { return; }
    finished = true;
    timers.forEach(clearTimeout);
    root.classList.remove('tt-preload');
    setInert(false);
    try { sessionStorage.setItem('tt-welcome', '1'); } catch (e) { /* ignorar */ }
    if (el.parentNode) { el.parentNode.removeChild(el); }
  }
  function leave() {
    if (finished || el.classList.contains('is-leaving')) { return; }
    el.classList.add('is-done');
    later(function () {
      el.classList.add('is-leaving');
      later(function () {
        el.classList.add('is-lifting');
        root.classList.remove('tt-preload');     // liberta o scroll e arranca a animação do hero
        later(cleanup, reduce ? 520 : 1050);
      }, reduce ? 150 : 300);
    }, 320);
  }
  function check() {
    if (!textStarted || !loaded) { return; }
    var wait = Math.max(0, MIN - (Date.now() - textStarted));
    later(leave, wait);
  }
  function begin() {                       // barras do logótipo e filete de progresso: arrancam já
    if (started) { return; }
    started = Date.now();
    el.classList.add('is-ready');
  }
  function startText() {                   // texto: só depois das fontes da marca (sem troca de letra à vista)
    if (textStarted) { return; }
    textStarted = Date.now();
    el.classList.add('is-text');
    check();
  }

  setInert(true);
  window.addEventListener('load', function () { loaded = true; check(); });
  window.addEventListener('pageshow', function (e) { if (e.persisted) { cleanup(); } });
  later(cleanup, MAX);                                         // limite absoluto

  // espera pelas fontes da marca (evita a troca de tipo de letra à vista); no máximo 1 s
  var fontsReady = (document.fonts && document.fonts.load)
    ? Promise.race([
        Promise.all([document.fonts.load('700 1em "Playfair Display"'), document.fonts.load('600 1em Montserrat')]).catch(function () {}),
        new Promise(function (r) { setTimeout(r, 1000); })
      ])
    : Promise.resolve();
  begin();
  fontsReady.then(function () { later(startText, reduce ? 0 : Math.max(0, 380 - (Date.now() - started))); });
})();
