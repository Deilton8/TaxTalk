<?php
require __DIR__ . '/../api/newsletter/lib/bootstrap.php';
require __DIR__ . '/_layout.php';

$result = null;
try {
    $admin = nl_admin_require();
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        nl_csrf_check();
        if (pn_post('consent') !== '1') {
            pn_flash('Confirme que tem autorização das pessoas para lhes enviar a newsletter.', 'err');
        } elseif (empty($_FILES['csv']) || !is_array($_FILES['csv']) || (int) $_FILES['csv']['error'] !== UPLOAD_ERR_OK) {
            pn_flash('Escolha um ficheiro CSV (máx. 2 MB).', 'err');
        } elseif ((int) $_FILES['csv']['size'] > 2097152) {
            pn_flash('O ficheiro é demasiado grande (máx. 2 MB).', 'err');
        } else {
            $result = nl_sub_import($_FILES['csv']['tmp_name']);
            if ($result['error'] !== '') {
                pn_flash($result['error'], 'err');
                $result = null;
            }
        }
    }
} catch (Throwable $e) {
    nl_log('import: ' . $e->getMessage());
    nl_fail($e);
}

pn_head('Importar / Exportar', 'import', $admin);
?>
<div class="pn-title"><h1>Importar / Exportar</h1></div>
<?php if ($result !== null): ?>
  <div class="pn-alert pn-alert--ok" role="status"><strong>Importação concluída:</strong> <?= (int) $result['added'] ?> adicionado(s), <?= (int) $result['skipped'] ?> já existente(s) ou repetido(s), <?= (int) $result['invalid'] ?> inválido(s).</div>
<?php endif; ?>
<div class="pn-grid">
  <section class="pn-card pn-span2">
    <h2>Importar subscritores (CSV)</h2>
    <p class="pn-hint">Colunas: <code>email</code>, <code>nome</code>, <code>perfil</code> (nome e perfil são opcionais; com ou sem linha de cabeçalho; separador vírgula ou ponto e vírgula). Até 5000 linhas. Quem já existe é ignorado e <strong>quem cancelou a subscrição nunca é reactivado</strong>.</p>
    <form method="post" enctype="multipart/form-data" class="pn-form"><?= nl_csrf_field() ?>
      <label class="pn-f"><span>Ficheiro CSV</span><input type="file" name="csv" accept=".csv,text/csv,text/plain" required></label>
      <label class="pn-check"><input type="checkbox" name="consent" value="1" required> <span>Confirmo que estas pessoas autorizaram receber comunicações do TAX TALK por e-mail.</span></label>
      <div class="pn-actions"><button type="submit" class="pn-btn"><?= pn_icon('upload') ?><span>Importar</span></button></div>
    </form>
  </section>
  <section class="pn-card">
    <h2>Exportar</h2>
    <p class="pn-hint">Descarregue a lista em CSV (abre no Excel).</p>
    <div class="pn-stack">
      <a class="pn-btn pn-btn--ghost pn-btn--block" href="export.php">Todos os subscritores</a>
      <a class="pn-btn pn-btn--ghost pn-btn--block" href="export.php?status=active">Só activos</a>
      <a class="pn-btn pn-btn--ghost pn-btn--block" href="export.php?status=unsubscribed">Só cancelados</a>
    </div>
  </section>
</div>
<?php pn_foot();
