<h1 class="ad-auth-h"><?= $first ? 'Criar administrador' : 'Repor acesso' ?></h1>
<p class="bl-fine"><?= $first ? 'Primeira utilização: crie a conta de administrador. Precisa da chave de instalação guardada em <code>bilhetes/config.php</code>.' : 'Introduza o e-mail do administrador para definir uma nova palavra-passe (ou um e-mail novo para criar outra conta).' ?></p>
<form method="post" action="<?= e(url('/admin/setup')) ?>" class="ad-form" autocomplete="off">
  <?= csrf_field() ?>
  <div class="bl-field"><label for="s-key">Chave de instalação</label><input class="bl-in" id="s-key" type="password" name="setup_key" required autocomplete="off"></div>
  <div class="bl-field"><label for="s-name">Nome</label><input class="bl-in" id="s-name" type="text" name="name" maxlength="100"></div>
  <div class="bl-field"><label for="s-email">E-mail</label><input class="bl-in" id="s-email" type="email" name="email" required></div>
  <div class="bl-field"><label for="s-pw">Palavra-passe <small>(mín. 10, letras e números)</small></label><input class="bl-in" id="s-pw" type="password" name="password" required minlength="10" autocomplete="new-password"></div>
  <div class="bl-field"><label for="s-pw2">Repetir palavra-passe</label><input class="bl-in" id="s-pw2" type="password" name="password2" required minlength="10" autocomplete="new-password"></div>
  <button type="submit" class="bl-btn bl-btn--block"><?= $first ? 'Criar administrador' : 'Guardar' ?></button>
</form>
