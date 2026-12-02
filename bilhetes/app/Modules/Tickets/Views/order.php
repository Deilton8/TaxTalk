<section class="bl-sec"><div class="bl-wrap bl-narrow">
  <p class="bl-eyebrow">Pedido <?= e($order['ref']) ?></p>
  <h1 class="bl-h1"><?= e($order['event_title']) ?></h1>
  <p class="bl-lead"><?= e(pt_date_long($order['event_starts'])) ?><br><?= e(trim($order['event_venue'] . ($order['event_city'] !== '' ? ', ' . $order['event_city'] : ''), ', ')) ?></p>

  <?php if ($order['status'] === 'paid'): ?>
    <div class="bl-alert bl-alert--ok">Pagamento confirmado. Enviámos os bilhetes para <strong><?= e($order['buyer_email']) ?></strong>.</div>
    <div class="bl-ticket-list">
      <?php foreach ($tickets as $t): ?>
        <a class="bl-ticket-row" href="<?= e(url('/bilhete/' . $t['code'])) ?>">
          <span><strong><?= e($t['type_name']) ?></strong><br><code><?= e(\App\Modules\Tickets\Models\Ticket::format($t['code'])) ?></code></span>
          <span class="bl-badge bl-badge--<?= e($t['status']) ?>"><?= e(\App\Modules\Tickets\Models\Ticket::statuses()[$t['status']]) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
    <form method="post" action="<?= e(url('/pedido/' . $order['ref'] . '/' . $order['token'] . '/reenviar')) ?>" class="bl-inline-form">
      <?= csrf_field() ?><button type="submit" class="bl-btn bl-btn--ghost">Reenviar e-mail</button>
    </form>
  <?php elseif ($order['status'] === 'review'): ?>
    <div class="bl-alert bl-alert--err">Estamos a verificar o seu pagamento. <strong>Não pague novamente.</strong> Assim que for confirmado, recebe os bilhetes em <?= e($order['buyer_email']) ?>. Guarde a referência <strong><?= e($order['ref']) ?></strong>.</div>
  <?php elseif ($order['status'] === 'pending'): ?>
    <div class="bl-alert bl-alert--err">Este pedido ainda não foi pago.</div>
    <a class="bl-btn" href="<?= e(url('/pagamento/' . $order['ref'] . '/' . $order['token'])) ?>">Pagar agora</a>
  <?php else: ?>
    <div class="bl-alert bl-alert--err">Este pedido <?= $order['status'] === 'expired' ? 'expirou' : 'foi cancelado' ?>.</div>
    <a class="bl-btn" href="<?= e(url('/evento/' . $order['event_slug'])) ?>">Voltar ao evento</a>
  <?php endif; ?>

  <div class="bl-card bl-receipt">
    <h2 class="bl-h2">Resumo</h2>
    <ul class="bl-lines">
      <?php foreach ($items as $it): ?><li><span><?= (int) $it['qty'] ?> × <?= e($it['type_name']) ?></span><b><?= e(money($it['qty'] * $it['unit_price'])) ?></b></li><?php endforeach; ?>
    </ul>
    <p class="bl-total"><span>Total</span><strong><?= e(money($order['total'])) ?></strong></p>
    <p class="bl-fine">Comprador: <?= e($order['buyer_name']) ?> · <?= e($order['buyer_email']) ?><?= $order['paid_at'] ? ' · Pago em ' . e(local_fmt($order['paid_at'])) : '' ?></p>
  </div>
</div></section>
