<?php
$ost = \App\Modules\Checkout\Models\Order::statuses();
$pst = \App\Modules\Payments\Models\Payment::statuses();
$act = url('/admin/pedidos/' . (int) $order['id'] . '/accao');
?>
<div class="ad-title"><h1>Pedido <?= e($order['ref']) ?></h1><a class="bl-btn bl-btn--ghost" href="<?= e(url('/admin/pedidos')) ?>">&larr; Pedidos</a></div>
<?php if ($order['status'] === 'review'): ?>
  <div class="bl-alert bl-alert--err"><strong>Pagamento em verificação.</strong> O resultado da M-Pesa ficou incerto. Confirme no portal M-Pesa (extracto / ID da transacção): se foi cobrado, use «Marcar como pago»; se não foi cobrado, use «Reabrir».</div>
<?php endif; ?>
<div class="ad-grid">
  <section class="ad-card ad-span2"><h2>Dados</h2>
    <dl class="ad-dl">
      <dt>Estado</dt><dd><span class="bl-badge bl-badge--<?= e($order['status']) ?>"><?= e($ost[$order['status']]) ?></span></dd>
      <dt>Evento</dt><dd><a href="<?= e(url('/admin/eventos/' . $order['event_id'] . '/editar')) ?>"><?= e($order['event_title']) ?></a> · <?= e(local_fmt($order['event_starts'])) ?></dd>
      <dt>Comprador</dt><dd><?= e($order['buyer_name']) ?> · <?= e($order['buyer_email']) ?></dd>
      <dt>Nº M-Pesa</dt><dd><?= e($order['msisdn'] !== '' ? $order['msisdn'] : '—') ?></dd>
      <dt>Total</dt><dd><strong><?= e(money($order['total'])) ?></strong></dd>
      <dt>Criado</dt><dd><?= e(local_fmt($order['created_at'])) ?> · reserva até <?= e(local_fmt($order['reserved_until'])) ?></dd>
      <dt>Pago</dt><dd><?= $order['paid_at'] ? e(local_fmt($order['paid_at'])) . ' (' . e($order['paid_via']) . ')' : '—' ?></dd>
      <dt>E-mail enviado</dt><dd><?= $order['emailed_at'] ? e(local_fmt($order['emailed_at'])) : '—' ?></dd>
    </dl>
    <h2>Itens</h2>
    <ul class="bl-lines"><?php foreach ($items as $it): ?><li><span><?= (int) $it['qty'] ?> × <?= e($it['type_name']) ?></span><b><?= e(money($it['qty'] * $it['unit_price'])) ?></b></li><?php endforeach; ?></ul>
  </section>

  <section class="ad-card"><h2>Acções</h2>
    <?php if (in_array($order['status'], ['pending', 'review', 'expired'], true)): ?>
      <form method="post" action="<?= e($act) ?>" class="ad-form"><?= csrf_field() ?><input type="hidden" name="act" value="markpaid">
        <div class="bl-field"><label for="o-note">Justificação <small>(ex.: ID M-Pesa)</small></label><input class="bl-in" id="o-note" name="note" required maxlength="200"></div>
        <button class="bl-btn bl-btn--block" type="submit" data-confirm="Confirma que o pagamento foi recebido? Serão emitidos os bilhetes e enviados por e-mail.">Marcar como pago</button></form>
    <?php endif; ?>
    <?php if (in_array($order['status'], ['review', 'expired'], true)): ?>
      <form method="post" action="<?= e($act) ?>" class="ad-mt"><?= csrf_field() ?><input type="hidden" name="act" value="reopen"><button class="bl-btn bl-btn--ghost bl-btn--block" type="submit" data-confirm="Confirma que NÃO houve cobrança? O cliente poderá pagar de novo.">Reabrir (não foi cobrado)</button></form>
    <?php endif; ?>
    <?php if ($order['status'] === 'paid'): ?>
      <form method="post" action="<?= e($act) ?>"><?= csrf_field() ?><input type="hidden" name="act" value="resend"><button class="bl-btn bl-btn--ghost bl-btn--block" type="submit">Reenviar e-mail dos bilhetes</button></form>
      <p class="ad-hint"><a href="<?= e(url('/pedido/' . $order['ref'] . '/' . $order['token'])) ?>" target="_blank" rel="noopener">Abrir a página do cliente</a></p>
    <?php endif; ?>
    <?php if ($order['status'] !== 'cancelled'): ?>
      <form method="post" action="<?= e($act) ?>" class="ad-mt"><?= csrf_field() ?><input type="hidden" name="act" value="cancel"><button class="bl-btn bl-btn--danger bl-btn--block" type="submit" data-confirm="Cancelar o pedido e anular os bilhetes? (O reembolso do dinheiro é feito à parte, no portal M-Pesa.)">Cancelar e anular bilhetes</button></form>
    <?php endif; ?>
  </section>

  <section class="ad-card ad-span2"><h2>Pagamentos M-Pesa</h2>
    <?php if (!$payments): ?><p class="ad-empty">Nenhuma tentativa de pagamento.</p><?php else: ?>
    <div class="ad-table-w"><table class="ad-table"><thead><tr><th>Referência</th><th>Estado</th><th>Código</th><th>Descrição</th><th>ID transacção</th><th>Data</th></tr></thead><tbody>
    <?php foreach ($payments as $p): ?><tr><td data-l="Referência"><?= e($p['third_party_ref']) ?></td>
      <td data-l="Estado"><span class="bl-badge bl-badge--<?= e($p['status']) ?>"><?= e($pst[$p['status']]) ?></span></td>
      <td data-l="Código"><?= e($p['response_code'] !== '' ? $p['response_code'] : '—') ?> <small>(HTTP <?= (int) $p['http_status'] ?>)</small></td><td data-l="Descrição"><?= e($p['response_desc']) ?></td>
      <td data-l="ID transacção"><?= e($p['transaction_id'] !== '' ? $p['transaction_id'] : '—') ?></td><td data-l="Data"><?= e(local_fmt($p['created_at'], 'd/m H:i:s')) ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
  </section>

  <section class="ad-card"><h2>Bilhetes</h2>
    <?php if (!$tickets): ?><p class="ad-empty">Ainda não emitidos.</p><?php else: ?>
    <ul class="bl-lines"><?php foreach ($tickets as $t): ?><li><span><?= e($t['type_name']) ?><br><small><a href="<?= e(url('/bilhete/' . $t['code'])) ?>" target="_blank" rel="noopener"><?= e(\App\Modules\Tickets\Models\Ticket::format($t['code'])) ?></a></small></span>
      <span class="bl-badge bl-badge--<?= e($t['status']) ?>"><?= e(\App\Modules\Tickets\Models\Ticket::statuses()[$t['status']]) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
  </section>

  <?php if ($audit): ?><section class="ad-card ad-span2"><h2>Histórico</h2>
    <ul class="bl-lines"><?php foreach ($audit as $a): ?><li><span><?= e($a['act']) ?> — <?= e($a['detail']) ?> <small>(<?= e($a['admin_name'] !== null ? $a['admin_name'] : 'sistema') ?>)</small></span><b><?= e(local_fmt($a['created_at'])) ?></b></li><?php endforeach; ?></ul></section><?php endif; ?>
</div>
