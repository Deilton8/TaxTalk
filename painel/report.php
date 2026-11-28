<?php
require __DIR__ . '/../api/newsletter/lib/bootstrap.php';
require __DIR__ . '/_layout.php';

try {
    $admin = nl_admin_require();
    $id   = (int) pn_get('id', '0');
    $camp = nl_camp_get($id);
    if ($camp === null) {
        pn_flash('Campanha não encontrada.', 'err');
        pn_redirect('campaigns.php');
    }
    if (in_array($camp['status'], ['draft', 'scheduled'], true)) {
        pn_redirect('campaign.php?id=' . $id);
    }

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        nl_csrf_check();
        $action = pn_post('action');
        if ($action === 'pause') {
            nl_camp_pause($id);
            pn_flash('Envio em pausa. Pode retomá-lo quando quiser.');
        } elseif ($action === 'resume') {
            nl_camp_resume($id);
            pn_flash('Envio retomado.');
            pn_redirect('report.php?id=' . $id . '&run=1');
        } elseif ($action === 'requeue') {
            $n = nl_camp_requeue_failed($id);
            pn_flash($n . ' mensagem(ns) falhada(s) colocada(s) de novo na fila.');
            pn_redirect('report.php?id=' . $id . '&run=1');
        } elseif ($action === 'duplicate') {
            $new = nl_camp_duplicate($id);
            if ($new) {
                pn_redirect('campaign.php?id=' . $new);
            }
        }
        pn_redirect('report.php?id=' . $id);
    }

    $stats  = nl_camp_stats($id);
    $links  = nl_camp_top_links($id, 8);
    $filter = pn_get('s');
    $page   = max(1, (int) pn_get('page', '1'));
    $per    = 25;
    list($rows, $total) = nl_camp_deliveries($id, $filter, $page, $per);
    $cstat  = nl_camp_statuses();
    $done   = $stats['sent'] + $stats['failed'] + $stats['skipped'];
    $pct    = $stats['total'] > 0 ? (int) floor($done * 100 / $stats['total']) : 0;
    $run    = ($camp['status'] === 'sending');
} catch (Throwable $e) {
    nl_log('report: ' . $e->getMessage());
    nl_fail($e);
}

$dst = ['queued' => 'Na fila', 'sending' => 'A enviar', 'sent' => 'Enviado', 'failed' => 'Falhou', 'skipped' => 'Ignorado'];
$base = 'report.php?id=' . $id . ($filter !== '' ? '&s=' . urlencode($filter) : '');
pn_head('Relatório', 'campaigns', $admin);
?>
<div class="pn-title"><h1><?= h($camp['subject']) ?></h1><a class="pn-btn pn-btn--ghost" href="campaigns.php">&larr; Campanhas</a></div>
<p class="pn-meta"><span data-status><?= pn_badge($camp['status'], $cstat) ?></span>
  <span>Iniciada: <?= h(nl_fmt_date($camp['started_at'])) ?></span>
  <?php if ($camp['finished_at']): ?><span>Concluída: <?= h(nl_fmt_date($camp['finished_at'])) ?></span><?php endif; ?>
  <span>Segmento: <?= h($camp['segment_profile'] !== '' ? $camp['segment_profile'] : 'todos os activos') ?></span></p>

<section class="pn-card" id="runner" data-id="<?= (int) $id ?>" data-run="<?= $run && pn_get('run') === '1' ? '1' : '0' ?>" data-sending="<?= $run ? '1' : '0' ?>" data-url="send.php">
  <div class="pn-progress" role="progressbar" aria-label="Progresso do envio" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $pct ?>"><i data-bar style="width:<?= $pct ?>%"></i></div>
  <p class="pn-progress-t"><strong data-pct><?= $pct ?>%</strong> · <span data-done><?= (int) $done ?></span> de <span data-total><?= (int) $stats['total'] ?></span> processados <span class="pn-runmsg" data-msg role="status"></span></p>
  <div class="pn-actions">
    <?php if ($camp['status'] === 'sending'): ?>
      <button type="button" class="pn-btn" data-run-btn>Continuar envio</button>
      <form method="post"><?= nl_csrf_field() ?><button type="submit" name="action" value="pause" class="pn-btn pn-btn--ghost">Pausar</button></form>
    <?php elseif ($camp['status'] === 'paused'): ?>
      <form method="post"><?= nl_csrf_field() ?><button type="submit" name="action" value="resume" class="pn-btn">Retomar envio</button></form>
    <?php endif; ?>
    <?php if ($stats['failed'] > 0): ?>
      <form method="post"><?= nl_csrf_field() ?><button type="submit" name="action" value="requeue" class="pn-btn pn-btn--ghost">Reenviar falhadas (<?= (int) $stats['failed'] ?>)</button></form>
    <?php endif; ?>
    <form method="post"><?= nl_csrf_field() ?><button type="submit" name="action" value="duplicate" class="pn-btn pn-btn--ghost">Duplicar</button></form>
  </div>
  <?php if ($camp['status'] === 'sending'): ?><p class="pn-hint">Mantenha esta página aberta para o envio avançar, ou configure o cron (Definições) para enviar em segundo plano.</p><?php endif; ?>
