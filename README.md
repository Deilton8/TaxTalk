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
| `/painel/` | **Painel administrativo da newsletter** (privado; veja a secção 10) |
| `/bilhetes/` | **Bilheteira com M-Pesa** (loja pública; painel em `/bilhetes/admin`; veja `bilhetes/README.md`) |

**Ficheiros novos:** `assets/css/pages.css`, `assets/js/pages.js` e `assets/media/` (`idealizadora/`, `edicao-1/`, `edicao-2/`).
As fotografias estão em WebP (miniatura + versão `lg/` para o ecrã inteiro) e os vídeos em MP4 H.264 (540×960, `faststart`), com um *poster* WebP cada.
Os vídeos só são descarregados quando alguém clica neles, por isso não pesam no carregamento da página.

**Como acrescentar uma fotografia ou um vídeo:** copie o ficheiro para a pasta de `assets/media/` correspondente e duplique uma linha `<li>…</li>` da galeria na página em causa, alterando `src`, `data-full` e `data-cap`.
**Legendas:** os vídeos das edições e da idealizadora têm legendas genéricas («Momento 01», «Vídeo 01»). Edite o atributo `data-cap` e o texto do `<span>` para as personalizar.
**Cache:** `pages.css` e `pages.js` são carregados com `?v=6` e `?v=5`. Se os editar, aumente esse número nas 5 páginas (o `main.js` leva `?v=`4dad9c28 em todas as páginas) para os visitantes receberem a versão nova.
**Segurança:** a CSP do site não permite estilos nem scripts inline. As páginas novas respeitam essa regra (todo o CSS em `pages.css` e todo o JS em `pages.js`).

---

## 10. Newsletter — subscrição, envio e painel administrativo (v3, MySQL/MariaDB)

Sistema próprio, em **PHP 7.2+ com MySQL/MariaDB** (sem Composer, sem bibliotecas, sem serviços pagos). Inclui:

- **Secção «Newsletter»** no site (página inicial e páginas internas) com formulário acessível, validação e protecção anti-spam.
- **Dupla confirmação (double opt-in)**: o visitante recebe um e-mail e só fica activo depois de clicar em «Confirmar subscrição».
- **Cancelar subscrição** em cada e-mail (ligação + cabeçalho *List-Unsubscribe* de um clique, exigido pelo Gmail/Yahoo).
- **Painel** em **`https://taxtalkmz.com/painel/`**: indicadores, gráfico de crescimento, subscritores (pesquisa, filtros, edição, acções em massa, importar/exportar CSV), campanhas com editor visual, pré-visualização, e-mail de teste, agendamento, envio em lotes com barra de progresso, pausa/retoma, reenvio de falhas e relatório (enviados, aberturas, cliques, ligações mais clicadas).
- **Segmentação** por perfil, personalização `{{nome}}`, `{{saudacao}}`, `{{email}}`.

### Endereços

| Para quê | Endereço |
|---|---|
| **Painel administrativo** | `https://taxtalkmz.com/painel/` |
| Primeira instalação / repor acesso | `https://taxtalkmz.com/painel/setup.php` |
| Cron (envio em segundo plano) | `https://taxtalkmz.com/api/newsletter/cron.php?key=CHAVE_DO_CRON` |
| Formulário do site → API | `https://taxtalkmz.com/api/newsletter/subscribe.php` |

### Ficheiros

```
api/newsletter/
  subscribe.php  confirm.php  unsubscribe.php   ← endereços públicos (formulário, confirmar, cancelar)
  open.php  click.php                            ← rastreio de aberturas e cliques (assinado)
  cron.php                                       ← processa a fila / campanhas agendadas
  config.php                                     ← CONFIGURAÇÃO (base de dados, e-mail, chaves)
  lib/        núcleo do sistema (bloqueado ao público)
  storage/    registo de erros newsletter.log (bloqueado ao público)
painel/                                          ← painel administrativo
assets/css/newsletter.css  assets/js/newsletter.js   ← estilo e comportamento da secção do site
```

As tabelas são criadas **automaticamente** no primeiro acesso (prefixo `nl_`: `nl_subscribers`, `nl_campaigns`, `nl_deliveries`, `nl_clicks`, `nl_admins`, `nl_settings`, `nl_throttle`), por isso pode partilhar a base de dados com outras aplicações.

---

### Instalação no Hostinger — passo a passo

**Antes de começar** tenha à mão: acesso ao hPanel, o domínio já a apontar para o Hostinger e este pacote (`TaxTalk.zip`).

