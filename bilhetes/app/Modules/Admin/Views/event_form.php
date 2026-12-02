<?php
$v = $ev ? $ev : ['id' => 0, 'title' => '', 'summary' => '', 'description' => '', 'venue' => '', 'city' => '', 'starts_at' => null, 'ends_at' => null, 'image' => '', 'status' => 'draft', 'slug' => ''];
$base = $ev ? url('/admin/eventos/' . (int) $ev['id']) : '';
?>
<div class="ad-title"><h1><?= $ev ? 'Editar evento' : 'Novo evento' ?></h1>
  <div class="ad-actions"><a class="bl-btn bl-btn--ghost" href="<?= e(url('/admin/eventos')) ?>">&larr; Eventos</a>
  <?php if ($ev): ?><a class="bl-btn bl-btn--ghost" href="<?= e(url('/evento/' . $ev['slug'])) ?>" target="_blank" rel="noopener">Ver página pública</a><?php endif; ?></div></div>

<form method="post" action="<?= e(url('/admin/eventos/guardar')) ?>" enctype="multipart/form-data" class="ad-card ad-form">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $v['id'] ?>">
  <div class="bl-field"><label for="e-title">Título</label><input class="bl-in" id="e-title" name="title" maxlength="160" required value="<?= e($v['title']) ?>"></div>
  <div class="bl-field"><label for="e-sum">Resumo <small>(aparece na lista de eventos)</small></label><input class="bl-in" id="e-sum" name="summary" maxlength="300" value="<?= e($v['summary']) ?>"></div>
  <div class="bl-field"><label for="e-desc">Descrição</label><textarea class="bl-in" id="e-desc" name="description" rows="8"><?= e($v['description']) ?></textarea></div>
  <div class="ad-row"><div class="bl-field"><label for="e-venue">Local</label><input class="bl-in" id="e-venue" name="venue" maxlength="160" value="<?= e($v['venue']) ?>"></div>
    <div class="bl-field"><label for="e-city">Cidade</label><input class="bl-in" id="e-city" name="city" maxlength="80" value="<?= e($v['city']) ?>"></div></div>
  <div class="ad-row ad-row--3">
    <div class="bl-field"><label for="e-start">Início</label><input class="bl-in" id="e-start" type="datetime-local" name="starts_at" required value="<?= e(local_input($v['starts_at'])) ?>"></div>
    <div class="bl-field"><label for="e-end">Fim <small>(opcional)</small></label><input class="bl-in" id="e-end" type="datetime-local" name="ends_at" value="<?= e(local_input($v['ends_at'])) ?>"></div>
    <div class="bl-field"><label for="e-status">Estado</label><select class="bl-in" id="e-status" name="status"><?php foreach ($statuses as $k => $lab): ?><option value="<?= e($k) ?>"<?= $v['status'] === $k ? ' selected' : '' ?>><?= e($lab) ?></option><?php endforeach; ?></select></div>
  </div>
  <div class="bl-field"><label for="e-img">Imagem de capa <small>(JPG, PNG ou WEBP, até 3 MB; ideal 1600×900)</small></label>
    <?php if ($v['image'] !== ''): ?><img class="ad-thumb" src="<?= e(url('/uploads/' . $v['image'])) ?>" alt=""><label class="bl-check"><input type="checkbox" name="remove_image" value="1"><span>Remover a imagem actual</span></label><?php endif; ?>
    <input class="bl-in" id="e-img" type="file" name="image" accept="image/jpeg,image/png,image/webp"></div>
  <p class="bl-fine">Só os eventos <strong>Publicados</strong> aparecem ao público. Dados em rascunho só os administradores os veem.</p>
  <div class="ad-actions"><button class="bl-btn" type="submit">Guardar evento</button></div>
</form>

