# TAX TALK — Bilheteira (venda de bilhetes com M-Pesa)

Sistema de venda de bilhetes em **PHP (MVC modular) + MySQL/MariaDB**, com pagamentos **M-Pesa (Vodacom Moçambique) — API C2B de estágio único**, bilhetes com **código QR**, e painel de administração com **portaria** (validação de entradas pelo telemóvel).

| Para quê | Endereço |
|---|---|
| Bilheteira pública | `https://taxtalkmz.com/bilhetes/` |
| **Painel administrativo** | `https://taxtalkmz.com/bilhetes/admin` |
| 1.ª instalação / repor acesso | `https://taxtalkmz.com/bilhetes/admin/setup` |
| Portaria (validar entradas) | `https://taxtalkmz.com/bilhetes/admin/portaria` |
| Callback M-Pesa (só modo async) | indicado em Painel → Definições |

## Funcionalidades

- **Público:** lista de eventos, página do evento, escolha de bilhetes, checkout (nome, e-mail, número M-Pesa), pagamento com pedido USSD no telemóvel, página do pedido, **bilhete com QR** (imprimível) e e-mail com os bilhetes.
- **Stock seguro:** os bilhetes ficam **reservados 15 min** durante o pagamento; a lotação é verificada com bloqueio na base de dados (nunca se vende o mesmo bilhete duas vezes).
- **Pagamentos:** pedido à M-Pesa com um clique; trata sucesso, cancelado pelo cliente, saldo insuficiente, tempo esgotado e **resultado incerto** (pedido vai para «Em verificação», sem perder dinheiro nem emitir bilhetes por engano).
- **Administração:** eventos (imagem de capa, publicar/rascunho/cancelar), tipos de bilhete (preço, lotação, limite por compra, janela de vendas), pedidos (pesquisa, filtros, detalhe com tentativas M-Pesa, marcar como pago com justificação, reabrir, cancelar, reenviar e-mail), exportação **CSV** de participantes e pedidos, histórico de acções, utilizadores (Administrador / Portaria).
- **Portaria:** ler o QR com a câmara (Chrome/Edge) ou escrever o código; resposta imediata «ENTRADA AUTORIZADA / JÁ UTILIZADO / ANULADO / OUTRO EVENTO»; cada bilhete só entra uma vez (operação atómica).
- **Bilhetes gratuitos** suportados (preço 0).

## Arquitectura (MVC modular)

```
bilhetes/
  index.php                 ponto de entrada único (front controller)
  config.php                CONFIGURAÇÃO (base de dados, e-mail, M-Pesa, chaves)  ← editar
  .htaccess                 URLs limpos; bloqueia app/ storage/ config.php
  assets/                   css/ js/ (qr.js = gerador de QR próprio, bilhetes.js, checkin.js)
  uploads/                  imagens de capa (sem execução de código)
  storage/                  registo de erros (bilhetes.log)
  app/
    bootstrap.php           autoload (PSR-4: App\ → app/) e arranque
    Core/                   Router, Request, View, Controller, Db, Schema, Session, Csrf, Auth, Mailer, Throttle, Audit, Log
    Views/                  layouts (public, painel, simples) e páginas de erro
    Modules/                ← cada módulo é autónomo: routes.php + Controllers/ + Models/ + Services/ + Views/
      Events/               catálogo de eventos e tipos de bilhete
      Checkout/             carrinho, dados do comprador, criação do pedido e reserva
      Payments/             integração M-Pesa (MpesaGateway), tentativas de pagamento, callback
      Tickets/              emissão de bilhetes, página do bilhete/pedido, e-mail, validação (check-in)
      Admin/                autenticação, painel, eventos, pedidos, portaria, relatórios, definições
```

**Novo módulo:** crie `app/Modules/NomeDoModulo/` com um `routes.php` (lista de `[método, caminho, 'Modulo\Controllers\Classe@accao', opções]`) — é carregado automaticamente. Opções de rota: `'auth' => 'admin'|'staff'`, `'csrf' => false`.

As tabelas (prefixo `bl_`) criam-se **sozinhas** no primeiro acesso.

## Instalação no Hostinger

