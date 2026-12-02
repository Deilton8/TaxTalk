<section class="bl-sec"><div class="bl-wrap bl-narrow">
  <h1 class="bl-h1">Pagamento M-Pesa</h1>
  <div class="bl-card bl-pay" id="pay" data-start="<?= e($base . '/iniciar') ?>" data-status="<?= e($base . '/estado') ?>" data-done="<?= e($done) ?>" data-csrf="<?= e(\App\Core\Csrf::token()) ?>" data-autostart="1">
    <p class="bl-pay-sum"><span>Pedido <b><?= e($order['ref']) ?></b> · <?= e($order['event_title']) ?></span><strong><?= e(money($order['total'])) ?></strong></p>
    <ul class="bl-lines">
      <?php foreach ($items as $it): ?><li><span><?= (int) $it['qty'] ?> × <?= e($it['type_name']) ?></span><b><?= e(money($it['qty'] * $it['unit_price'])) ?></b></li><?php endforeach; ?>
    </ul>

    <div class="bl-pay-state" data-state="idle" aria-live="polite">
      <div class="bl-pay-spin" aria-hidden="true"></div>
      <p class="bl-pay-title" data-title>A preparar o pagamento…</p>
      <p class="bl-pay-text" data-text>Vamos enviar um pedido de pagamento para o número <b><?= e($masked) ?></b>.</p>
    </div>

    <div class="bl-pay-actions">
      <button type="button" class="bl-btn" data-retry hidden>Tentar novamente</button>
      <a class="bl-btn bl-btn--ghost" href="<?= e(url('/evento/' . $order['event_slug'])) ?>" data-back hidden>Voltar ao evento</a>
    </div>
    <p class="bl-fine">No telemóvel surge o pedido M-Pesa: introduza o <strong>PIN</strong> nos próximos 60 segundos. Não feche esta página. Reserva válida até <?= e(local_fmt($order['reserved_until'], 'H:i')) ?>.</p>
    <noscript><p class="bl-alert bl-alert--err">É necessário ter o JavaScript activo para concluir o pagamento.</p></noscript>
  </div>
</div></section>
