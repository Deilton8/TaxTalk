<?php
require __DIR__ . '/../api/newsletter/lib/bootstrap.php';
require __DIR__ . '/_layout.php';

try {
    $admin = nl_admin_require();
    $id  = (int) pn_get('id', '0');
    $sub = $id > 0 ? nl_sub_by_id($id) : null;
    if ($id > 0 && $sub === null) {
        pn_flash('Subscritor não encontrado.', 'err');
        pn_redirect('subscribers.php');
    }
    $statuses = nl_sub_statuses();
    $error = '';

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        nl_csrf_check();
        $action = pn_post('action', 'save');
        if ($action === 'delete' && $sub !== null) {
            nl_sub_delete($id);
            pn_flash('Subscritor eliminado definitivamente.');
            pn_redirect('subscribers.php');
        }
        if ($action === 'resend' && $sub !== null) {
            $r = nl_send_confirmation($sub);
            pn_flash($r[0] ? 'E-mail de confirmação enviado.' : 'Falha no envio: ' . $r[1], $r[0] ? 'ok' : 'err');
            pn_redirect('subscriber.php?id=' . $id);
        }
        list($newId, $error) = nl_sub_save($id, pn_post('email'), pn_post('name'), pn_post('profile'), pn_post('status', 'active'));
        if ($newId !== null) {
            pn_flash('Subscritor guardado.');
            pn_redirect('subscriber.php?id=' . $newId);
        }
        // mantém o que foi escrito
        $sub = ['id' => $id, 'email' => pn_post('email'), 'name' => pn_post('name'), 'profile' => pn_post('profile'), 'status' => pn_post('status', 'active'),
            'source' => $sub ? $sub['source'] : 'painel', 'consent_at' => $sub ? $sub['consent_at'] : null, 'confirmed_at' => $sub ? $sub['confirmed_at'] : null,
            'unsubscribed_at' => $sub ? $sub['unsubscribed_at'] : null, 'created_at' => $sub ? $sub['created_at'] : null];
    }
} catch (Throwable $e) {
    nl_log('subscriber: ' . $e->getMessage());
    nl_fail($e);
}

$isNew = ($sub === null);
$v = $sub ? $sub : ['email' => '', 'name' => '', 'profile' => '', 'status' => 'active', 'source' => 'painel', 'consent_at' => null, 'confirmed_at' => null, 'unsubscribed_at' => null, 'created_at' => null];

pn_head($isNew ? 'Novo subscritor' : 'Editar subscritor', 'subscribers', $admin);
?>
<div class="pn-title"><h1><?= $isNew ? 'Novo subscritor' : 'Editar subscritor' ?></h1><a class="pn-btn pn-btn--ghost" href="subscribers.php">&larr; Voltar</a></div>
<?php if ($error !== ''): ?><div class="pn-alert pn-alert--err" role="alert"><?= h($error) ?></div><?php endif; ?>

<div class="pn-grid">
<form method="post" class="pn-card pn-form pn-span2">
  <?= nl_csrf_field() ?><input type="hidden" name="action" value="save">
  <label class="pn-f"><span>E-mail</span><input type="email" name="email" value="<?= h($v['email']) ?>" required maxlength="160"></label>
  <label class="pn-f"><span>Nome</span><input type="text" name="name" value="<?= h($v['name']) ?>" maxlength="120"></label>
  <div class="pn-row">
    <label class="pn-f"><span>Perfil</span><select name="profile"><option value="">—</option>
      <?php foreach (nl_profiles() as $p): ?><option value="<?= h($p) ?>"<?= $v['profile'] === $p ? ' selected' : '' ?>><?= h($p) ?></option><?php endforeach; ?>
    </select></label>
    <label class="pn-f"><span>Estado</span><select name="status">
      <?php foreach ($statuses as $k => $label): ?><option value="<?= h($k) ?>"<?= $v['status'] === $k ? ' selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?>
    </select></label>
  </div>
  <?php if ($isNew): ?><p class="pn-hint">Ao adicionar manualmente como «Activo» confirma que a pessoa autorizou receber a newsletter.</p><?php endif; ?>
  <div class="pn-actions"><button type="submit" class="pn-btn">Guardar</button></div>
</form>

<?php if (!$isNew): ?>
<aside class="pn-card">
  <h2>Registo</h2>
  <dl class="pn-dl">
    <dt>Origem</dt><dd><?= h($v['source']) ?></dd>
    <dt>Consentimento</dt><dd><?= h(nl_fmt_date($v['consent_at'])) ?></dd>
    <dt>Confirmado</dt><dd><?= h(nl_fmt_date($v['confirmed_at'])) ?></dd>
    <dt>Cancelado</dt><dd><?= h(nl_fmt_date($v['unsubscribed_at'])) ?></dd>
    <dt>Criado</dt><dd><?= h(nl_fmt_date($v['created_at'])) ?></dd>
  </dl>
  <?php if ($v['status'] === 'pending'): ?>
  <form method="post"><?= nl_csrf_field() ?><input type="hidden" name="action" value="resend"><button type="submit" class="pn-btn pn-btn--ghost pn-btn--block">Reenviar confirmação</button></form>
  <?php endif; ?>
  <form method="post" class="pn-danger"><?= nl_csrf_field() ?><input type="hidden" name="action" value="delete">
    <button type="submit" class="pn-btn pn-btn--danger pn-btn--block" data-confirm="Eliminar definitivamente este subscritor e o respectivo histórico? Esta acção não pode ser desfeita.">Eliminar definitivamente</button></form>
</aside>
<?php endif; ?>
</div>
<?php pn_foot();
