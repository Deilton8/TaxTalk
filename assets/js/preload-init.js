/* TAX TALK — decide, antes de a página aparecer, se mostra o ecrã de boas-vindas: 1 vez por sessão
   e nunca em navegação automatizada (testes, agentes), para não os atrasar. */
(function () {
  try {
    if (navigator.webdriver) { return; }
    if (sessionStorage.getItem('tt-welcome') === '1') { return; }
    document.documentElement.className += ' tt-preload';
  } catch (e) { /* sem sessionStorage: não mostra */ }
})();
