/* TAX TALK — ferramentas WebMCP (agentes no navegador). GERADO por tools/build-agent-files.py — não editar à mão.
   Regista ferramentas de leitura e navegação em navigator.modelContext. Sem efeitos quando o navegador não suporta WebMCP. */
(function () {
  'use strict';
  var mc = navigator.modelContext;
  if (!mc) { return; }
  var ORG = {
  "name": "TAX TALK",
  "slogan": "Conhecimento que impulsiona negócios",
  "description": "TAX TALK: conferências, debates, podcasts e formação em fiscalidade, governação corporativa, compliance e direito dos negócios. Maputo, Moçambique.",
  "url": "https://taxtalkmz.com/",
  "language": "pt-MZ",
  "email": "contacto@taxtalkmz.com",
  "location": "Maputo, Moçambique",
  "founder": "Neima Carmen Bearina Mondlane",
  "topics": [
    "Fiscalidade",
    "Governação corporativa",
    "Compliance",
    "Direito dos negócios",
    "Gestão empresarial",
    "Segurança jurídica"
  ],
  "contact_page": "https://taxtalkmz.com/contacto/",
  "newsletter_signup": "https://taxtalkmz.com/#newsletter",
  "ticket_shop": "https://taxtalkmz.com/bilhetes/"
};
  var PAGES = [
  {
    "slug": "index",
    "title": "TAX TALK | Fiscalidade e Governação Corporativa em Moçambique",
    "description": "TAX TALK: conferências, debates, podcasts e formação em fiscalidade, governação corporativa, compliance e direito dos negócios. Maputo, Moçambique.",
    "url": "https://taxtalkmz.com/",
    "markdown_url": "https://taxtalkmz.com/markdown/index.markdown"
  },
  {
    "slug": "sobre-o-projecto",
    "title": "Sobre o Projecto | TAX TALK, literacia fiscal e debate técnico em Moçambique",
    "description": "Conheça o TAX TALK: iniciativa de literacia fiscal, debate técnico e capacitação em fiscalidade, governação corporativa, compliance e direito dos negócios, em Moçambique.",
    "url": "https://taxtalkmz.com/sobre-o-projecto/",
    "markdown_url": "https://taxtalkmz.com/markdown/sobre-o-projecto.markdown"
  },
  {
    "slug": "idealizadora",
    "title": "Neima Carmen Bearina Mondlane, idealizadora do TAX TALK | Fiscalidade em Moçambique",
    "description": "Neima Carmen Bearina Mondlane, Tax Expert | Fiscalidade & Contabilidade | Mozambican Taxation | Business Developer, e idealizadora do TAX TALK. Formação, certificações, fotografias e vídeos.",
    "url": "https://taxtalkmz.com/idealizadora/",
    "markdown_url": "https://taxtalkmz.com/markdown/idealizadora.markdown"
  },
  {
    "slug": "1-edicao",
    "title": "1.ª edição do TAX TALK | Fotografias e vídeos",
    "description": "Revisite a 1.ª edição do TAX TALK, encontro de fiscalidade e debate em Moçambique: fotografia de grupo e vídeos do evento.",
    "url": "https://taxtalkmz.com/1-edicao/",
    "markdown_url": "https://taxtalkmz.com/markdown/1-edicao.markdown"
  },
  {
    "slug": "2-edicao",
    "title": "2.ª edição do TAX TALK | Palco, painéis e networking",
    "description": "Painéis, intervenções e networking da 2.ª edição do TAX TALK, “Conhecimento que impulsiona negócios”, em vídeo e fotografia.",
    "url": "https://taxtalkmz.com/2-edicao/",
    "markdown_url": "https://taxtalkmz.com/markdown/2-edicao.markdown"
  },
  {
    "slug": "contacto",
    "title": "Contacto | TAX TALK, participar, parcerias e convites",
    "description": "Contacte o TAX TALK para participar numa edição, propor uma parceria, convidar a equipa para intervir ou pedir informações. Maputo, Moçambique.",
    "url": "https://taxtalkmz.com/contacto/",
    "markdown_url": "https://taxtalkmz.com/markdown/contacto.markdown"
  },
  {
    "slug": "politica-de-privacidade",
    "title": "Política de Privacidade e Aviso Legal | TAX TALK",
    "description": "Como o TAX TALK trata os dados pessoais recolhidos no website taxtalkmz.com, o uso de cookies e o aviso legal sobre o conteúdo educativo e editorial.",
    "url": "https://taxtalkmz.com/politica-de-privacidade/",
    "markdown_url": "https://taxtalkmz.com/markdown/politica-de-privacidade.markdown"
  }
];
  function text(t) { return { content: [{ type: 'text', text: typeof t === 'string' ? t : JSON.stringify(t, null, 2) }] }; }
  function fail(t) { return { isError: true, content: [{ type: 'text', text: t }] }; }
  function find(slug) { for (var i = 0; i < PAGES.length; i++) { if (PAGES[i].slug === slug) { return PAGES[i]; } } return null; }
  var slugs = PAGES.map(function (p) { return p.slug; });
  var tools = [
    {
      name: 'get_organization_info',
      description: 'Devolve os dados do TAX TALK: descrição, áreas temáticas, fundadora, localização e contactos.',
      inputSchema: { type: 'object', properties: {}, additionalProperties: false },
      annotations: { readOnlyHint: true },
      execute: function () { return Promise.resolve(text(ORG)); }
    },
    {
      name: 'list_pages',
      description: 'Lista as páginas do website TAX TALK com título, descrição e endereço.',
      inputSchema: { type: 'object', properties: {}, additionalProperties: false },
      annotations: { readOnlyHint: true },
      execute: function () { return Promise.resolve(text(PAGES)); }
    },
    {
      name: 'get_page_content',
      description: 'Devolve o texto (Markdown) de uma página do website TAX TALK.',
      inputSchema: { type: 'object', properties: { page: { type: 'string', enum: slugs, description: 'Identificador da página.' } }, required: ['page'], additionalProperties: false },
      annotations: { readOnlyHint: true },
      execute: function (args) {
        var p = find(args && args.page);
        if (!p) { return Promise.resolve(fail('Página desconhecida. Use list_pages.')); }
        return fetch(new URL(p.markdown_url).pathname, { headers: { 'Accept': 'text/markdown' }, credentials: 'same-origin' })
          .then(function (r) { return r.ok ? r.text() : Promise.reject(new Error('HTTP ' + r.status)); })
          .then(function (t) { return text(t); })
          .catch(function () { return fail('Não foi possível obter a página.'); });
      }
    },
    {
      name: 'open_page',
      description: 'Abre uma página do website TAX TALK no navegador do utilizador (ou a bilheteira de eventos).',
      inputSchema: { type: 'object', properties: { page: { type: 'string', enum: slugs.concat(['bilhetes', 'newsletter']), description: 'Página a abrir.' } }, required: ['page'], additionalProperties: false },
      execute: function (args) {
        var p = args && args.page, url = null;
        if (p === 'bilhetes') { url = ORG.ticket_shop; }
        else if (p === 'newsletter') { url = ORG.newsletter_signup; }
        else if (find(p)) { url = find(p).url; }
        if (!url) { return Promise.resolve(fail('Página desconhecida.')); }
        window.location.href = url;
        return Promise.resolve(text('A abrir ' + url));
      }
    }
  ];
  try {
    if (typeof mc.registerTool === 'function') {
      tools.forEach(function (t) { try { mc.registerTool(t); } catch (e) { /* já registada */ } });
    } else if (typeof mc.provideContext === 'function') {
      mc.provideContext({ tools: tools });
    }
  } catch (e) { /* ignorar */ }
})();
