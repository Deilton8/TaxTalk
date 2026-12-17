#!/usr/bin/env python3
"""
TAX TALK — gera os ficheiros para agentes de IA a partir das páginas HTML e de tools/site-data.json:

  markdown/<pagina>.markdown        versão em Markdown de cada página (servida com "Accept: text/markdown")
  llms.txt / llms-full.txt          resumo do site e conteúdo completo, para modelos de linguagem
  .well-known/mcp/server-card.json  cartão do servidor MCP (endpoint /mcp)
  api/mcp/site.json                 dados lidos pelo servidor MCP (api/mcp.php)
  assets/js/webmcp.js               ferramentas WebMCP registadas no navegador
  <páginas>.html                    telefone / sameAs no JSON-LD e ligações <link rel="alternate"> (idempotente)

Uso (na pasta do site):   python3 tools/build-agent-files.py
Requer: Python 3 + beautifulsoup4 + markdownify   (pip install beautifulsoup4 markdownify)
Depois de editar texto das páginas OU de preencher "telephone" / "same_as" em tools/site-data.json,
volte a executar e envie os ficheiros gerados para o alojamento.
"""
import json, os, re, sys
from urllib.parse import urljoin
from bs4 import BeautifulSoup
from markdownify import markdownify

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
os.chdir(ROOT)
D = json.load(open('tools/site-data.json', encoding='utf-8'))
SITE = D['site_url'].rstrip('/')


def read(p):
    return open(p, encoding='utf-8').read()


def write(p, s):
    d = os.path.dirname(p)
    if d:
        os.makedirs(d, exist_ok=True)
    open(p, 'w', encoding='utf-8', newline='\n').write(s)


def meta(soup, name):
    t = soup.find('meta', attrs={'name': name}) or soup.find('meta', attrs={'property': name})
    return (t.get('content') or '').strip() if t else ''


# ---------------------------------------------------------------- Markdown
DROP = ['script', 'style', 'noscript', 'svg', 'button', 'form', 'input', 'select', 'textarea', 'dialog', 'iframe',
        'video', 'audio', 'canvas', 'picture', 'img', 'template']


def to_markdown(html, page_url):
    soup = BeautifulSoup(html, 'html.parser')
    main = soup.find('main') or soup.body
    for t in main.find_all(DROP):
        t.decompose()
    for t in main.find_all(attrs={'aria-hidden': 'true'}):
        t.decompose()
    for t in main.find_all(attrs={'hidden': True}):
        t.decompose()
    for t in main.find_all(class_=re.compile(r'\bsr-only\b')):
        t.decompose()
    for a in main.find_all('a', href=True):
        h = a['href']
        if h.startswith('javascript:'):
            a.unwrap()
            continue
        a['href'] = urljoin(page_url, h)
    # espaços: texto numa só linha dentro de cada nó; títulos sem ênfase
    from bs4 import NavigableString
    for t in main.find_all(string=True):
        if isinstance(t, NavigableString) and not t.find_parent('pre'):
            t.replace_with(re.sub(r'\s+', ' ', str(t)))
    for h in main.find_all(re.compile(r'^h[1-6]$')):
        for e in h.find_all(['em', 'i', 'strong', 'b']):
            e.unwrap()
    for t in main.find_all(['span', 'small', 'label']):
        t.insert_after(' ')
    for t in main.find_all(['div', 'section', 'article', 'header', 'footer', 'nav', 'figure', 'figcaption', 'aside', 'dl', 'dt', 'dd', 'tr', 'details', 'summary']):
        t.insert_before('\n\n')
        t.append('\n\n')
    md = markdownify(str(main), heading_style='ATX', bullets='-')
    lines = [l.rstrip() for l in md.splitlines()]
    out, seen_short = [], set()
    for l in lines:
        if not l.strip():
            if out and out[-1] == '':
                continue
            out.append('')
            continue
        # elimina linhas curtas repetidas (carrosséis / faixas animadas duplicadas)
        key = l.strip()
        if len(key) < 70 and not key.startswith('#') and key in seen_short:
            continue
        seen_short.add(key)
        out.append(l)
    text = '\n'.join(out).strip()
    return re.sub(r'\n{3,}', '\n\n', text) + '\n'


pages = []
for p in D['pages']:
    html = read(p['file'])
    soup = BeautifulSoup(html, 'html.parser')
    title = (soup.title.string or '').strip() if soup.title else p['label']
    desc = meta(soup, 'description')
    url = SITE + p['path']
    body = to_markdown(html, url)
    md = f"# {title}\n\n> {desc}\n\nURL: {url}\n\n---\n\n{body}"
    write(f"markdown/{p['slug']}.markdown", md)
    pages.append(dict(p, title=title, description=desc, url=url, markdown_url=f"{SITE}/markdown/{p['slug']}.markdown", body=body))

