<?php
require __DIR__ . '/../api/newsletter/lib/bootstrap.php';
require __DIR__ . '/_layout.php';

$error = '';
try {
    $admin = nl_admin_require();
    $id    = (int) pn_get('id', '0');
    $camp  = $id > 0 ? nl_camp_get($id) : null;
    if ($id > 0 && $camp === null) {
        pn_flash('Campanha não encontrada.', 'err');
        pn_redirect('campaigns.php');
    }
    if ($camp !== null && !in_array($camp['status'], ['draft', 'scheduled'], true)) {
        pn_redirect('report.php?id=' . $id);
    }

    $starter = '<p>{{saudacao}}</p><p>Escreva aqui a sua mensagem.</p>';
    $v = $camp ? $camp : ['subject' => '', 'preheader' => '', 'body_html' => $starter, 'segment_profile' => '', 'status' => 'draft', 'scheduled_at' => null];

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        nl_csrf_check();
        $action = pn_post('action', 'save');
        $rawBody = isset($_POST['body_html']) && is_string($_POST['body_html']) ? $_POST['body_html'] : '';

        list($newId, $error) = nl_camp_save($id, pn_post('subject'), pn_post('preheader'), $rawBody, pn_post('segment'));
        if ($newId === null) {
            $v = ['subject' => pn_post('subject'), 'preheader' => pn_post('preheader'), 'body_html' => $rawBody,
                'segment_profile' => pn_post('segment'), 'status' => $camp ? $camp['status'] : 'draft', 'scheduled_at' => $camp ? $camp['scheduled_at'] : null];
        } else {
            $id = $newId;
            if ($action === 'test') {
                $r = nl_camp_send_test(nl_camp_get($id), pn_post('test_email'), $admin['name']);
                pn_flash($r[0] ? 'E-mail de teste enviado para ' . pn_post('test_email') . '.' : 'Falha no teste: ' . $r[1], $r[0] ? 'ok' : 'err');
            } elseif ($action === 'schedule') {
                $r = nl_camp_schedule($id, nl_local_to_utc(pn_post('schedule_at')));
                pn_flash($r[0] ? 'Campanha agendada para ' . nl_fmt_date(nl_local_to_utc(pn_post('schedule_at'))) . '.' : $r[1], $r[0] ? 'ok' : 'err');
            } elseif ($action === 'unschedule') {
                nl_camp_unschedule($id);
                pn_flash('Agendamento cancelado. A campanha voltou a rascunho.');
            } elseif ($action === 'send') {
                $r = nl_camp_queue($id);
                if ($r[0]) {
                    pn_redirect('report.php?id=' . $id . '&run=1');
                }
                pn_flash($r[1], 'err');
            } else {
                pn_flash('Rascunho guardado.');
            }
            pn_redirect('campaign.php?id=' . $id);
        }
    }
    $recipients = nl_camp_recipients((string) $v['segment_profile']);
} catch (Throwable $e) {
    nl_log('campaign: ' . $e->getMessage());
    nl_fail($e);
}

$scheduled = ($v['status'] === 'scheduled');
pn_head($id > 0 ? 'Editar campanha' : 'Nova campanha', 'campaigns', $admin);
?>
<div class="pn-title"><h1><?= $id > 0 ? 'Editar campanha' : 'Nova campanha' ?></h1><a class="pn-btn pn-btn--ghost" href="campaigns.php">&larr; Campanhas</a></div>
<?php if ($error !== ''): ?><div class="pn-alert pn-alert--err" role="alert"><?= h($error) ?></div><?php endif; ?>
<?php if ($scheduled): ?><div class="pn-alert pn-alert--ok">Agendada para <strong><?= h(nl_fmt_date($v['scheduled_at'])) ?></strong>. O envio arranca sozinho se o cron estiver configurado (Definições).</div><?php endif; ?>

