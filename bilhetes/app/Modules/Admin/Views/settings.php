<div class="ad-title"><h1>Definições e diagnóstico</h1></div>
<div class="ad-grid">
  <section class="ad-card"><h2>Servidor</h2>
    <ul class="ad-health"><?php foreach ($checks as $c): ?><li class="<?= $c[0] ? '' : 'bad' ?>"><b><?= e($c[1]) ?></b><span><?= e($c[2]) ?></span></li><?php endforeach; ?></ul>
  </section>

  <section class="ad-card ad-span2"><h2>M-Pesa</h2>
    <ul class="ad-health">
      <li class="<?= $mp['configured'] ? '' : 'bad' ?>"><b>Chaves</b><span><?= $mp['configured'] ? 'Chave API e Chave Pública preenchidas.' : 'Em falta: preencha mpesa.api_key e mpesa.public_key em bilhetes/config.php.' ?></span></li>
      <li class="<?= $mp['tokenOk'] ? '' : ($mp['configured'] ? 'bad' : 'warn') ?>"><b>Cifra da chave</b><span><?= $mp['tokenOk'] ? 'A Chave Pública é válida (token gerado com sucesso).' : e($mp['tokenMsg'] !== '' ? $mp['tokenMsg'] : 'Por verificar.') ?></span></li>
      <li><b>Ambiente / modo</b><span><?= e(cfg('mpesa.env')) ?> · <?= e(cfg('mpesa.mode')) ?> · código de serviço <?= e(cfg('mpesa.service_provider_code')) ?></span></li>
      <li><b>Endereço da API</b><span><?= e($endpoint) ?></span></li>
      <li><b>URL de callback (modo async)</b><span><?= e($callback) ?></span></li>
    </ul>
    <p class="ad-hint">No modo <strong>sync</strong> não precisa de callback. No modo <strong>async</strong>, cole o URL acima no campo «URL de resposta assíncrona» do portal M-Pesa.</p>
    <div class="ad-actions">
      <form method="post" action="<?= e(url('/admin/definicoes/teste-mpesa')) ?>"><?= csrf_field() ?><button class="bl-btn bl-btn--ghost" type="submit">Testar ligação de rede</button></form>
      <form method="post" action="<?= e(url('/admin/definicoes/teste-email')) ?>"><?= csrf_field() ?><button class="bl-btn bl-btn--ghost" type="submit">Enviar e-mail de teste</button></form>
    </div>
  </section>

  <section class="ad-card ad-span2"><h2>Utilizadores</h2>
    <div class="ad-table-w"><table class="ad-table"><thead><tr><th>Nome</th><th>E-mail</th><th>Papel</th><th>Estado</th><th>Último acesso</th><th></th></tr></thead><tbody>
    <?php foreach ($users as $u): ?><tr><td data-l="Nome"><?= e($u['name'] !== '' ? $u['name'] : '—') ?></td><td data-l="E-mail"><?= e($u['email']) ?></td>
      <td data-l="Papel"><?= $u['role'] === 'admin' ? 'Administrador' : 'Portaria' ?></td><td data-l="Estado"><span class="bl-badge bl-badge--<?= (int) $u['active'] ? 'paid' : 'cancelled' ?>"><?= (int) $u['active'] ? 'Activo' : 'Desactivado' ?></span></td>
      <td data-l="Último acesso"><?= e(local_fmt($u['last_login_at'])) ?></td>
      <td class="ad-r"><form method="post" action="<?= e(url('/admin/definicoes/utilizadores/' . (int) $u['id'] . '/estado')) ?>" class="ad-inline"><?= csrf_field() ?><button type="submit" class="ad-linkbtn"><?= (int) $u['active'] ? 'Desactivar' : 'Activar' ?></button></form></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <form method="post" action="<?= e(url('/admin/definicoes/utilizadores')) ?>" class="ad-form ad-sep" autocomplete="off"><?= csrf_field() ?>
      <h2>Novo utilizador</h2>
      <div class="ad-row ad-row--3"><div class="bl-field"><label for="u-name">Nome</label><input class="bl-in" id="u-name" name="name" maxlength="100"></div>
        <div class="bl-field"><label for="u-email">E-mail</label><input class="bl-in" id="u-email" type="email" name="email" required></div>
        <div class="bl-field"><label for="u-role">Papel</label><select class="bl-in" id="u-role" name="role"><option value="portaria">Portaria (só valida entradas)</option><option value="admin">Administrador</option></select></div></div>
      <div class="bl-field"><label for="u-pw">Palavra-passe inicial <small>(mín. 10, letras e números)</small></label><input class="bl-in" id="u-pw" type="password" name="password" required minlength="10" autocomplete="new-password"></div>
      <div class="ad-actions"><button class="bl-btn" type="submit">Criar utilizador</button></div>
    </form>
  </section>

  <section class="ad-card"><h2>Alterar a minha palavra-passe</h2>
    <form method="post" action="<?= e(url('/admin/definicoes/senha')) ?>" class="ad-form"><?= csrf_field() ?>
      <div class="bl-field"><label for="p-cur">Actual</label><input class="bl-in" id="p-cur" type="password" name="current" required autocomplete="current-password"></div>
      <div class="bl-field"><label for="p-new">Nova</label><input class="bl-in" id="p-new" type="password" name="new" required minlength="10" autocomplete="new-password"></div>
      <div class="bl-field"><label for="p-new2">Repetir nova</label><input class="bl-in" id="p-new2" type="password" name="new2" required minlength="10" autocomplete="new-password"></div>
      <button class="bl-btn" type="submit">Alterar</button></form>
  </section>
</div>
