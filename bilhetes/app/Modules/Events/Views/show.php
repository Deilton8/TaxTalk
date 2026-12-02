<section class="bl-sec"><div class="bl-wrap">
  <nav class="bl-crumb" aria-label="Navegação"><a href="<?= e(url('/')) ?>">Eventos</a> <span>/</span> <?= e($ev['title']) ?></nav>
  <?php if ($preview): ?><div class="bl-alert bl-alert--err">Pré-visualização: este evento está em rascunho e só os administradores o veem.</div><?php endif; ?>
  <div class="bl-detail">
    <div class="bl-detail-main">
      <?php if ($ev['image'] !== ''): ?><img class="bl-cover" src="<?= e(url('/uploads/' . $ev['image'])) ?>" alt=""><?php endif; ?>
      <p class="bl-eyebrow"><?= e(pt_date_long($ev['starts_at'])) ?></p>
      <h1 class="bl-h1"><?= e($ev['title']) ?></h1>
      <p class="bl-place"><?= e(trim($ev['venue'] . ($ev['city'] !== '' ? ', ' . $ev['city'] : ''), ', ')) ?></p>
      <?php if ($ev['summary'] !== ''): ?><p class="bl-lead"><?= e($ev['summary']) ?></p><?php endif; ?>
      <div class="bl-prose"><?= nl2br(e($ev['description'])) ?></div>
    </div>

    <aside class="bl-buy" aria-labelledby="buy-t">
      <h2 class="bl-h2" id="buy-t">Bilhetes</h2>
      <?php if ($ev['status'] === 'cancelled'): ?>
        <p class="bl-alert bl-alert--err">Este evento foi cancelado.</p>
      <?php elseif (!$onSale): ?>
        <p class="bl-alert bl-alert--err">As vendas deste evento estão encerradas.</p>
      <?php elseif (!$types): ?>
        <p class="bl-fine">Os bilhetes ainda não estão disponíveis.</p>
      <?php else: ?>
      <form method="post" action="<?= e(url('/comprar')) ?>" data-buy>
        <?= csrf_field() ?><input type="hidden" name="event_id" value="<?= (int) $ev['id'] ?>">
        <?php foreach ($types as $t): ?>
          <div class="bl-type<?= $t['state'] !== 'open' ? ' is-off' : '' ?>">
            <div class="bl-type-info">
              <strong><?= e($t['name']) ?></strong>
              <?php if ($t['description'] !== ''): ?><span><?= e($t['description']) ?></span><?php endif; ?>
              <b class="bl-type-price"><?= (float) $t['price'] > 0 ? e(money($t['price'])) : 'Gratuito' ?></b>
              <?php if ($t['state'] === 'open' && $t['available'] <= 10): ?><em class="bl-low">Restam <?= (int) $t['available'] ?></em><?php endif; ?>
              <?php if ($t['state'] !== 'open'): ?><em class="bl-low"><?= e(\App\Modules\Events\Models\TicketType::stateLabel($t['state'])) ?></em><?php endif; ?>
            </div>
            <?php if ($t['state'] === 'open'): ?>
              <label class="bl-qty"><span class="bl-sr">Quantidade de <?= e($t['name']) ?></span>
                <select name="qty[<?= (int) $t['id'] ?>]" data-price="<?= e(number_format((float) $t['price'], 2, '.', '')) ?>">
                  <?php for ($i = 0; $i <= $t['max_qty']; $i++): ?><option value="<?= $i ?>"><?= $i ?></option><?php endfor; ?>
                </select></label>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
        <p class="bl-total"><span>Total</span><strong data-total>0,00 MT</strong></p>
        <button class="bl-btn bl-btn--block" type="submit" data-submit disabled>Continuar</button>
        <p class="bl-fine">Pagamento seguro com M-Pesa. Os bilhetes são enviados por e-mail.</p>
      </form>
      <?php endif; ?>
    </aside>
  </div>
</div></section>