<?php if ($ev): ?>
<section class="ad-card ad-mt">
  <div class="ad-title"><h2>Bilhetes</h2><a class="bl-btn bl-btn--ghost" href="<?= e($base . '/editar?tipo=novo') ?>">Novo tipo de bilhete</a></div>
  <?php if (!$types): ?><p class="ad-empty">Sem tipos de bilhete. Crie pelo menos um (ex.: Geral, VIP) para abrir as vendas.</p><?php else: ?>
  <div class="ad-table-w"><table class="ad-table"><thead><tr><th>Nome</th><th>Preço</th><th>Lotação</th><th>Vendidos</th><th>Reservados</th><th>Disponíveis</th><th>Estado</th><th></th></tr></thead><tbody>
  <?php foreach ($types as $t): ?><tr>
    <td data-l="Nome"><a href="<?= e($base . '/editar?tipo=' . (int) $t['id']) ?>"><?= e($t['name']) ?></a></td><td data-l="Preço"><?= (float) $t['price'] > 0 ? e(money($t['price'])) : 'Gratuito' ?></td>
    <td data-l="Lotação"><?= (int) $t['capacity'] ?></td><td data-l="Vendidos"><?= (int) $t['sold'] ?></td><td data-l="Reservados"><?= (int) $t['held'] ?></td><td data-l="Disponíveis"><?= (int) $t['available'] ?></td>
    <td data-l="Estado"><?= e(\App\Modules\Events\Models\TicketType::stateLabel(\App\Modules\Events\Models\TicketType::state($t))) ?></td>
    <td class="ad-r"><a href="<?= e($base . '/editar?tipo=' . (int) $t['id']) ?>">Editar</a>
      <form method="post" action="<?= e($base . '/bilhetes/' . (int) $t['id'] . '/apagar') ?>" class="ad-inline"><?= csrf_field() ?><button type="submit" class="ad-linkbtn ad-linkbtn--danger" data-confirm="Eliminar este tipo de bilhete?">Eliminar</button></form></td>
  </tr><?php endforeach; ?></tbody></table></div><?php endif; ?>

  <?php if ($editType): $tv = $editType + ['name' => '', 'description' => '', 'price' => '0', 'capacity' => 100, 'max_per_order' => 10, 'sale_start' => null, 'sale_end' => null, 'active' => 1, 'sort' => 0]; ?>
  <form method="post" action="<?= e($base . '/bilhetes') ?>" class="ad-form ad-sep">
    <?= csrf_field() ?><input type="hidden" name="type_id" value="<?= (int) $tv['id'] ?>">
    <h2><?= (int) $tv['id'] > 0 ? 'Editar tipo de bilhete' : 'Novo tipo de bilhete' ?></h2>
    <div class="ad-row"><div class="bl-field"><label for="t-name">Nome</label><input class="bl-in" id="t-name" name="name" maxlength="100" required value="<?= e($tv['name']) ?>" placeholder="Geral, VIP, Estudante…"></div>
      <div class="bl-field"><label for="t-desc">Descrição <small>(opcional)</small></label><input class="bl-in" id="t-desc" name="description" maxlength="255" value="<?= e($tv['description']) ?>"></div></div>
    <div class="ad-row ad-row--3"><div class="bl-field"><label for="t-price">Preço (MT) <small>(0 = gratuito)</small></label><input class="bl-in" id="t-price" name="price" inputmode="decimal" required value="<?= e(rtrim(rtrim(number_format((float) $tv['price'], 2, ',', ''), '0'), ',')) ?>"></div>
      <div class="bl-field"><label for="t-cap">Lotação (nº de bilhetes)</label><input class="bl-in" id="t-cap" name="capacity" type="number" min="1" max="100000" required value="<?= (int) $tv['capacity'] ?>"></div>
      <div class="bl-field"><label for="t-max">Máx. por compra</label><input class="bl-in" id="t-max" name="max_per_order" type="number" min="1" max="50" required value="<?= (int) $tv['max_per_order'] ?>"></div></div>
    <div class="ad-row ad-row--3"><div class="bl-field"><label for="t-ss">Vendas abrem <small>(opcional)</small></label><input class="bl-in" id="t-ss" type="datetime-local" name="sale_start" value="<?= e(local_input($tv['sale_start'])) ?>"></div>
      <div class="bl-field"><label for="t-se">Vendas fecham <small>(opcional)</small></label><input class="bl-in" id="t-se" type="datetime-local" name="sale_end" value="<?= e(local_input($tv['sale_end'])) ?>"></div>
      <div class="bl-field"><label for="t-sort">Ordem na lista</label><input class="bl-in" id="t-sort" name="sort" type="number" value="<?= (int) $tv['sort'] ?>"></div></div>
    <label class="bl-check"><input type="checkbox" name="active" value="1"<?= (int) $tv['active'] ? ' checked' : '' ?>><span>À venda (desmarque para esconder temporariamente)</span></label>
    <div class="ad-actions"><button class="bl-btn" type="submit">Guardar tipo de bilhete</button><a class="bl-btn bl-btn--ghost" href="<?= e($base . '/editar') ?>">Cancelar</a></div>
  </form><?php endif; ?>
</section>

<section class="ad-card ad-mt"><h2>Zona de perigo</h2>
  <p class="ad-hint">Só é possível eliminar eventos sem pedidos. Para parar as vendas altere o estado para «Cancelado» ou «Rascunho».</p>
  <form method="post" action="<?= e($base . '/apagar') ?>"><?= csrf_field() ?><button type="submit" class="bl-btn bl-btn--danger" data-confirm="Eliminar este evento definitivamente?">Eliminar evento</button></form>
</section>
<?php endif; ?>
