<div class="ad-title"><h1>Portaria · validar entradas</h1></div>
<?php if (!$events): ?>
  <div class="ad-card"><p class="ad-empty">Não há eventos publicados para validar.</p></div>
<?php else: ?>
<div class="ck-grid">
  <section class="ad-card">
    <form id="ck-form" class="ad-form" data-url="<?= e(url('/admin/portaria/validar')) ?>" autocomplete="off">
      <div class="bl-field"><label for="ck-event">Evento</label>
        <select class="bl-in" id="ck-event" name="event"><?php foreach ($events as $ev): ?><option value="<?= (int) $ev['id'] ?>"<?= (int) $sel === (int) $ev['id'] ? ' selected' : '' ?>><?= e($ev['title']) ?> · <?= e(local_fmt($ev['starts_at'], 'd/m H:i')) ?></option><?php endforeach; ?></select></div>
      <video id="ck-video" class="ck-video" playsinline muted hidden></video>
      <div class="ad-actions"><button type="button" id="ck-cam" class="bl-btn bl-btn--ghost" hidden>Ler QR com a câmara</button></div>
      <div class="bl-field ad-mt"><label for="ck-code">Código do bilhete</label>
        <input class="bl-in ck-input" id="ck-code" type="text" inputmode="text" autocapitalize="characters" autocomplete="off" maxlength="80" placeholder="ABCD-EFGH-JKMN" autofocus></div>
      <button type="submit" class="bl-btn bl-btn--block">Validar entrada</button>
    </form>
    <p class="bl-fine">Aponte a câmara ao QR do bilhete ou escreva o código. Cada bilhete só entra uma vez.</p>
  </section>
  <section class="ad-card">
    <div id="ck-result" class="ck-result" role="status" aria-live="assertive"><strong>Pronto</strong><span>Aguardando leitura…</span></div>
    <dl class="ad-dl ad-mt"><dt>Vendidos</dt><dd><?= (int) $stats['sold'] ?></dd><dt>Já entraram (total)</dt><dd><?= (int) $stats['used'] ?></dd><dt>Validados nesta sessão</dt><dd id="ck-count">0</dd></dl>
    <h2>Últimas leituras</h2><ul id="ck-hist" class="ck-hist"></ul>
  </section>
</div>
<?php endif; ?>
