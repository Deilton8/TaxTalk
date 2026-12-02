<section class="bl-hero">
  <div class="bl-wrap">
    <p class="bl-eyebrow">Bilheteira oficial</p>
    <h1 class="bl-h1 bl-h1--xl">Próximos <span>eventos</span></h1>
    <p class="bl-lead">Garanta o seu lugar nos eventos do TAX TALK. Compra rápida e segura com M-Pesa; os bilhetes chegam ao seu e-mail com código QR.</p>
  </div>
</section>
<section class="bl-sec"><div class="bl-wrap">
  <?php if (!$events): ?>
    <div class="bl-card bl-center"><h2 class="bl-h2">Sem eventos à venda neste momento</h2><p class="bl-lead">Volte em breve ou subscreva a newsletter no site para ser avisado dos próximos eventos.</p>
      <a class="bl-btn" href="<?= e(rtrim(cfg('site_url'), '/') . '/#newsletter') ?>">Subscrever a newsletter</a></div>
  <?php else: ?>
  <div class="bl-grid">
    <?php foreach ($events as $ev): ?>
      <a class="bl-event" href="<?= e(url('/evento/' . $ev['slug'])) ?>">
        <div class="bl-event-img"><?php if ($ev['image'] !== ''): ?><img src="<?= e(url('/uploads/' . $ev['image'])) ?>" alt="" loading="lazy"><?php else: ?><span class="bl-event-ph" aria-hidden="true">TAX <b>TALK</b></span><?php endif; ?></div>
        <div class="bl-event-body">
          <p class="bl-event-date"><?= e(pt_date_long($ev['starts_at'])) ?></p>
          <h2 class="bl-event-title"><?= e($ev['title']) ?></h2>
          <p class="bl-event-place"><?= e(trim($ev['venue'] . ($ev['city'] !== '' ? ', ' . $ev['city'] : ''), ', ')) ?></p>
          <?php if ($ev['summary'] !== ''): ?><p class="bl-event-sum"><?= e($ev['summary']) ?></p><?php endif; ?>
          <p class="bl-event-foot">
            <?php if ($ev['has_open']): ?><span class="bl-event-price">Desde <b><?= e(money($ev['min_price'])) ?></b></span><span class="bl-btn bl-btn--sm">Comprar bilhetes</span>
            <?php else: ?><span class="bl-badge bl-badge--used">Esgotado ou indisponível</span><?php endif; ?>
          </p>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div></section>
