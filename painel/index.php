<?php
require __DIR__ . '/../api/newsletter/lib/bootstrap.php';
require __DIR__ . '/_layout.php';

try {
    $admin = nl_admin_require();
    $counts = nl_sub_counts();
    $growth = nl_sub_growth(30);
    $recent = nl_sub_list([], 1, 6);
    $recent = $recent[0];
    $camps  = nl_camp_list(5);
    $statuses = nl_sub_statuses();
    $cstat    = nl_camp_statuses();

    $new30 = 0;
    $peak  = 1;
    foreach ($growth as $g) {
        $new30 += $g['count'];
        $peak = max($peak, $g['count']);
    }

    // verificações de saúde do sistema
    $cron    = nl_setting('cron_last', '');
    $cronOk  = $cron !== '' && strtotime($cron . ' UTC') > time() - 1800;
    $checks = [
        [nl_valid_email(nl_from_email()), 'Remetente', nl_from_email() . ' · envio por ' . (nl_cfg('mail.transport', 'mail') === 'smtp' ? 'SMTP' : 'mail() do alojamento')],
        [nl_is_https(), 'HTTPS', nl_is_https() ? 'Ligação segura activa.' : 'Active o HTTPS: sem ele a palavra-passe viaja sem cifra.'],
        [$cronOk, 'Cron', $cron !== '' ? 'Última execução: ' . nl_fmt_date($cron) : 'Ainda não executado. Necessário só para envios agendados / automáticos (veja Definições).'],
        [true, 'Base de dados', 'MySQL ligada (' . nl_cfg('db.name', '') . ').'],
    ];
    $perHour = nl_per_hour();
    $usedHour = nl_sent_last_hour();
} catch (Throwable $e) {
    nl_log('dashboard: ' . $e->getMessage());
    nl_fail($e);
}

pn_head('Painel', 'dashboard', $admin);
?>
<div class="pn-title"><h1>Painel</h1><a class="pn-btn" href="campaign.php"><?= pn_icon('plus') ?><span>Nova campanha</span></a></div>

<section class="pn-kpis" aria-label="Resumo">
  <article class="pn-kpi"><span>Subscritores activos</span><strong><?= (int) $counts['active'] ?></strong><small>+<?= (int) $new30 ?> nos últimos 30 dias</small></article>
  <article class="pn-kpi"><span>Por confirmar</span><strong><?= (int) $counts['pending'] ?></strong><small>aguardam o e-mail de confirmação</small></article>
  <article class="pn-kpi"><span>Cancelados</span><strong><?= (int) $counts['unsubscribed'] ?></strong><small>não recebem mais e-mails</small></article>
  <article class="pn-kpi"><span>Enviados na última hora</span><strong><?= (int) $usedHour ?></strong><small><?= $perHour > 0 ? 'limite: ' . (int) $perHour . ' por hora' : 'sem limite definido' ?></small></article>
</section>

<div class="pn-grid">
  <section class="pn-card pn-span2" aria-labelledby="g-t">
    <h2 id="g-t">Novas subscrições (30 dias)</h2>
    <div class="pn-chart" role="img" aria-label="Gráfico de novas subscrições confirmadas por dia, últimos 30 dias">
      <?php foreach ($growth as $g): $hh = $g['count'] > 0 ? max(6, (int) round($g['count'] * 100 / $peak)) : 2; ?>
        <div class="pn-col" title="<?= h(date('d/m', strtotime($g['date']))) ?>: <?= (int) $g['count'] ?>"><i style="height:<?= $hh ?>%"></i></div>
      <?php endforeach; ?>
    </div>
    <div class="pn-chart-x"><span><?= h(date('d/m', strtotime($growth[0]['date']))) ?></span><span><?= h(date('d/m', strtotime($growth[count($growth) - 1]['date']))) ?></span></div>
  </section>

  <section class="pn-card" aria-labelledby="s-t">
    <h2 id="s-t">Estado do sistema</h2>
    <ul class="pn-health">
      <?php foreach ($checks as $c): ?>
        <li class="<?= $c[0] ? 'ok' : 'warn' ?>"><b><?= h($c[1]) ?></b><span><?= h($c[2]) ?></span></li>
      <?php endforeach; ?>
    </ul>
  </section>

  <section class="pn-card pn-span2" aria-labelledby="c-t">
    <div class="pn-card-h"><h2 id="c-t">Últimas campanhas</h2><a href="campaigns.php">Ver todas</a></div>
    <?php if (!$camps): ?>
      <p class="pn-empty">Ainda não criou nenhuma campanha. <a href="campaign.php">Criar a primeira</a>.</p>
    <?php else: ?>
    <div class="pn-table-w"><table class="pn-table">
      <thead><tr><th>Assunto</th><th>Estado</th><th>Enviados</th><th>Aberturas</th><th>Cliques</th></tr></thead>
      <tbody>
      <?php foreach ($camps as $c): $sent = (int) $c['sent_count']; ?>
        <tr>
          <td data-l="Assunto"><a href="<?= $c['status'] === 'draft' || $c['status'] === 'scheduled' ? 'campaign.php?id=' : 'report.php?id=' ?><?= (int) $c['id'] ?>"><?= h($c['subject']) ?></a></td>
          <td data-l="Estado"><?= pn_badge($c['status'], $cstat) ?></td>
          <td data-l="Enviados"><?= $sent ?></td>
          <td data-l="Aberturas"><?= $sent > 0 ? round($c['opened_count'] * 100 / $sent, 1) . '%' : '—' ?></td>
          <td data-l="Cliques"><?= $sent > 0 ? round($c['clicked_count'] * 100 / $sent, 1) . '%' : '—' ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody></table></div>
    <?php endif; ?>
  </section>

  <section class="pn-card" aria-labelledby="r-t">
    <div class="pn-card-h"><h2 id="r-t">Últimos subscritores</h2><a href="subscribers.php">Ver todos</a></div>
    <?php if (!$recent): ?>
      <p class="pn-empty">Sem subscritores ainda.</p>
    <?php else: ?>
      <ul class="pn-list">
      <?php foreach ($recent as $r): ?>
        <li><span><?= h($r['email']) ?></span><?= pn_badge($r['status'], $statuses) ?></li>
      <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</div>
<?php pn_foot();
