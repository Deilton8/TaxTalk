<?php $ost = \App\Modules\Checkout\Models\Order::statuses(); ?>
<div class="ad-title"><h1>Painel</h1><a class="bl-btn" href="<?= e(url('/admin/eventos/novo')) ?>">Novo evento</a></div>
<?php if ($kpi['review'] > 0): ?>
  <div class="bl-alert bl-alert--err"><strong><?= (int) $kpi['review'] ?> pedido(s) em verificação</strong>: o resultado do pagamento M-Pesa ficou incerto. <a href="<?= e(url('/admin/pedidos?status=review')) ?>">Ver pedidos</a> e confirme no portal M-Pesa.</div>
<?php endif; ?>
<section class="ad-kpis" aria-label="Resumo">
  <article class="ad-kpi"><span>Receita (pagos)</span><strong><?= e(money($kpi['revenue'])) ?></strong><small><?= (int) $kpi['orders'] ?> pedidos pagos</small></article>
  <article class="ad-kpi"><span>Bilhetes vendidos</span><strong><?= (int) $kpi['tickets'] ?></strong><small>sem contar anulados</small></article>
  <article class="ad-kpi"><span>Entradas registadas</span><strong><?= (int) $kpi['used'] ?></strong><small>validados na portaria</small></article>
  <article class="ad-kpi"><span>A pagar agora</span><strong><?= (int) $kpi['pending'] ?></strong><small>reservas activas</small></article>
</section>
<div class="ad-grid">
  <section class="ad-card ad-span2"><h2>Próximos eventos</h2>
    <?php if (!$events): ?><p class="ad-empty">Sem eventos futuros. <a href="<?= e(url('/admin/eventos/novo')) ?>">Criar o primeiro</a>.</p><?php else: ?>
    <div class="ad-bars">
      <?php foreach ($events as $ev): $pct = (int) $ev['cap'] > 0 ? min(100, (int) round($ev['sold'] * 100 / $ev['cap'])) : 0; ?>
        <div class="ad-bar"><span><a href="<?= e(url('/admin/eventos/' . $ev['id'] . '/editar')) ?>"><b><?= e($ev['title']) ?></b></a> · <?= e(local_fmt($ev['starts_at'], 'd/m/Y H:i')) ?> · <?= (int) $ev['sold'] ?> / <?= (int) $ev['cap'] ?> bilhetes · <?= e(money($ev['revenue'])) ?> · entradas <?= (int) $ev['used'] ?></span><progress class="ad-progress" value="<?= (int) $ev['sold'] ?>" max="<?= max(1, (int) $ev['cap']) ?>"><?= $pct ?>%</progress></div>
      <?php endforeach; ?>
    </div><?php endif; ?>
  </section>
  <section class="ad-card"><h2>Atalhos</h2>
    <p class="ad-actions"><a class="bl-btn bl-btn--ghost" href="<?= e(url('/admin/portaria')) ?>">Abrir portaria</a><a class="bl-btn bl-btn--ghost" href="<?= e(url('/admin/exportar')) ?>">Exportar participantes</a></p>
  </section>
  <section class="ad-card ad-span2"><div class="ad-title"><h2>Últimos pedidos</h2><a href="<?= e(url('/admin/pedidos')) ?>">Ver todos</a></div>
    <?php if (!$recent): ?><p class="ad-empty">Ainda sem pedidos.</p><?php else: ?>
    <div class="ad-table-w"><table class="ad-table"><thead><tr><th>Pedido</th><th>Evento</th><th>Comprador</th><th>Total</th><th>Estado</th></tr></thead><tbody>
      <?php foreach ($recent as $o): ?><tr>
        <td data-l="Pedido"><a href="<?= e(url('/admin/pedidos/' . $o['id'])) ?>"><?= e($o['ref']) ?></a></td><td data-l="Evento"><?= e($o['event_title']) ?></td>
        <td data-l="Comprador"><?= e($o['buyer_name']) ?></td><td data-l="Total"><?= e(money($o['total'])) ?></td>
        <td data-l="Estado"><span class="bl-badge bl-badge--<?= e($o['status']) ?>"><?= e($ost[$o['status']]) ?></span></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
  </section>
</div>
