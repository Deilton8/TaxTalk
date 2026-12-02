<?php
$ost = \App\Modules\Checkout\Models\Order::statuses();
$qs  = http_build_query(array_filter(['status' => $status, 'event' => $eventId ?: '', 'q' => $q], function ($v) { return $v !== ''; }));
$pages = (int) ceil($total / $per);
?>
<div class="ad-title"><h1>Pedidos</h1>
  <div class="ad-actions"><a class="bl-btn bl-btn--ghost" href="<?= e(url('/admin/exportar?tipo=pedidos' . ($eventId ? '&event=' . $eventId : ''))) ?>">Exportar pedidos (CSV)</a></div></div>
<nav class="ad-tabs" aria-label="Filtrar por estado">
  <a href="<?= e(url('/admin/pedidos')) ?>"<?= $status === '' ? ' class="is-active"' : '' ?>>Todos</a>
  <?php foreach ($ost as $k => $lab): ?><a href="<?= e(url('/admin/pedidos?status=' . $k)) ?>"<?= $status === $k ? ' class="is-active"' : '' ?>><?= e($lab) ?> (<?= (int) (isset($counts[$k]) ? $counts[$k] : 0) ?>)</a><?php endforeach; ?>
</nav>
<form class="ad-filter" method="get" action="<?= e(url('/admin/pedidos')) ?>">
  <input class="bl-in" type="search" name="q" value="<?= e($q) ?>" placeholder="Pedido, nome, e-mail ou telefone" aria-label="Pesquisar">
  <select class="bl-in" name="event" aria-label="Evento"><option value="">Todos os eventos</option><?php foreach ($events as $ev): ?><option value="<?= (int) $ev['id'] ?>"<?= (int) $eventId === (int) $ev['id'] ? ' selected' : '' ?>><?= e($ev['title']) ?></option><?php endforeach; ?></select>
  <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
  <button class="bl-btn bl-btn--ghost" type="submit">Filtrar</button>
</form>
<section class="ad-card ad-card--flush">
<?php if (!$rows): ?><p class="ad-empty">Nenhum pedido encontrado.</p><?php else: ?>
<div class="ad-table-w"><table class="ad-table"><thead><tr><th>Pedido</th><th>Evento</th><th>Comprador</th><th>M-Pesa</th><th>Total</th><th>Estado</th><th>Criado</th></tr></thead><tbody>
<?php foreach ($rows as $o): ?><tr>
  <td data-l="Pedido"><a href="<?= e(url('/admin/pedidos/' . $o['id'])) ?>"><?= e($o['ref']) ?></a></td><td data-l="Evento"><?= e($o['event_title']) ?></td>
  <td data-l="Comprador"><?= e($o['buyer_name']) ?><br><small><?= e($o['buyer_email']) ?></small></td><td data-l="M-Pesa"><?= e($o['msisdn']) ?></td>
  <td data-l="Total"><?= e(money($o['total'])) ?></td><td data-l="Estado"><span class="bl-badge bl-badge--<?= e($o['status']) ?>"><?= e($ost[$o['status']]) ?></span></td>
  <td data-l="Criado"><?= e(local_fmt($o['created_at'])) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
</section>
<?php if ($pages > 1): $sep = $qs !== '' ? '&' : ''; ?>
<nav class="ad-pager" aria-label="Páginas">
  <?php if ($page > 1): ?><a href="<?= e(url('/admin/pedidos?' . $qs . $sep . 'page=' . ($page - 1))) ?>">&larr; Anterior</a><?php endif; ?>
  <span>Página <?= (int) $page ?> de <?= $pages ?> · <?= (int) $total ?> pedidos</span>
  <?php if ($page < $pages): ?><a href="<?= e(url('/admin/pedidos?' . $qs . $sep . 'page=' . ($page + 1))) ?>">Seguinte &rarr;</a><?php endif; ?>
</nav><?php endif; ?>