1. **Base de dados:** hPanel → Bases de dados → Gestão → criar base + utilizador (anote nome, utilizador, palavra-passe; servidor normalmente `localhost`).
2. **PHP:** hPanel → Avançado → Configuração do PHP → PHP **8.1+**; extensões `pdo_mysql`, `openssl`, `curl`, `mbstring` activas. HTTPS activo (Segurança → SSL).
3. **Ficheiros:** envie a pasta `bilhetes/` para `public_html/` (fica `public_html/bilhetes/index.php`). Active «Mostrar ficheiros ocultos» e confirme os `.htaccess` (em `bilhetes/`, `bilhetes/app/`, `bilhetes/storage/`, `bilhetes/uploads/`). Dê permissão de escrita a `uploads/` e `storage/` (755/775).
4. **Configurar** `public_html/bilhetes/config.php`: `db` (4 dados), `mail` (SMTP da caixa `bilhetes@taxtalkmz.com` — crie-a em E-mails), `mpesa` (ver abaixo). Copie a `setup_key`.
5. Abra **`https://taxtalkmz.com/bilhetes/admin`** → cria o administrador com a `setup_key`.
6. **Painel → Definições:** confirme tudo a verde (extensões, pastas, HTTPS, chaves M-Pesa). Use «Enviar e-mail de teste» e «Testar ligação de rede».
7. **Crie um evento** (Painel → Eventos → Novo), adicione tipos de bilhete, ponha em **Publicado**, e abra `https://taxtalkmz.com/bilhetes/`.

> Se instalar noutra pasta que não `bilhetes`, altere `RewriteBase /bilhetes/` no `.htaccess`.

## Configuração M-Pesa

No portal `developer.mpesa.vm.co.mz` obtém, em **APIs → Detalhes da API** (separadores *Testes* e *Produção*):

| Valor no portal | Onde colocar (`config.php → mpesa`) |
|---|---|
| **Chave API** | `api_key` |
| Botão **Chave Pública** (texto base64 que começa por `MII…`) | `public_key` (cole tudo, mesmo com quebras de linha) |
| Endereço / porta / caminho (sandbox: `api.sandbox.vm.co.mz`, `18352`, `/ipg/v1x/c2bPayment/singleStage/`) | `host`, `port`, `path` |
| Código curto da empresa (sandbox: `171717`) | `service_provider_code` |
| «URL de resposta assíncrona» (só modo async) | colar o URL de Painel → Definições; pôr `'mode' => 'async'` |

**Como autentica:** a Chave API é cifrada com a Chave Pública (RSA, PKCS#1) e enviada em `Authorization: Bearer …`, com o cabeçalho `Origin` indicado na documentação. O sistema faz isto em `MpesaGateway::token()`.

**Testes no sandbox:** use o número de teste da documentação (`258843330333`) e valores pequenos. Se o sandbox falhar por certificado TLS, ponha `'verify_ssl' => false` **apenas no sandbox**.

**Modos:** `sync` (predefinido) — a API devolve o resultado final na própria chamada (o cliente tem ~60 s para o PIN); `async` — a API aceita o pedido e envia o resultado ao URL de callback (protegido por segredo no endereço).

**Passagem a produção:** contrato/conta empresarial M-Pesa e **código curto**; chave API + chave pública de **produção**; endereço/porta de produção; `env => 'production'`; **IP do servidor autorizado** (whitelist) pela Vodacom, se exigido; confirme que o alojamento deixa sair ligações para a porta 18352 (Painel → Definições → «Testar ligação de rede»).

## Estados e casos especiais

- **Pedido:** Por pagar → **Pago** (bilhetes emitidos e e-mail enviado) | Expirado (reserva acabou) | **Em verificação** (resultado M-Pesa incerto: timeout/erro de rede) | Cancelado.
- **Em verificação:** confirme no portal M-Pesa. Se foi cobrado → «Marcar como pago» (com justificação); se não → «Reabrir». O bilhete só é emitido uma vez, mesmo que o callback chegue repetido.
- **Reembolsos:** fazem-se no portal M-Pesa; no sistema use «Cancelar e anular bilhetes».
- **Reconciliação automática** (consulta do estado de uma transacção) não está incluída porque essa API não consta da documentação fornecida.

## Segurança

CSRF em todos os formulários, palavras-passe com hash, sessão `HttpOnly`, limites de tentativas (login, checkout, pagamento), consultas SQL parametrizadas, escape de saída, IP guardado só como resumo, páginas privadas `noindex`, token secreto nos endereços de pedido/pagamento, QR/códigos de 12 caracteres (60 bits), upload de imagens validado e sem execução de código, e registo de acções sensíveis (quem, o quê, quando). O `config.php` contém segredos: **nunca o partilhe** nem o envie em mensagens/capturas de ecrã. Se uma chave API foi partilhada, use «Renovar Chave de API» no portal.

## Nota de transparência

O código PHP foi escrito e revisto sem acesso a um servidor PHP/MySQL: passou verificações estáticas (sintaxe, referências entre classes, rotas, vistas); o gerador de QR e o JavaScript foram **testados** (QR descodificado com OpenCV; páginas renderizadas no navegador). **Faça o teste completo no sandbox antes de vender**: criar evento → comprar → pagar → receber e-mail → abrir bilhete → validar na portaria.