**Passo 1 — Versão do PHP e extensões**
hPanel → *Websites* → *Gerir* (o seu domínio) → *Avançado* → **Configuração do PHP**. Escolha **PHP 8.1 ou superior** (8.2/8.3 recomendado). No separador *Extensões* confirme que estão activas: `pdo_mysql`, `mbstring` e `dom` (normalmente já vêm activas). Guarde.

**Passo 2 — HTTPS**
hPanel → *Segurança* → **SSL**: confirme que o certificado do domínio está activo e ligue «Forçar HTTPS». O painel exige HTTPS para proteger a sessão.

**Passo 3 — Criar a base de dados MySQL**
hPanel → *Bases de dados* → **Gestão**. Em «Criar nova base de dados MySQL e utilizador de base de dados» escolha um nome (ex.: `newsletter`), um utilizador e uma palavra-passe forte → *Criar*. O Hostinger acrescenta um prefixo (ex.: `u123456789_newsletter`). **Anote** os 4 dados: *nome da base*, *utilizador*, *palavra-passe* e *servidor* (normalmente `localhost`).

**Passo 4 — Criar a caixa de e-mail do remetente**
hPanel → *E-mails* → *Contas de e-mail* → criar `newsletter@taxtalkmz.com` (ou use outra, como `contacto@taxtalkmz.com`). Anote a palavra-passe. Esta caixa será usada para enviar via SMTP (melhor entrega do que a função `mail()`).

**Passo 5 — Enviar os ficheiros**
1. Descompacte o `TaxTalk.zip` no seu computador: obtém uma pasta `TaxTalk`.
2. hPanel → *Ficheiros* → **Gestor de ficheiros** → abra a pasta **`public_html`**.
3. Envie para dentro de `public_html` **o conteúdo** da pasta `TaxTalk` (não a pasta em si): `index.html`, `assets/`, `api/`, `painel/`, `contacto/`, `.htaccess`, etc. (Dica: envie o zip, use «Extrair» e mova o conteúdo da pasta `TaxTalk` para `public_html`. Alternativa: FTP com FileZilla, dados em *Ficheiros → Contas FTP*.)
4. Nas definições do Gestor de ficheiros active **«Mostrar ficheiros ocultos»** e confirme que existem `public_html/.htaccess`, `public_html/api/newsletter/.htaccess` e `public_html/painel/.htaccess`.
5. No fim deve ver `public_html/index.html`, `public_html/api/newsletter/config.php` e `public_html/painel/index.php`.

**Passo 6 — Configurar `api/newsletter/config.php`**
No Gestor de ficheiros: botão direito em `public_html/api/newsletter/config.php` → **Editar**. Preencha:

```php
'site_url' => 'https://taxtalkmz.com',

'db' => [
    'host' => 'localhost',               // o "servidor" do Passo 3
    'port' => 3306,
    'name' => 'u123456789_newsletter',   // nome da base
    'user' => 'u123456789_newsletter',   // utilizador
    'pass' => 'A_SUA_PALAVRA_PASSE',
],

'mail' => [
    'transport'  => 'smtp',
    'from_email' => 'newsletter@taxtalkmz.com',   // a caixa do Passo 4
    'from_name'  => 'TAX TALK',
    'reply_to'   => 'contacto@taxtalkmz.com',
    'smtp' => [
        'host'   => 'smtp.hostinger.com',
        'port'   => 465,
        'secure' => 'ssl',
        'user'   => 'newsletter@taxtalkmz.com',   // o endereço completo
        'pass'   => 'PALAVRA_PASSE_DA_CAIXA',
    ],
],
```

(Confirme o servidor SMTP e a porta na página da caixa de e-mail no hPanel; se usar `mail()` em vez de SMTP, ponha `'transport' => 'mail'`.) **Copie o valor de `setup_key`** — vai precisar dele no passo seguinte. Guarde o ficheiro.

**Passo 7 — Criar o administrador e entrar no painel**
Abra **`https://taxtalkmz.com/painel/`**: como ainda não há administradores, é levado a `https://taxtalkmz.com/painel/setup.php`. Introduza a *chave de instalação* (`setup_key`), o seu nome, e-mail e uma palavra-passe (mín. 10 caracteres, letras e números) → *Criar administrador*. Depois entre em `https://taxtalkmz.com/painel/`.
Se aparecer «Erro de instalação…», a mensagem diz o que falta (extensão PHP, dados da base de dados, etc.).