# ---------------------------------------------------------------- llms.txt
L = [f"# {D['name']}", '', f"> {D['description']}", '',
     f"{D['name']} é uma iniciativa de partilha de conhecimento, debate técnico e formação em fiscalidade, governação corporativa, compliance e direito dos negócios, "
     f"idealizada por {D['founder']} e sediada em {D['address']['locality']}, Moçambique. O website está em português (pt-MZ). "
     f"Cada página também está disponível em Markdown: envie o cabeçalho `Accept: text/markdown` ou use o endereço `{SITE}/markdown/<página>.markdown`.", '',
     '## Páginas principais', '']
for p in pages[:6]:
    L.append(f"- [{p['label']}]({p['url']}): {p['description']}")
L += ['', '## Informação legal', '']
for p in pages[6:]:
    L.append(f"- [{p['label']}]({p['url']}): {p['description']}")
L += ['', '## Serviços e ligações úteis', '']
for e in D['extra_links']:
    L.append(f"- [{e['label']}]({SITE}{e['path']}): {e['description']}")
L += ['', '## Para agentes de IA', '',
      f"- [Servidor MCP (só leitura)]({SITE}{D['mcp_endpoint']}): ferramentas para obter informação da organização, listar e ler páginas e pesquisar no site.",
      f"- [Cartão do servidor MCP]({SITE}/.well-known/mcp/server-card.json): descrição do servidor MCP.",
      f"- [Conteúdo completo em texto]({SITE}/llms-full.txt): todas as páginas num só ficheiro.",
      '', '## Contacto', '', f"- E-mail: {D['email']}"]
if D.get('telephone'):
    L.append(f"- Telefone: {D['telephone']}")
L += [f"- Localização: {D['address']['locality']}, Moçambique", '']
write('llms.txt', '\n'.join(L))

F = [f"# {D['name']} — conteúdo completo", '', f"> {D['description']}", '']
for p in pages:
    F += [f"\n\n<!-- Fonte: {p['url']} -->", '', f"# {p['title']}", '', f"URL: {p['url']}", '', p['body']]
write('llms-full.txt', '\n'.join(F).strip() + '\n')

# ---------------------------------------------------------------- tools + MCP
org = {
    'name': D['name'], 'slogan': D['slogan'], 'description': D['description'], 'url': SITE + '/', 'language': D['language'],
    'email': D['email'], 'telephone': D.get('telephone') or None, 'sameAs': D.get('same_as') or [],
    'location': f"{D['address']['locality']}, Moçambique", 'founder': D['founder'], 'topics': D['topics'],
    'contact_page': SITE + '/contacto/', 'newsletter_signup': SITE + '/#newsletter', 'ticket_shop': SITE + '/bilhetes/',
}
org = {k: v for k, v in org.items() if v not in (None, [], '')}
page_list = [{'slug': p['slug'], 'title': p['title'], 'label': p['label'], 'description': p['description'], 'url': p['url'], 'markdown_url': p['markdown_url']} for p in pages]
write('api/mcp/site.json', json.dumps({'organization': org, 'pages': page_list}, ensure_ascii=False, indent=2) + '\n')

