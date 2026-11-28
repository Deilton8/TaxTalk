<?php
// TAX TALK — Newsletter: processa a fila de envio (e inicia campanhas agendadas).
//
// Configure no cPanel > Tarefas Cron (a cada 5 minutos). Exemplos (campos: minuto hora dia mês dia-da-semana):
//   MIN=*/5  ->  php /home/UTILIZADOR/public_html/api/newsletter/cron.php
// ou, se o alojamento só permitir endereços web:
//   MIN=*/5  ->  wget -q -O - "https://taxtalkmz.com/api/newsletter/cron.php?key=CHAVE_DO_CRON"
// A CHAVE_DO_CRON está em config.php (cron_key) e na página Definições do painel.
require __DIR__ . '/lib/bootstrap.php';

$isCli = (PHP_SAPI === 'cli');
if (!$isCli) {
    $key = (string) ($_GET['key'] ?? '');
    if ($key === '' || !hash_equals((string) nl_cfg('cron_key'), $key)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Forbidden');
    }
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
}

try {
    $r = nl_process_queue(200, 45);
    nl_setting_set('cron_last', nl_now());
    echo 'OK enviados=' . $r['sent'] . ' falhados=' . $r['failed'] . ' ignorados=' . $r['skipped'] . ($r['limited'] ? ' limite-horario' : '') . "\n";
} catch (Throwable $e) {
    nl_log('cron: ' . $e->getMessage());
    http_response_code(500);
    echo "ERRO\n";
}