**Passo 8 — Definições no painel**
*Definições*: confirme nome e e-mail do remetente, o texto do rodapé e o **limite de envios por hora**. O limite exacto depende do seu plano Hostinger — confirme na documentação/suporte e comece com um valor prudente (ex.: 100). O sistema pára sozinho ao atingir o limite.

**Passo 9 — Testar tudo (obrigatório antes de divulgar)**
1. *Campanhas → Nova campanha*, escreva um texto e clique em **Enviar teste** para o seu e-mail.
2. No site, na secção Newsletter, subscreva-se com outro e-mail → deve chegar o e-mail «Confirme a sua subscrição» → clique no botão → página «Subscrição confirmada».
3. No painel, em *Subscritores*, o endereço aparece como *Activo*.
4. Envie uma campanha pequena para si e verifique o rodapé «Cancelar subscrição».
5. Se algo falhar, veja `public_html/api/newsletter/storage/newsletter.log`.

**Passo 10 — Cron (envio em segundo plano e campanhas agendadas)**
hPanel → *Avançado* → **Tarefas Cron** → criar tarefa personalizada **a cada 5 minutos** com o comando (a chave está em *Painel → Definições*):

```
curl -s "https://taxtalkmz.com/api/newsletter/cron.php?key=CHAVE_DO_CRON" > /dev/null 2>&1
```

Sem cron o sistema funciona na mesma, mas o envio só avança enquanto a página do relatório estiver aberta e as campanhas agendadas não arrancam sozinhas.

**Passo 11 — Autenticação do domínio (para não cair em spam)**
Com e-mail e DNS no Hostinger, os registos **SPF** e **DKIM** costumam estar configurados automaticamente; confirme em hPanel → *E-mails* e em *Domínios → DNS / Zona DNS*. Recomenda-se acrescentar também **DMARC** (registo TXT em `_dmarc`): `v=DMARC1; p=none; rua=mailto:contacto@taxtalkmz.com`. Teste a entrega enviando uma campanha de teste para uma conta Gmail e Outlook.

**Passo 12 — Cópias de segurança**
Exporte a base de dados regularmente (hPanel → *Bases de dados* → phpMyAdmin → Exportar) e guarde uma cópia de `config.php`. O painel também exporta os subscritores em CSV (*Importar / Exportar*).

---

### Problemas comuns

| Sintoma | O que fazer |
|---|---|
| «Erro de instalação: … ligar à base de dados» | Reveja `db` no `config.php` (nome/utilizador com o prefixo `u123…_`, palavra-passe, servidor `localhost`). |
| «Extensão pdo_mysql não está activa» | Passo 1: active `pdo_mysql`. |
| Página em branco / erro 500 | Confirme PHP 8.1+ e veja `api/newsletter/storage/newsletter.log`. |
| E-mails não chegam / vão para spam | Passo 11 (SPF, DKIM, DMARC); use SMTP com a caixa do domínio; envie primeiro para poucos destinatários. |
| «Autenticação SMTP recusada» | Utilizador = endereço completo; confirme a palavra-passe da caixa, servidor e porta. |
| Esqueci-me da palavra-passe | `https://taxtalkmz.com/painel/setup.php` com a `setup_key` e o seu e-mail. |
| Envio pára com «limite por hora» | É normal: continua com o cron ou clicando em «Continuar envio» mais tarde. |

### Segurança incluída

Palavras-passe com *hash*, sessão `HttpOnly`/`SameSite=Strict`/`Secure`, tokens CSRF em todos os formulários, limite de tentativas de início de sessão, consultas SQL parametrizadas, HTML dos e-mails limpo no servidor, ligações de rastreio **assinadas**, anti-spam do formulário, IP guardado apenas como resumo irreversível, painel `noindex` com política de segurança própria (CSP). O `config.php` (que contém a palavra-passe da base de dados) é bloqueado a acessos web pelo `.htaccess` da pasta. **Não partilhe o `config.php`** e, se partilhou o pacote com alguém, gere novas chaves (`secret`, `setup_key`, `cron_key`) antes de publicar.

### Privacidade e conformidade

A política de privacidade foi actualizada (recolha para a newsletter, dupla confirmação, estatísticas, cancelamento). A importação por CSV exige confirmar autorização das pessoas; quem cancela nunca é reactivado por importação. Para eliminar os dados de alguém: painel → Subscritores → Editar → *Eliminar definitivamente*.

