<?php
/**
 * TAX TALK — Bilhetes: configuração.
 * Preencha os campos marcados com ► antes de publicar. Este ficheiro contém segredos: nunca o partilhe.
 */
if (!defined('BL_ROOT')) {
    http_response_code(403);
    exit;
}

return [
    'site_url' => 'https://taxtalkmz.com',     // sem barra final
    'app_name' => 'TAX TALK · Bilhetes',
    'timezone' => 'Africa/Maputo',             // fuso para mostrar datas (a base de dados guarda UTC)
    'support_email' => 'contacto@taxtalkmz.com', // aparece nas páginas e e-mails de apoio

    // ► Base de dados MySQL/MariaDB (hPanel → Bases de dados). As tabelas (prefixo bl_) criam-se sozinhas.
    'db' => [
        'host' => 'srv934.hstgr.io',
        'port' => 3306,
        'name' => 'u110443888_bilhetes',
        'user' => 'u110443888_ubilhetes',
        'pass' => 'TTBilhetes01',
    ],

    // Chaves secretas (geradas automaticamente; guarde uma cópia).
    'setup_key' => '122fe75f3a45a5d8e6f8dfde',   // para criar / repor o administrador em /bilhetes/admin/setup
    'secret' => '7b5135b08bf461d068596c94ef626fb25e8789b6d060c7bc0254d52118b3d6d3',      // resumos de IP e assinaturas internas

    // Se o site estiver atrás de Cloudflare use 'HTTP_CF_CONNECTING_IP'.
    'trusted_ip_header' => '31.97.198.100',

    // ► E-mail (envia os bilhetes ao comprador). Igual ao da newsletter.
    'mail' => [
        'transport' => 'smtp',                       // 'smtp' ou 'mail'
        'from_email' => 'bilhetes@taxtalkmz.com',
        'from_name' => 'TAX TALK',
        'reply_to' => 'contacto@taxtalkmz.com',
        'smtp' => [
            'host' => 'smtp.hostinger.com',
            'port' => 465,
            'secure' => 'ssl',
            'user' => 'bilhetes@taxtalkmz.com',
            'pass' => 'TTBilhetes@01',
        ],
    ],

    'order' => [
        'reserve_minutes' => 15,    // tempo que os bilhetes ficam reservados enquanto o cliente paga
        'max_per_order' => 10,    // máximo de bilhetes por compra (cada tipo de bilhete pode ter o seu limite)
    ],

    // ► M-Pesa (API C2B de estágio único, Vodacom Moçambique). Veja o README.
    'mpesa' => [
        'env' => 'sandbox',    // 'sandbox' (testes) ou 'production'
        'mode' => 'sync',       // 'sync' = resposta final na mesma chamada | 'async' = resultado chega ao URL de callback
        'api_key' => 'oKMQZsv6opHSV5uwf35N4sTvItvBKwif',         // ► "Chave API" do portal (separador Testes/Produção)
        'public_key' => 'MIICIjANBgkqhkiG9w0BAQEFAAOCAg8AMIICCgKCAgEAmptSWqV7cGUUJJhUBxsMLonux24u+FoTlrb+4Kgc6092JIszmI1QUoMohaDDXSVueXx6IXwYGsjjWY32HGXj1iQhkALXfObJ4DqXn5h6E8y5/xQYNAyd5bpN5Z8r892B6toGzZQVB7qtebH4apDjmvTi5FGZVjVYxalyyQkj4uQbbRQjgCkubSi45Xl4CGtLqZztsKssWz3mcKncgTnq3DHGYYEYiKq0xIj100LGbnvNz20Sgqmw/cH+Bua4GJsWYLEqf/h/yiMgiBbxFxsnwZl0im5vXDlwKPw+QnO2fscDhxZFAwV06bgG0oEoWm9FnjMsfvwm0rUNYFlZ+TOtCEhmhtFp+Tsx9jPCuOd5h2emGdSKD8A6jtwhNa7oQ8RtLEEqwAn44orENa1ibOkxMiiiFpmmJkwgZPOG/zMCjXIrrhDWTDUOZaPx/lEQoInJoE2i43VN/HTGCCw8dKQAwg0jsEXau5ixD0GUothqvuX3B9taoeoFAIvUPEq35YulprMM7ThdKodSHvhnwKG82dCsodRwY428kg2xM/UjiTENog4B6zzZfPhMxFlOSFX4MnrqkAS+8Jamhy1GgoHkEMrsT5+/ofjCx0HjKbT5NuA2V/lmzgJLl3jIERadLzuTYnKGWxVJcGLkWXlEPYLbiaKzbJb2sYxt+Kt5OxQqC1MCAwEAAQ==',         // ► botão "Chave Pública" do portal (texto base64 que começa por MII...)
        'host' => 'api.sandbox.vm.co.mz',               // ► em produção: o endereço indicado no separador Produção
        'port' => 18352,
        'path' => '/ipg/v1x/c2bPayment/singleStage/',
        'service_provider_code' => '171717',                 // ► em produção: o código curto (short code) da empresa
        'origin' => 'developer.mpesa.vm.co.mz',            // valor do cabeçalho Origin indicado na documentação
        'verify_ssl' => true,                                // se o sandbox falhar por certificado, ponha false (SÓ no sandbox)
        'timeout' => 90,                                    // segundos à espera do PIN do cliente (a API espera até ~60 s)
        'callback_secret' => 'b8a0488f413e406347879e5d77100ea7',                // protege o URL de callback (modo async)
    ],
];
