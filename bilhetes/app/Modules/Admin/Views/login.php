<h1 class="ad-auth-h">Iniciar sessão</h1>
<form method="post" action="<?= e(url('/admin/login')) ?>" class="ad-form" autocomplete="on">
  <?= csrf_field() ?>
  <div class="bl-field"><label for="a-email">E-mail</label><input class="bl-in" id="a-email" type="email" name="email" required autofocus autocomplete="username"></div>
  <div class="bl-field"><label for="a-pw">Palavra-passe</label><input class="bl-in" id="a-pw" type="password" name="password" required autocomplete="current-password"></div>
  <button type="submit" class="bl-btn bl-btn--block">Entrar</button>
</form>
<p class="bl-fine">Acesso reservado à equipa do TAX TALK.</p>