</section>

<section class="pn-kpis" aria-label="Estatísticas">
  <article class="pn-kpi"><span>Enviados</span><strong data-stat="sent"><?= (int) $stats['sent'] ?></strong><small>de <span data-stat="total"><?= (int) $stats['total'] ?></span> destinatários</small></article>
  <article class="pn-kpi"><span>Aberturas únicas</span><strong><span data-stat="opened"><?= (int) $stats['opened'] ?></span></strong><small><?= h((string) $stats['open_rate']) ?>% dos enviados</small></article>
  <article class="pn-kpi"><span>Cliques únicos</span><strong><span data-stat="clicked"><?= (int) $stats['clicked'] ?></span></strong><small><?= h((string) $stats['click_rate']) ?>% · <?= (int) $stats['clicks_total'] ?> cliques no total</small></article>
  <article class="pn-kpi"><span>Falhas</span><strong data-stat="failed"><?= (int) $stats['failed'] ?></strong><small><?= (int) $stats['skipped'] ?> ignorado(s)</small></article>
</section>
<?php if (!nl_tracking_enabled()): ?><p class="pn-hint">O rastreio de aberturas e cliques está desactivado (Definições).</p><?php endif; ?>

<div class="pn-grid">
  <section class="pn-card pn-span2">
    <h2>Mensagens</h2>
    <nav class="pn-tabs" aria-label="Filtrar mensagens">
      <a href="report.php?id=<?= (int) $id ?>"<?= $filter === '' ? ' class="is-active"' : '' ?>>Todas</a>
      <?php foreach ($dst as $k => $lab): ?><a href="report.php?id=<?= (int) $id ?>&amp;s=<?= h($k) ?>"<?= $filter === $k ? ' class="is-active"' : '' ?>><?= h($lab) ?></a><?php endforeach; ?>
    </nav>
    <?php if (!$rows): ?><p class="pn-empty">Sem mensagens neste filtro.</p><?php else: ?>
    <div class="pn-table-w"><table class="pn-table">
      <thead><tr><th>Destinatário</th><th>Estado</th><th>Enviado</th><th>Aberto</th><th>Clicou</th></tr></thead><tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td data-l="Destinatário"><?= h($r['email']) ?></td>
          <td data-l="Estado"><span class="pn-badge pn-badge--d-<?= h($r['status']) ?>"><?= h(isset($dst[$r['status']]) ? $dst[$r['status']] : $r['status']) ?></span><?= $r['error'] !== '' ? '<br><small class="pn-err">' . h($r['error']) . '</small>' : '' ?></td>
          <td data-l="Enviado"><?= h(nl_fmt_date($r['sent_at'])) ?></td>
          <td data-l="Aberto"><?= $r['opened_at'] ? h(nl_fmt_date($r['opened_at'])) . ((int) $r['open_count'] > 1 ? ' (' . (int) $r['open_count'] . '×)' : '') : '—' ?></td>
          <td data-l="Clicou"><?= $r['clicked_at'] ? h(nl_fmt_date($r['clicked_at'])) : '—' ?></td>
        </tr>
      <?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
    <?= pn_pager($page, $total, $per, $base) ?>
  </section>

  <section class="pn-card">
    <h2>Ligações mais clicadas</h2>
    <?php if (!$links): ?><p class="pn-empty">Ainda sem cliques.</p><?php else: ?>
      <ol class="pn-list pn-list--links">
      <?php foreach ($links as $l): ?><li><span class="pn-url" title="<?= h($l['url']) ?>"><?= h($l['url']) ?></span><b><?= (int) $l['clicks'] ?></b></li><?php endforeach; ?>
      </ol>
    <?php endif; ?>
    <p class="pn-hint">As aberturas são estimativas: alguns clientes de e-mail bloqueiam ou antecipam o carregamento de imagens.</p>
  </section>
</div>
<?php pn_foot();