tools = [
    {'name': 'get_organization_info', 'title': 'Informação da organização',
     'description': 'Devolve os dados do TAX TALK: descrição, áreas temáticas, fundadora, localização e contactos.',
     'inputSchema': {'type': 'object', 'properties': {}, 'additionalProperties': False}},
    {'name': 'list_pages', 'title': 'Listar páginas',
     'description': 'Lista as páginas do website (título, descrição, endereço HTML e endereço Markdown).',
     'inputSchema': {'type': 'object', 'properties': {}, 'additionalProperties': False}},
    {'name': 'get_page', 'title': 'Ler uma página',
     'description': 'Devolve o texto (Markdown) de uma página do website.',
     'inputSchema': {'type': 'object', 'properties': {'page': {'type': 'string', 'enum': [p['slug'] for p in pages], 'description': 'Identificador da página.'}}, 'required': ['page'], 'additionalProperties': False}},
    {'name': 'search_site', 'title': 'Pesquisar no website',
     'description': 'Pesquisa palavras no conteúdo das páginas e devolve excertos com a ligação.',
     'inputSchema': {'type': 'object', 'properties': {'query': {'type': 'string', 'minLength': 2, 'maxLength': 120, 'description': 'Texto a pesquisar.'}}, 'required': ['query'], 'additionalProperties': False}},
]
card = {
    'name': 'taxtalkmz-site', 'version': '1.0.0', 'title': f"{D['name']} — informação do website",
    'description': f"Servidor MCP público e só de leitura do website {D['name']}: informação da organização, páginas e pesquisa de conteúdo.",
    'serverInfo': {'name': 'taxtalkmz-site', 'title': D['name'], 'version': '1.0.0'},
    'protocolVersion': '2025-06-18',
    'endpoint': SITE + D['mcp_endpoint'],
    'transport': {'type': 'streamable-http', 'endpoint': SITE + D['mcp_endpoint']},
    'capabilities': {'tools': {'listChanged': False}, 'resources': {'subscribe': False, 'listChanged': False}},
    'authentication': {'required': False, 'schemes': []},
    'documentationUrl': SITE + '/llms.txt',
    'instructions': 'Servidor só de leitura. Comece por get_organization_info ou list_pages; use get_page para ler uma página e search_site para pesquisar.',
    'tools': [{'name': t['name'], 'title': t['title'], 'description': t['description']} for t in tools],
}
write('.well-known/mcp/server-card.json', json.dumps(card, ensure_ascii=False, indent=2) + '\n')

# ---------------------------------------------------------------- WebMCP (navegador)
js = r"""/* TAX TALK — ferramentas WebMCP (agentes no navegador). GERADO por tools/build-agent-files.py — não editar à mão.
   Regista ferramentas de leitura e navegação em navigator.modelContext. Sem efeitos quando o navegador não suporta WebMCP. */
(function () {
  'use strict';
  var mc = navigator.modelContext;
  if (!mc) { return; }
  var ORG = __ORG__;
  var PAGES = __PAGES__;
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
"""
js = js.replace('__ORG__', json.dumps(org, ensure_ascii=False, indent=2)).replace('__PAGES__', json.dumps(
    [{'slug': p['slug'], 'title': p['title'], 'description': p['description'], 'url': p['url'], 'markdown_url': p['markdown_url']} for p in pages], ensure_ascii=False, indent=2))
write('assets/js/webmcp.js', js)

# ---------------------------------------------------------------- HTML: JSON-LD + <link> + <script> (idempotente)
LD = re.compile(r'(<script[^>]*ld\+json[^>]*>)(.*?)(</script>)', re.S)


def patch_ld(m):
    try:
        j = json.loads(m.group(2))
    except Exception:
        return m.group(0)
    nodes = j['@graph'] if isinstance(j, dict) and '@graph' in j else []
    changed = False
    for n in nodes:
        if n.get('@type') == 'Organization':
            if D.get('telephone'):
                n['telephone'] = D['telephone']
                n.setdefault('contactPoint', {})['telephone'] = D['telephone']
            if D.get('same_as'):
                n['sameAs'] = D['same_as']
            cp = n.get('contactPoint')
            if isinstance(cp, dict):
                cp['url'] = SITE + '/contacto/'
            n['subjectOf'] = {'@type': 'WebAPI', 'name': 'Servidor MCP do TAX TALK (só leitura)', 'url': SITE + D['mcp_endpoint'],
                              'documentation': SITE + '/llms.txt'}
            changed = True
    if not changed:
        return m.group(0)
    return m.group(1) + '\n' + json.dumps(j, ensure_ascii=False, indent=2) + '\n' + m.group(3)


for p in pages:
    html = read(p['file'])
    html = LD.sub(patch_ld, html)
    prefix = '' if p['slug'] == 'index' else '../'
    if 'rel="alternate" type="text/markdown"' not in html:
        tag = (f'<link rel="alternate" type="text/markdown" href="{p["markdown_url"]}" title="Versão em Markdown">\n'
               f'<link rel="describedby" type="text/plain" href="{SITE}/llms.txt" title="llms.txt">\n')
        html = html.replace('</head>', tag + '</head>', 1)
    if 'assets/js/webmcp.js' not in html:
        html = html.replace('</body>', f'<script src="{prefix}assets/js/webmcp.js?v=1" defer></script>\n</body>', 1)
    write(p['file'], html)

print('Gerado: %d páginas Markdown, llms.txt, llms-full.txt, server-card.json, site.json, webmcp.js' % len(pages))
if not D.get('telephone'):
    print('AVISO: "telephone" vazio em tools/site-data.json — o schema Organization fica sem telefone.')
if not D.get('same_as'):
    print('AVISO: "same_as" vazio em tools/site-data.json — o schema Organization fica sem sameAs.')
