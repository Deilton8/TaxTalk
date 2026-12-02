<section class="bl-sec"><div class="bl-wrap bl-center">
  <p class="bl-eyebrow">Erro <?= (int) $code ?></p>
  <h1 class="bl-h1"><?= (int) $code === 404 ? 'Página não encontrada' : 'Algo correu mal' ?></h1>
  <p class="bl-lead"><?= e($message) ?></p>
  <p><a class="bl-btn" href="<?= e(url('/')) ?>">Ver eventos</a></p>
</div></section>
