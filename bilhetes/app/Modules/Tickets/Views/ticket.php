<?php
$code = \App\Modules\Tickets\Models\Ticket::format($t['code']);
$status = $t['status'];
?>
<section class="bl-sec"><div class="bl-wrap bl-narrow">
  <article class="bl-ticket bl-ticket--<?= e($status) ?>" aria-label="Bilhete">
    <header class="bl-ticket-head">
      <span class="bl-ticket-brand">TAX <b>TALK</b></span>
      <span class="bl-badge bl-badge--<?= e($status) ?>"><?= e(\App\Modules\Tickets\Models\Ticket::statuses()[$status]) ?></span>
    </header>
    <div class="bl-ticket-body">
      <h1 class="bl-ticket-title"><?= e($t['event_title']) ?></h1>
      <p class="bl-ticket-meta"><?= e(pt_date_long($t['event_starts'])) ?><br><?= e(trim($t['event_venue'] . ($t['event_city'] !== '' ? ', ' . $t['event_city'] : ''), ', ')) ?></p>
      <dl class="bl-ticket-dl">
        <div><dt>Bilhete</dt><dd><?= e($t['type_name']) ?></dd></div>
        <div><dt>Titular</dt><dd><?= e($t['buyer_name']) ?></dd></div>
      </dl>
      <div class="bl-qr" data-qr="<?= e(abs_url('/bilhete/' . $t['code'])) ?>"></div>
      <p class="bl-ticket-code"><?= e($code) ?></p>
      <?php if ($status === 'used'): ?><p class="bl-fine">Entrada registada em <?= e(local_fmt($t['checked_in_at'])) ?>.</p>
      <?php elseif ($status === 'void'): ?><p class="bl-fine">Este bilhete foi anulado e não é válido.</p>
      <?php else: ?><p class="bl-fine">Mostre este código QR à entrada. Cada bilhete só pode ser utilizado uma vez.</p><?php endif; ?>
    </div>
  </article>
  <p class="bl-center bl-noprint"><button type="button" class="bl-btn bl-btn--ghost" data-print>Imprimir bilhete</button></p>
</div></section>
