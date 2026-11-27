# TAX TALK — taxtalkmz.com · pacote de produção

Website estático (HTML + CSS + JavaScript, sem frameworks nem bibliotecas externas), pronto a colocar online no domínio **https://taxtalkmz.com**.
Esta pasta é o conteúdo exacto que deve ficar em `public_html/` (ou na raiz do alojamento).

---

## 1. Antes de publicar — 4 passos obrigatórios

1. **Crie a caixa de e-mail `contacto@taxtalkmz.com`** (cPanel → *Contas de e-mail*).
   Foi o endereço assumido por defeito. Se preferir outro, procure `contacto@taxtalkmz.com` e substitua em:
   `api/contact.php` (linhas `MAIL_TO` e `MAIL_FROM`), `index.html` (rodapé, JSON-LD e ligação *mailto*),
   `politica-de-privacidade/index.html` e `.well-known/security.txt`.
   Para melhor entrega das mensagens, active o SPF/DKIM no cPanel (*Email Deliverability*).
2. **Confirme que o alojamento tem PHP 7.2 ou superior** (a maioria dos planos cPanel tem). É o PHP que envia o formulário de contacto.
   Sem PHP (por exemplo, Netlify/Cloudflare Pages) o site continua a funcionar e o formulário oferece automaticamente o contacto por e-mail (ver secção 6).
3. **Active o certificado SSL (HTTPS)** para `taxtalkmz.com` e `www.taxtalkmz.com` (cPanel → *SSL/TLS Status → Run AutoSSL*).
   O `.htaccess` redirecciona tudo para `https://taxtalkmz.com` (sem *www*).
4. **Envie TODO o conteúdo desta pasta**, incluindo os ficheiros ocultos `.htaccess` e a pasta `.well-known/`
   (no cPanel File Manager: *Settings → Show Hidden Files*). Pode apagar este `README.md` do servidor (já está bloqueado ao público).

**Teste final (2 minutos):** abra `https://taxtalkmz.com`, clique em *Participar / Contacto*, envie uma mensagem de teste e confirme que chega a `contacto@taxtalkmz.com`.
O `api/contact.php` foi revisto mas **não pôde ser executado** no ambiente onde o site foi preparado (sem PHP), por isso este teste é importante.

---

## 2. Depois de publicar — Google e pesquisa

