<?php
$values = isset($values) ? $values : ['name' => '', 'email' => '', 'msisdn' => ''];
$errors = isset($errors) ? $errors : [];
?>
<section class="bl-sec"><div class="bl-wrap">
  <nav class="bl-crumb" aria-label="Navegação"><a href="<?= e(url('/')) ?>">Eventos</a> <span>/</span> <a href="<?= e(url('/evento/' . $ev['slug'])) ?>"><?= e($ev['title']) ?></a> <span>/</span> Finalizar compra</nav>
  <h1 class="bl-h1">Finalizar compra</h1>
  <div class="bl-checkout">
    <form method="post" action="<?= e(url('/checkout')) ?>" class="bl-card bl-form" novalidate>
      <?= csrf_field() ?>
      <p class="bl-hp" aria-hidden="true"><label>Não preencha<input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>
      <h2 class="bl-h2">Os seus dados</h2>
      <div class="bl-field"><label for="f-name">Nome completo</label>
        <input class="bl-in" id="f-name" name="name" type="text" autocomplete="name" maxlength="120" required value="<?= e($values['name']) ?>"<?= isset($errors['name']) ? ' aria-invalid="true"' : '' ?>>
        <?php if (isset($errors['name'])): ?><p class="bl-err"><?= e($errors['name']) ?></p><?php endif; ?></div>
      <div class="bl-field"><label for="f-email">E-mail <small>(recebe aqui os bilhetes)</small></label>
        <input class="bl-in" id="f-email" name="email" type="email" autocomplete="email" maxlength="160" required value="<?= e($values['email']) ?>"<?= isset($errors['email']) ? ' aria-invalid="true"' : '' ?>>
        <?php if (isset($errors['email'])): ?><p class="bl-err"><?= e($errors['email']) ?></p><?php endif; ?></div>
      <?php if ($total > 0): ?>
      <div class="bl-field"><label for="f-msisdn">Número M-Pesa <small>(será pedido o PIN neste número)</small></label>
        <input class="bl-in" id="f-msisdn" name="msisdn" type="tel" inputmode="tel" autocomplete="tel" placeholder="84 123 4567" maxlength="20" required value="<?= e($values['msisdn']) ?>"<?= isset($errors['msisdn']) ? ' aria-invalid="true"' : '' ?>>
        <?php if (isset($errors['msisdn'])): ?><p class="bl-err"><?= e($errors['msisdn']) ?></p><?php endif; ?></div>
      <?php endif; ?>
      <label class="bl-check"><input type="checkbox" name="consent" value="1"><span>Li e aceito as condições da compra e a <a href="<?= e(rtrim(cfg('site_url'), '/') . '/politica-de-privacidade/') ?>" target="_blank" rel="noopener">Política de Privacidade</a>. Os bilhetes não são reembolsáveis, salvo cancelamento do evento.</span></label>
      <?php if (isset($errors['consent'])): ?><p class="bl-err"><?= e($errors['consent']) ?></p><?php endif; ?>
      <button class="bl-btn bl-btn--block" type="submit"><?= $total > 0 ? 'Pagar com M-Pesa · ' . e(money($total)) : 'Obter bilhetes gratuitos' ?></button>
      <p class="bl-fine">Vai receber no telemóvel um pedido do M-Pesa para introduzir o PIN. Os bilhetes ficam reservados durante <?= (int) cfg('order.reserve_minutes', 15) ?> minutos.</p>
    </form>

    <aside class="bl-card bl-summary" aria-labelledby="sum-t">
      <h2 class="bl-h2" id="sum-t">Resumo</h2>
      <p class="bl-sum-ev"><strong><?= e($ev['title']) ?></strong><br><span><?= e(pt_date_long($ev['starts_at'])) ?></span><br><span><?= e(trim($ev['venue'] . ($ev['city'] !== '' ? ', ' . $ev['city'] : ''), ', ')) ?></span></p>
      <ul class="bl-lines">
        <?php foreach ($lines as $l): ?>
          <li><span><?= (int) $l['qty'] ?> × <?= e($l['type']['name']) ?></span><b><?= e(money($l['subtotal'])) ?></b></li>
        <?php endforeach; ?>
      </ul>
      <p class="bl-total"><span>Total</span><strong><?= e(money($total)) ?></strong></p>
      <a class="bl-link" href="<?= e(url('/evento/' . $ev['slug'])) ?>">Alterar bilhetes</a>
    </aside>
  </div>
</div></section>
