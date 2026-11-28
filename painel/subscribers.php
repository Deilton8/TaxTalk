<?php
require __DIR__ . '/../api/newsletter/lib/bootstrap.php';
require __DIR__ . '/_layout.php';

try {
    $admin = nl_admin_require();
    $statuses = nl_sub_statuses();

    // ---------- Acções em massa / individuais (POST) ----------
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        nl_csrf_check();
        $action = pn_post('action');
        $ids = isset($_POST['ids']) && is_array($_POST['ids']) ? array_map('intval', $_POST['ids']) : [];
        $back = pn_post('back', 'subscribers.php');
        if (strpos($back, 'subscribers.php') !== 0) {
            $back = 'subscribers.php';
        }
        if (!$ids) {
            pn_flash('Seleccione pelo menos um subscritor.', 'err');
        } elseif ($action === 'activate') {
            pn_flash(nl_sub_bulk_status($ids, 'active') . ' subscritor(es) marcado(s) como activo(s).');
        } elseif ($action === 'unsubscribe') {
            pn_flash(nl_sub_bulk_status($ids, 'unsubscribed') . ' subscritor(es) cancelado(s).');
        } elseif ($action === 'delete') {
            pn_flash(nl_sub_bulk_delete($ids) . ' subscritor(es) eliminado(s) definitivamente.');
        } elseif ($action === 'resend') {
            $n = 0;
            foreach ($ids as $id) {
                $s = nl_sub_by_id($id);
                if ($s !== null && $s['status'] === 'pending') {
                    $r = nl_send_confirmation($s);
                    if ($r[0]) {
                        $n++;
                    }
                }
            }
            pn_flash($n . ' e-mail(s) de confirmação reenviado(s).');
        }
        pn_redirect($back);
    }

    $f = ['q' => pn_get('q'), 'status' => pn_get('status'), 'profile' => pn_get('profile')];
    $page = max(1, (int) pn_get('page', '1'));
    $per  = 25;
    list($rows, $total) = nl_sub_list($f, $page, $per);
    $counts = nl_sub_counts();

    $qs = http_build_query(array_filter($f, function ($v) { return $v !== ''; }));
    $base = 'subscribers.php' . ($qs !== '' ? '?' . $qs : '');
} catch (Throwable $e) {
    nl_log('subscribers: ' . $e->getMessage());
    nl_fail($e);
}

pn_head('Subscritores', 'subscribers', $admin);
?>
<div class="pn-title"><h1>Subscritores</h1>
  <div class="pn-actions"><a class="pn-btn pn-btn--ghost" href="import.php"><?= pn_icon('upload') ?><span>Importar / Exportar</span></a>
  <a class="pn-btn" href="subscriber.php"><?= pn_icon('plus') ?><span>Adicionar</span></a></div></div>

<nav class="pn-tabs" aria-label="Filtrar por estado">
  <a href="subscribers.php"<?= $f['status'] === '' ? ' class="is-active"' : '' ?>>Todos <b><?= (int) $counts['all'] ?></b></a>
  <?php foreach ($statuses as $k => $label): ?>
    <a href="subscribers.php?status=<?= h($k) ?>"<?= $f['status'] === $k ? ' class="is-active"' : '' ?>><?= h($label) ?> <b><?= (int) $counts[$k] ?></b></a>
  <?php endforeach; ?>
</nav>

<form class="pn-filter" method="get" action="subscribers.php">
  <input type="search" name="q" value="<?= h($f['q']) ?>" placeholder="Pesquisar por e-mail ou nome" aria-label="Pesquisar">
  <select name="profile" aria-label="Perfil"><option value="">Todos os perfis</option>
    <?php foreach (nl_profiles() as $p): ?><option value="<?= h($p) ?>"<?= $f['profile'] === $p ? ' selected' : '' ?>><?= h($p) ?></option><?php endforeach; ?>
  </select>
  <?php if ($f['status'] !== ''): ?><input type="hidden" name="status" value="<?= h($f['status']) ?>"><?php endif; ?>
  <button type="submit" class="pn-btn pn-btn--ghost">Filtrar</button>
</form>

<form method="post" action="subscribers.php" class="pn-card pn-card--flush">
  <?= nl_csrf_field() ?><input type="hidden" name="back" value="<?= h($base . (($page > 1) ? (strpos($base, '?') === false ? '?' : '&') . 'page=' . $page : '')) ?>">
  <?php if (!$rows): ?>
    <p class="pn-empty">Nenhum subscritor encontrado.</p>
  <?php else: ?>
  <div class="pn-bulk">
    <label class="pn-check"><input type="checkbox" data-check-all> <span>Seleccionar todos</span></label>
    <select name="action" aria-label="Acção em massa">
      <option value="">Acção para os seleccionados…</option>
      <option value="activate">Marcar como activo</option>
      <option value="unsubscribe">Cancelar subscrição</option>
      <option value="resend">Reenviar confirmação (por confirmar)</option>
      <option value="delete">Eliminar definitivamente</option>
    </select>
    <button type="submit" class="pn-btn pn-btn--ghost" data-confirm-select="delete|Eliminar definitivamente os subscritores seleccionados? Esta acção não pode ser desfeita.">Aplicar</button>
  </div>
  <div class="pn-table-w"><table class="pn-table">
    <thead><tr><th class="pn-c"></th><th>E-mail</th><th>Nome</th><th>Perfil</th><th>Estado</th><th>Inscrito em</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td class="pn-c"><input type="checkbox" name="ids[]" value="<?= (int) $r['id'] ?>" aria-label="Seleccionar <?= h($r['email']) ?>"></td>
        <td data-l="E-mail"><a href="subscriber.php?id=<?= (int) $r['id'] ?>"><?= h($r['email']) ?></a></td>
        <td data-l="Nome"><?= h($r['name'] !== '' ? $r['name'] : '—') ?></td>
        <td data-l="Perfil"><?= h($r['profile'] !== '' ? $r['profile'] : '—') ?></td>
        <td data-l="Estado"><?= pn_badge($r['status'], $statuses) ?></td>
        <td data-l="Inscrito em"><?= h(nl_fmt_date($r['created_at'], false)) ?></td>
        <td class="pn-r"><a href="subscriber.php?id=<?= (int) $r['id'] ?>">Editar</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <?php endif; ?>
</form>
<?= pn_pager($page, $total, $per, $base) ?>
<?php pn_foot();
