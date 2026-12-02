<div class="ad-title"><h1>Eventos</h1><a class="bl-btn" href="<?= e(url('/admin/eventos/novo')) ?>">Novo evento</a></div>
<section class="ad-card ad-card--flush">
<?php if (!$events): ?><p class="ad-empty">Ainda não criou nenhum evento.</p><?php else: ?>
<div class="ad-table-w"><table class="ad-table"><thead><tr><th>Evento</th><th>Data</th><th>Estado</th><th>Vendidos</th><th>Entradas</th><th>Receita</th><th></th></tr></thead><tbody>
<?php foreach ($events as $ev): ?><tr>
  <td data-l="Evento"><a href="<?= e(url('/admin/eventos/' . $ev['id'] . '/editar')) ?>"><?= e($ev['title']) ?></a></td>
  <td data-l="Data"><?= e(local_fmt($ev['starts_at'])) ?></td>
  <td data-l="Estado"><span class="bl-badge bl-badge--<?= e($ev['status']) ?>"><?= e(\App\Modules\Events\Models\Event::statuses()[$ev['status']]) ?></span></td>
  <td data-l="Vendidos"><?= (int) $ev['tickets_sold'] ?></td><td data-l="Entradas"><?= (int) $ev['tickets_used'] ?></td>
  <td data-l="Receita"><?= e(money($ev['revenue'])) ?></td>
  <td class="ad-r"><a href="<?= e(url('/admin/eventos/' . $ev['id'] . '/editar')) ?>">Editar</a> · <a href="<?= e(url('/evento/' . $ev['slug'])) ?>" target="_blank" rel="noopener">Ver</a> · <a href="<?= e(url('/admin/exportar?event=' . $ev['id'])) ?>">CSV</a></td>
</tr><?php endforeach; ?></tbody></table></div>
<?php endif; ?>
</section>
