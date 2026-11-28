<?php
/**
 * TAX TALK — Newsletter: configuração.
 *
 * Edite os valores abaixo ANTES de publicar. As definições do dia-a-dia (remetente, limites de
 * envio, rodapé, rastreio) também podem ser alteradas no painel, em Definições; o que estiver
 * guardado no painel tem prioridade sobre os valores "mail" e "send" deste ficheiro.
 *
 * IMPORTANTE: este ficheiro contém segredos. Nunca o partilhe. Se mudar o "secret", as ligações de
 * rastreio de e-mails já enviados deixam de funcionar (as de cancelar subscrição continuam).
 */
if (!defined('NL_BOOT')) {
    http_response_code(403);
    exit;
}

return [
    // Endereço público do site (sem barra final). Usado nas ligações dos e-mails.
    'site_url'      => 'https://taxtalkmz.com',
    'site_name'     => 'TAX TALK',
    'allowed_hosts' => ['taxtalkmz.com', 'www.taxtalkmz.com'],
    'timezone'      => 'Africa/Maputo',   // fuso usado para mostrar e agendar (a base de dados guarda UTC)

    // Base de dados MySQL / MariaDB (Hostinger: hPanel → Bases de dados → Gestão). Crie a base e o utilizador
    // e copie os dados exactos para aqui. As tabelas (prefixo nl_) são criadas automaticamente no primeiro acesso.
    'db' => [
        'host' => 'srv934.hstgr.io',          // normalmente "localhost" no Hostinger
        'port' => 3306,
        'name' => 'u110443888_newsletter',                   // ex.: u123456789_newsletter
        'user' => 'u110443888_unewsletter',                   // ex.: u123456789_newsletter
        'pass' => 'Newsletter@01',
    ],

    // Pasta apenas do registo de erros (newsletter.log). Protegida por .htaccess.
    'data_dir'      => __DIR__ . '/storage',

    // Chaves secretas (geradas automaticamente; guarde uma cópia segura).
    'setup_key'     => 'ffec0f04fc81404921e24970',   // para criar / repor o acesso de administrador em /painel/setup.php
    'secret'        => '2b57d81aa9eca76d60e35aa054ea60507dcf0fe75eba57f156c52f75d316b4a4',      // assina as ligações de rastreio dos e-mails
    'cron_key'      => '04f0da0004ef75a0e2d9a52cb84f37a4',    // protege o endereço do cron (api/newsletter/cron.php?key=...)

    // Se o site estiver atrás de Cloudflare use 'HTTP_CF_CONNECTING_IP' para obter o IP real do visitante.
    'trusted_ip_header' => '31.97.198.100',

    'mail' => [
        'transport'  => 'mail',                        // 'mail' (função mail() do alojamento) ou 'smtp'
        'from_email' => 'newsletter@taxtalkmz.com',    // tem de ser do próprio domínio (SPF/DKIM)
        'from_name'  => 'TAX TALK',
        'reply_to'   => 'contacto@taxtalkmz.com',
        'smtp' => [
            'host'   => 'smtp.hostinger.com',        // ex.: mail.taxtalkmz.com
            'port'   => 587,       // 587 (tls) ou 465 (ssl)
            'secure' => 'tls',     // 'tls' (STARTTLS), 'ssl' ou '' (sem cifra, não recomendado)
            'user'   => 'newsletter@taxtalkmz.com',
            'pass'   => 'TTNewsletter@01',
        ],
    ],

    'send' => [
        'batch_size' => 20,    // e-mails por lote (cada clique/ciclo do painel envia 1 lote)
        'per_hour'   => 200,   // limite por hora do alojamento (0 = sem limite). Confirme com o seu fornecedor.
    ],

    'tracking'   => true,      // contar aberturas e cliques nas campanhas
    'subscribe'  => ['limit' => 6, 'window' => 900],   // pedidos de subscrição por IP / 15 min
    'min_fill_ms' => 2500,     // um humano demora mais do que isto a preencher o formulário

    // Perfis disponíveis no formulário (permitem segmentar as campanhas).
    'profiles' => [
        'Empresário / Gestor',
        'Fiscalidade / Contabilidade',
        'Direito / Compliance',
        'Instituição Pública / Academia',
        'Parceiro Institucional',
        'Outro',
    ],
];