| Passo | O que fazer |
|---|---|
| Google Search Console | <https://search.google.com/search-console> → *Adicionar propriedade* → **Domínio** `taxtalkmz.com` → verificar por registo DNS (TXT). |
| Sitemap | Em *Sitemaps*, submeter `https://taxtalkmz.com/sitemap.xml`. Depois, em *Inspeccionar URL*, pedir a indexação de `https://taxtalkmz.com/`. |
| Bing | <https://www.bing.com/webmasters> → importar a propriedade do Google Search Console. |
| Partilha | Testar a pré-visualização no WhatsApp/Facebook (<https://developers.facebook.com/tools/debug/>) e no LinkedIn (<https://www.linkedin.com/post-inspector/>). |
| Dados estruturados | <https://search.google.com/test/rich-results> com o URL do site (deve reconhecer *Organization*). |
| Redes sociais | Quando existirem perfis (LinkedIn, Instagram, Facebook…), adicione-os ao `sameAs` do bloco JSON-LD no `index.html` e ligue o site a partir deles. |
| Google Business Profile | Opcional, mas útil para pesquisas locais em Maputo: crie o perfil com o mesmo nome e o endereço do site. |

**Sobre as palavras-chave:** o Google ignora a meta *keywords*; o que o posiciona é o conteúdo. Por isso as palavras-chave
(*fiscalidade, governação corporativa, compliance, direito dos negócios, Moçambique, Maputo…*) foram colocadas onde contam:
título da página, meta descrição, título principal e subtítulos, textos, `alt` das imagens, dados estruturados (JSON-LD) e ligações internas.
A meta *keywords* também está lá (outros motores ainda a lêem). O ranking demora semanas; para subir, o que mais ajuda é publicar conteúdo novo
(artigos, resumos dos debates, episódios) e obter ligações de sites relevantes (ordens profissionais, universidades, parceiros, imprensa).

---

## 3. O que foi corrigido e acrescentado

### Erros e bugs encontrados no site original
- **Ampliar fotografias não funcionava** (o código procurava `assets/img/` mas as imagens estão em `assets/images/`). Corrigido: todas as fotografias e vídeos abrem no visualizador, em ecrã inteiro e na versão de alta resolução.
- **Menu móvel dependia de uma biblioteca externa (GSAP)**: se o CDN falhasse, o menu ficava inutilizável no telemóvel. Agora é código próprio, sem dependências.
- **Formulário de contacto fingia enviar** (mostrava «sucesso» sem enviar nada). Agora envia mesmo (PHP), valida, tem protecção anti-spam e, se o envio falhar, mostra o erro e oferece o e-mail directo — nunca um falso sucesso.
- **Impossível rolar até ao topo** (o cabeçalho que encolhia alterava a altura da página e a rolagem ficava a oscilar nos primeiros ~20 px). Corrigido.
- **Barra de progresso das fotografias do topo ficava tapada** pelo cartão flutuante (os 3 primeiros pontos não eram clicáveis). Movida para a base da fotografia.
- Ícones, tipografia do menu e animações dependiam de 4 serviços externos (Tailwind CDN, Phosphor/unpkg, GSAP/cdnjs, Google Fonts): agora só resta **uma** dependência externa (Playfair Display, ver secção 7).
- Menu móvel sem a secção «Momentos», rodapé sem «Momentos»/«Contacto», `aria-roledescription` inválido, títulos com níveis saltados (h2→h4/h5), imagens sem dimensões, código duplicado e CSS morto: corrigidos.

### Desempenho
- Tailwind deixou de correr no navegador do visitante (era ~300 KB de JavaScript a bloquear a página): o CSS está **pré-compilado** (44 KB → ~10 KB com compressão).
- JavaScript próprio de 17 KB (~6,5 KB comprimido), no lugar de GSAP + ScrollTrigger + Tailwind.
- Fonte Montserrat alojada no próprio site (35 KB) em vez de pedida à Google; títulos animados por CSS (não atrasam o carregamento).
- Imagens com `width`/`height` (zero saltos de layout: CLS ≈ 0), carregamento diferido (`lazy`), imagem principal com prioridade (`fetchpriority`) e *preload*.
- Vídeos só arrancam quando visíveis, não arrancam com «Poupança de dados» ligada e param com «Pausar animações». Posters convertidos para WebP (−40%).
- Cache de 1 ano para CSS/JS/fontes (com versão automática `?v=`), compressão Brotli/Gzip, HTML sempre actual.
- Medido no Chromium (rede local): conteúdo principal visível em ~0,25–0,4 s, CLS 0.

### Acessibilidade (WCAG 2.2 AA)
- Ligação «Saltar para o conteúdo», regiões (`header`, `nav`, `main`, `footer`), um só `h1` e hierarquia de títulos correcta.
- Foco do teclado sempre visível; menu, formulário e visualizador com foco preso, `Esc` para fechar e devolução do foco.
- Diálogos nativos `<dialog>`; formulário com etiquetas, erros associados (`aria-invalid`/`aria-describedby`) e mensagens em português.
- Texto alternativo descritivo em todas as fotografias (decorativas com `alt=""`); botões e ícones com nome acessível.
- Contraste verificado automaticamente (ouro escuro `#8A5E1F` para texto pequeno sobre claro; o dourado da marca mantém-se em logótipo, ícones e fundos escuros).
- **Botão «Pausar animações»** (canto inferior esquerdo) e respeito por «Reduzir movimento» do sistema; a faixa de áreas temáticas e as fotografias em movimento ficam estáticas e navegáveis.
- Campos de 16 px no telemóvel (evita o zoom automático do iOS) e alvos de toque ≥ 24 px.

### Segurança
- **Content-Security-Policy estrita** (`script-src 'self'`, sem scripts ou estilos inline) — o site foi testado a funcionar com ela activa.
- HTTPS forçado + domínio canónico sem *www*, HSTS (1 ano), `X-Content-Type-Options`, `X-Frame-Options`/`frame-ancestors`, `Referrer-Policy`, `Permissions-Policy`, `Cross-Origin-Opener-Policy`.
- Ficheiros ocultos, cópias de segurança e `.md` bloqueados; listagem de pastas desligada; métodos HTTP limitados.
- Formulário: validação no servidor, *honeypot*, verificação do tempo de preenchimento, limite de 5 envios/15 min por IP, verificação da origem, sem injecção de cabeçalhos de e-mail, sem dados em cookies.
- `/.well-known/security.txt` para quem quiser reportar uma vulnerabilidade.

### SEO
- Título (61 car.), meta descrição (147 car.), `canonical`, `hreflang pt-MZ`, `lang="pt-MZ"`, `robots` com pré-visualizações grandes.
- Open Graph + Twitter Card com imagem 1200×630 (81 KB: abaixo do limite do WhatsApp) feita com uma fotografia real do palco.
- Dados estruturados JSON-LD (*Organization, Person, WebSite, WebPage*), `sitemap.xml` (com imagens), `robots.txt`, `manifest.webmanifest`, ícones (favicon, SVG, Apple Touch, 192/512, maskable).
- Página 404 própria (`noindex`) e página de **Política de Privacidade e Aviso Legal** (texto-modelo: peça revisão a um jurista).

---

## 4. Estrutura de ficheiros

```
/
├── index.html                      página principal
├── 404.html                        página de erro
├── politica-de-privacidade/        política de privacidade e aviso legal
├── api/contact.php                 receptor do formulário (envia o e-mail)
├── assets/
│   ├── css/styles.css              CSS compilado e minificado (Tailwind + estilos próprios)
│   ├── js/main.js                  JavaScript do site (minificado)
│   ├── fonts/                      Montserrat (licença OFL incluída)
│   ├── images/  (+ lg/ + og-image.jpg)
│   ├── videos/  (+ full/)          pré-visualizações curtas e versões completas
│   └── icons/                      favicon.svg, ícones PWA e Apple
├── favicon.ico · manifest.webmanifest · robots.txt · sitemap.xml
├── .htaccess                       servidor Apache: HTTPS, cache, compressão, segurança
├── _headers                        o mesmo para Netlify / Cloudflare Pages
└── .well-known/security.txt
```

---

## 5. Manutenção

- **Trocar uma fotografia:** use um ficheiro `.webp` novo, com o mesmo tamanho aproximado, e **um nome diferente** (evita cache antiga); actualize o nome no `index.html`. Mantenha `width`/`height` e o texto `alt`.
- **Editar textos:** pode editar directamente o `index.html` (UTF-8). Mantenha a hierarquia (um `h1`, depois `h2`, `h3`).
- **Editar CSS ou JavaScript à mão:** depois de guardar, altere o número depois de `?v=` nas linhas `<link>`/`<script>` do `index.html`, para os visitantes receberem a versão nova.
- **Atenção ao CSS:** o ficheiro `styles.css` foi gerado a partir das classes que o site usa. Classes novas do Tailwind (por exemplo `text-purple-500`) **não existem** nele; para novas secções peça uma recompilação (código-fonte no segundo pacote).
- **Actualizar o sitemap:** ao alterar conteúdo importante, mude a data em `<lastmod>` no `sitemap.xml`.
- **Google Analytics / Tag Manager / pixel:** o site não usa cookies nem análise de audiência. Se adicionar, é preciso permitir o domínio na `Content-Security-Policy` do `.htaccess` (e do `_headers`) e actualizar a Política de Privacidade (e, em alguns casos, pedir consentimento).
- **HSTS:** está activo por 1 ano sem `includeSubDomains` (para não afectar subdomínios como o webmail). Quando tudo estiver estável pode acrescentar `; includeSubDomains`.

---

## 6. Outros alojamentos

- **Apache / cPanel (recomendado):** tudo funciona como descrito, incluindo o formulário.
- **Netlify ou Cloudflare Pages:** carregue a pasta; o `_headers` aplica a segurança e a cache. Estes serviços não executam PHP, por isso o formulário usa a alternativa por e-mail.
  Para ter envio real, crie um formulário em Formspree/Web3Forms, troque o `action="/api/contact.php"` do formulário no `index.html` pelo URL do serviço e
  acrescente esse domínio a `connect-src` na CSP do `_headers`.
- **Nginx:** não lê `.htaccess`. Pedir ao alojamento um *server block* com o equivalente (redirecção para HTTPS sem *www*, os cabeçalhos do `_headers`, `try_files` e `fastcgi_pass` para `/api/contact.php`).

---

## 7. Notas e limitações (transparência)

- **Playfair Display** (fonte dos títulos e do logótipo) continua a ser pedida ao Google Fonts, sem bloquear a página. Se a rede da Google estiver bloqueada, os títulos aparecem na fonte de reserva (Georgia) até carregar. Para eliminar esta dependência, descarregue a fonte (licença OFL) para `assets/fonts/` e acrescente o `@font-face`.
- **Contactos:** não foram fornecidos números de telefone, morada completa nem redes sociais, por isso não constam. O JSON-LD indica só Maputo, Moçambique.
- **Texto legal:** a Política de Privacidade é um modelo genérico, sem citar leis específicas. Deve ser revista por um jurista.
- **Testes:** feitos em Chromium (desktop e telemóvel emulado), sem rede externa. Safari e Firefox não puderam ser testados neste ambiente; o código usa funcionalidades suportadas por navegadores de 2021 em diante, com alternativas para `<dialog>`, `aspect-ratio` e `:has`.
- A imagem de partilha usa uma fonte de serifa de substituição no logótipo (a Playfair não estava disponível offline); se tiver o ficheiro original do logótipo, substitua `assets/images/og-image.jpg` (1200×630, abaixo de 300 KB).

---

## 8. Créditos e licenças

- **Montserrat** — © The Montserrat Project Authors, licença SIL OFL 1.1 (`assets/fonts/OFL-Montserrat.txt`).
- **Playfair Display** — Google Fonts, licença SIL OFL 1.1.
- **Ícones** — desenhos baseados no conjunto Lucide (licença ISC).
- **Tailwind CSS v3** (MIT) — usado apenas para gerar o CSS.
- Fotografias, vídeos, textos e identidade visual: propriedade do TAX TALK.


## 9. Páginas internas (adicionadas na v2)

Cinco páginas novas, no mesmo design e com o mesmo cabeçalho, menu e rodapé do site:

| Endereço | Conteúdo |
|---|---|
| `/sobre-o-projecto/` | Origem, percurso das edições, pilares, formatos e públicos |
| `/idealizadora/` | Quem é Neima Carmen Bearina Mondlane, formação e certificações, 9 fotografias e 12 vídeos |
| `/1-edicao/` | Fotografia de grupo e 10 vídeos da 1.ª edição |
| `/2-edicao/` | 36 fotografias e 11 vídeos da 2.ª edição (os 2 vídeos novos + os 9 já existentes) |
| `/contacto/` | Formulário completo (usa o mesmo `api/contact.php` e a mesma configuração de e-mail) |

**Ficheiros novos:** `assets/css/pages.css`, `assets/js/pages.js` e `assets/media/` (`idealizadora/`, `edicao-1/`, `edicao-2/`).
As fotografias estão em WebP (miniatura + versão `lg/` para o ecrã inteiro) e os vídeos em MP4 H.264 (540×960, `faststart`), com um *poster* WebP cada.
Os vídeos só são descarregados quando alguém clica neles, por isso não pesam no carregamento da página.

**Como acrescentar uma fotografia ou um vídeo:** copie o ficheiro para a pasta de `assets/media/` correspondente e duplique uma linha `<li>…</li>` da galeria na página em causa, alterando `src`, `data-full` e `data-cap`.
**Legendas:** os vídeos das edições e da idealizadora têm legendas genéricas («Momento 01», «Vídeo 01»). Edite o atributo `data-cap` e o texto do `<span>` para as personalizar.
**Cache:** `pages.css` e `pages.js` são carregados com `?v=6` e `?v=5`. Se os editar, aumente esse número nas 5 páginas (o `main.js` leva `?v=`4dad9c28 em todas as páginas) para os visitantes receberem a versão nova.
**Segurança:** a CSP do site não permite estilos nem scripts inline. As páginas novas respeitam essa regra (todo o CSS em `pages.css` e todo o JS em `pages.js`).
