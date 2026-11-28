<?php
/** Processa um lote da fila (chamado pelo painel em ciclo enquanto a página do relatório está aberta). */
require __DIR__ . '/../api/newsletter/lib/bootstrap.php';
nl_admin_require(true);
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    nl_json(405, ['ok' => false, 'error' => 'Método não permitido.']);
}
nl_csrf_check(true);
session_write_close();   // não bloquear outros pedidos do painel durante o envio

try {
    $cid = (int) ($_POST['id'] ?? 0);
    $r   = nl_process_queue(nl_batch_size(), 20);
    $camp = nl_camp_get($cid);
    if ($camp === null) {
        nl_json(404, ['ok' => false, 'error' => 'Campanha não encontrada.']);
    }
    nl_json(200, [
        'ok'      => true,
        'status'  => $camp['status'],
        'label'   => nl_camp_statuses()[$camp['status']],
        'stats'   => nl_camp_stats($cid),
        'limited' => $r['limited'],
        'batch'   => ['sent' => $r['sent'], 'failed' => $r['failed']],
    ]);
} catch (Throwable $e) {
    nl_log('send: ' . $e->getMessage());
    nl_json(500, ['ok' => false, 'error' => 'Erro ao enviar o lote. Veja o ficheiro newsletter.log.']);
}