<form method="post" id="camp-form" class="pn-compose" data-preview-url="preview.php">
  <?= nl_csrf_field() ?>
  <div class="pn-card pn-form pn-compose-main">
    <label class="pn-f"><span>Assunto</span><input type="text" name="subject" value="<?= h($v['subject']) ?>" maxlength="150" required placeholder="Ex.: Novidades da próxima edição do TAX TALK"></label>
    <label class="pn-f"><span>Pré-cabeçalho <small>(texto curto que aparece ao lado do assunto)</small></span><input type="text" name="preheader" value="<?= h($v['preheader']) ?>" maxlength="180"></label>
    <div class="pn-f"><span id="ed-l">Conteúdo</span>
      <div class="pn-ed-tools" role="toolbar" aria-label="Formatação" aria-controls="ed">
        <button type="button" data-cmd="bold" title="Negrito"><b>N</b></button>
        <button type="button" data-cmd="italic" title="Itálico"><i>I</i></button>
        <button type="button" data-cmd="h2" title="Título">Título</button>
        <button type="button" data-cmd="h3" title="Subtítulo">Subtítulo</button>
        <button type="button" data-cmd="p" title="Parágrafo">Texto</button>
        <button type="button" data-cmd="insertUnorderedList" title="Lista">• Lista</button>
        <button type="button" data-cmd="insertOrderedList" title="Lista numerada">1. Lista</button>
        <button type="button" data-cmd="blockquote" title="Citação">“ Citação</button>
        <button type="button" data-cmd="link" title="Inserir ligação">Ligação</button>
        <button type="button" data-cmd="unlink" title="Remover ligação">Sem ligação</button>
        <button type="button" data-cmd="hr" title="Linha separadora">—</button>
        <button type="button" data-cmd="clear" title="Limpar formatação">Limpar</button>
        <button type="button" data-ins="{{saudacao}}" title="Olá Maria,">Saudação</button>
        <button type="button" data-ins="{{nome}}" title="Primeiro nome">Nome</button>
        <button type="button" data-cmd="source" title="Ver / editar HTML" aria-pressed="false">&lt;/&gt; HTML</button>
      </div>
      <div class="pn-ed" id="ed" contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="ed-l" data-editor></div>
      <textarea class="pn-ed-src" name="body_html" id="ed-src" rows="14"><?= h($v['body_html']) ?></textarea>
    </div>
  </div>

  <aside class="pn-compose-side">
    <section class="pn-card">
      <h2>Destinatários</h2>
      <label class="pn-f"><span>Segmento</span><select name="segment" id="segment"><option value="">Todos os subscritores activos</option>
        <?php foreach (nl_profiles() as $p): ?><option value="<?= h($p) ?>"<?= $v['segment_profile'] === $p ? ' selected' : '' ?>><?= h($p) ?></option><?php endforeach; ?>
      </select></label>
      <p class="pn-hint"><strong><?= (int) $recipients ?></strong> subscritor(es) activo(s) neste segmento. <small>(guarde para actualizar a contagem)</small></p>
    </section>

    <section class="pn-card">
      <h2>Pré-visualização</h2>
      <div class="pn-actions"><button type="button" class="pn-btn pn-btn--ghost" data-preview>Actualizar</button></div>
      <iframe class="pn-preview" id="preview" title="Pré-visualização do e-mail" sandbox></iframe>
    </section>

    <section class="pn-card pn-form">
      <h2>Enviar</h2>
      <label class="pn-f"><span>E-mail de teste</span><input type="email" name="test_email" value="<?= h($admin['email']) ?>"></label>
      <button type="submit" name="action" value="test" class="pn-btn pn-btn--ghost pn-btn--block">Enviar teste</button>
      <hr class="pn-hr">
      <label class="pn-f"><span>Agendar para</span><input type="datetime-local" name="schedule_at" value="<?= h(nl_utc_to_local_input($v['scheduled_at'])) ?>"></label>
      <button type="submit" name="action" value="schedule" class="pn-btn pn-btn--ghost pn-btn--block"><?= $scheduled ? 'Alterar agendamento' : 'Agendar envio' ?></button>
      <?php if ($scheduled): ?><button type="submit" name="action" value="unschedule" class="pn-btn pn-btn--ghost pn-btn--block">Cancelar agendamento</button><?php endif; ?>
      <hr class="pn-hr">
      <button type="submit" name="action" value="save" class="pn-btn pn-btn--ghost pn-btn--block">Guardar rascunho</button>
      <button type="submit" name="action" value="send" class="pn-btn pn-btn--block" data-confirm="Enviar esta campanha agora a todos os destinatários do segmento? Depois de iniciado, o envio não pode ser cancelado (apenas pausado).">Enviar agora</button>
    </section>
  </aside>
</form>
<?php pn_foot();