### Nota de transparência

Este módulo foi escrito e revisto sem acesso a um servidor PHP/MySQL durante o desenvolvimento (a parte do site — formulário, estilos e JavaScript — foi testada no navegador; o PHP passou verificação estática de sintaxe e coerência, e as consultas SQL foram revistas para MySQL/MariaDB). **Faça os testes do Passo 9 antes de anunciar a newsletter.**


---

## 11. Preparação para agentes de IA

| Requisito | O que foi feito | Onde |
|---|---|---|
| Ferramentas WebMCP no navegador | `navigator.modelContext.registerTool()` no carregamento de cada página (`get_organization_info`, `list_pages`, `get_page_content`, `open_page`); o formulário da newsletter está anotado com `toolname`/`tooldescription` (`subscribe_newsletter`) | `assets/js/webmcp.js`, formulário `#nl-form` |
| MCP Server Card | Publicado com nome, versão, endpoint (`https://taxtalkmz.com/mcp`) e capacidades | `/.well-known/mcp/server-card.json` |
| Servidor MCP (só leitura) | JSON-RPC 2.0 sobre HTTP: `initialize`, `tools/list`, `tools/call`, `resources/list`, `resources/read`, `ping` | `api/mcp.php` (rota `/mcp` no `.htaccess`) |
| `llms.txt` | Resumo do site e ligações às páginas (+ `llms-full.txt` com todo o texto) | `/llms.txt`, `/llms-full.txt` |
| Markdown a pedido | Com `Accept: text/markdown` as páginas respondem em Markdown (`Content-Type: text/markdown`, `Vary: Accept`); também em `/markdown/<página>.markdown` | `.htaccess`, pasta `markdown/` |
| Cabeçalho `Link` (RFC 8288) | Todas as páginas HTML anunciam `llms.txt` (`describedby`) e o cartão MCP (`service-desc`); `<link rel="alternate" type="text/markdown">` em cada página | `.htaccess`, `<head>` |
| Content Signals | `Content-Signal: search=yes, ai-input=yes, ai-train=no` | `robots.txt` |
| `sameAs` e telefone (schema) | Preparados: preencha `telephone` e `same_as` em `tools/site-data.json` e execute o gerador | `tools/site-data.json` |

### Manter tudo actualizado

Os ficheiros `markdown/`, `llms*.txt`, `api/mcp/site.json`, `.well-known/mcp/server-card.json` e `assets/js/webmcp.js` são **gerados** a partir das páginas HTML. Sempre que alterar o texto das páginas, ou quando preencher o telefone e as redes sociais:

```
pip install beautifulsoup4 markdownify
python3 tools/build-agent-files.py
```

e envie para o alojamento os ficheiros alterados. (A pasta `tools/` não é pública.)

### Testar

```
curl -s -D- -o /dev/null https://taxtalkmz.com/ | grep -i -E "^(link|vary)"
curl -s -H "Accept: text/markdown" -D- https://taxtalkmz.com/ | head -20      # Content-Type: text/markdown
curl -s https://taxtalkmz.com/llms.txt | head
curl -s https://taxtalkmz.com/.well-known/mcp/server-card.json
curl -s https://taxtalkmz.com/mcp -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"jsonrpc":"2.0","id":1,"method":"tools/list"}'
```



---

## 12. Ecrã de boas-vindas (preloader) e hero

- **Preloader «Bem-vindo ao Tax Talk»:** aparece **uma vez por sessão** (não repete ao navegar nem ao voltar à página inicial), não aparece em navegação automatizada e respeita «reduzir movimento» (nesse caso só há um desvanecimento suave). Espera pelo carregamento da página (mínimo ~2,5 s, máximo 7 s) e termina com a cortina a subir; a animação do hero arranca nesse momento.
  Ficheiros: `assets/css/preloader.css`, `assets/js/preload-init.js` (decide se aparece), `assets/js/preloader.js` (sequência), e o bloco `<div id="tt-preloader">` logo a seguir a `<body>` de cada página.
- **Textos e tempos:** o texto está no bloco `tt-preloader` do HTML; os tempos mínimos estão no topo de `preloader.js` (`MIN`, `MAX`).
- **Desactivar:** retire a linha `<script src="…/preload-init.js">` das páginas (sem ela o ecrã nunca aparece).
- **Hero:** a página inicial tem agora o texto centrado, sem o cartão de imagens (estilos `.tt-hero-c` no fim de `assets/css/styles.css`).
