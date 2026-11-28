<?php
require __DIR__ . '/../api/newsletter/lib/bootstrap.php';
require __DIR__ . '/_layout.php';

try {
    $admin = nl_admin_require();
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        nl_csrf_check();
        $id = (int) pn_post('id', '0');
        if (pn_post('action') === 'duplicate') {
            $new = nl_camp_duplicate($id);
            if ($new) {
                pn_flash('Campanha duplicada. Pode editar a cópia.');
                pn_redirect('campaign.php?id=' . $new);
            }
        } elseif (pn_post('action') === 'delete') {
            list($ok, $msg) = nl_camp_delete($id);
            pn_flash($ok ? 'Campanha eliminada.' : $msg, $ok ? 'ok' : 'err');
        }
        pn_redirect('campaigns.php');
    }
    $page  = max(1, (int) pn_get('page', '1'));
    $per   = 20;
    $total = nl_camp_count();
    $camps = nl_camp_list($per, ($page - 1) * $per);
    $cstat = nl_camp_statuses();
} catch (Throwable $e) {
    nl_log('campaigns: ' . $e->getMessage());
    nl_fail($e);
}

pn_head('Campanhas', 'campaigns', $admin);
?>
<div class="pn-title"><h1>Campanhas</h1><a class="pn-btn" href="campaign.php"><?= pn_icon('plus') ?><span>Nova campanha</span></a></div>
<section class="pn-card pn-card--flush">
<?php if (!$camps): ?>
  <p class="pn-empty">Ainda não criou nenhuma campanha. <a href="campaign.php">Criar a primeira</a>.</p>
<?php else: ?>
  <div class="pn-table-w"><table class="pn-table">
    <thead><tr><th>Assunto</th><th>Estado</th><th>Data</th><th>Enviados</th><th>Aberturas</th><th>Cliques</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($camps as $c): $sent = (int) $c['sent_count']; $editable = in_array($c['status'], ['draft', 'scheduled'], true); ?>
      <tr>
        <td data-l="Assunto"><a href="<?= $editable ? 'campaign.php?id=' : 'report.php?id=' ?><?= (int) $c['id'] ?>"><?= h($c['subject']) ?></a></td>
        <td data-l="Estado"><?= pn_badge($c['status'], $cstat) ?></td>
        <td data-l="Data"><?= h(nl_fmt_date($c['status'] === 'scheduled' ? $c['scheduled_at'] : ($c['started_at'] ? $c['started_at'] : $c['created_at']))) ?></td>
        <td data-l="Enviados"><?= $sent ?><?= (int) $c['total'] > 0 ? ' / ' . (int) $c['total'] : '' ?></td>
        <td data-l="Aberturas"><?= $sent > 0 ? round($c['opened_count'] * 100 / $sent, 1) . '%' : '—' ?></td>
        <td data-l="Cliques"><?= $sent > 0 ? round($c['clicked_count'] * 100 / $sent, 1) . '%' : '—' ?></td>
        <td class="pn-r pn-rowact">
          <a href="<?= $editable ? 'campaign.php?id=' : 'report.php?id=' ?><?= (int) $c['id'] ?>"><?= $editable ? 'Editar' : 'Relatório' ?></a>
          <form method="post"><?= nl_csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><button type="submit" name="action" value="duplicate" class="pn-link">Duplicar</button></form>
          <?php if ($c['status'] !== 'sending'): ?>
          <form method="post"><?= nl_csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><button type="submit" name="action" value="delete" class="pn-link pn-link--danger" data-confirm="Eliminar esta campanha e o respectivo relatório?">Eliminar</button></form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
<?php endif; ?>
</section>
<?= pn_pager($page, $total, $per, 'campaigns.php') ?>
<?php pn_foot();
