<?php
require __DIR__ . '/../api/newsletter/lib/bootstrap.php';
require __DIR__ . '/_layout.php';

$errors = [];
try {
    $admin = nl_admin_require();
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        nl_csrf_check();
        $section = pn_post('section');
        if ($section === 'general') {
            $fromEmail = nl_one_line(pn_post('from_email'), 160);
            $replyTo   = nl_one_line(pn_post('reply_to'), 160);
            $fromName  = nl_one_line(pn_post('from_name'), 100);
            $footer    = nl_one_line(pn_post('footer_text'), 200);
            $perHour   = (int) pn_post('per_hour', '0');
            $batch     = (int) pn_post('batch_size', '20');
            if (!nl_valid_email($fromEmail)) {
                $errors[] = 'O e-mail do remetente não é válido.';
            }
            if ($replyTo !== '' && !nl_valid_email($replyTo)) {
                $errors[] = 'O e-mail de resposta não é válido.';
            }
            if ($fromName === '') {
                $errors[] = 'Indique o nome do remetente.';
            }
            if ($perHour < 0 || $perHour > 100000) {
                $errors[] = 'O limite por hora deve estar entre 0 e 100000.';
            }
            if ($batch < 1 || $batch > 100) {
                $errors[] = 'O tamanho do lote deve estar entre 1 e 100.';
            }
            if (!$errors) {
                nl_setting_set('from_email', $fromEmail);
                nl_setting_set('reply_to', $replyTo);
                nl_setting_set('from_name', $fromName);
                nl_setting_set('footer_text', $footer);
                nl_setting_set('per_hour', (string) $perHour);
                nl_setting_set('batch_size', (string) $batch);
                nl_setting_set('tracking', pn_post('tracking') === '1' ? '1' : '0');
                pn_flash('Definições guardadas.');
                pn_redirect('settings.php');
            }
        } elseif ($section === 'password') {
            $new = isset($_POST['new_password']) ? (string) $_POST['new_password'] : '';
            if ($new !== (isset($_POST['new_password2']) ? (string) $_POST['new_password2'] : '')) {
                $errors[] = 'As palavras-passe novas não coincidem.';
            } else {
                list($ok, $msg) = nl_admin_change_password($admin['id'], isset($_POST['current_password']) ? (string) $_POST['current_password'] : '', $new);
                if ($ok) {
                    pn_flash('Palavra-passe alterada.');
                    pn_redirect('settings.php');
                }
                $errors[] = $msg;
            }
        }
    }
    $cronUrl = nl_url('api/newsletter/cron.php') . '?key=' . nl_cfg('cron_key');
    $transport = nl_cfg('mail.transport', 'mail') === 'smtp' ? 'SMTP (' . nl_cfg('mail.smtp.host', '') . ')' : 'função mail() do alojamento';
    $cronLast = nl_setting('cron_last', '');
} catch (Throwable $e) {
    nl_log('settings: ' . $e->getMessage());
    nl_fail($e);
}

$val = function ($k, $fallback) { return isset($_POST[$k]) && $_SERVER['REQUEST_METHOD'] === 'POST' ? (string) $_POST[$k] : (string) $fallback; };
pn_head('Definições', 'settings', $admin);
?>
<div class="pn-title"><h1>Definições</h1></div>
<?php foreach ($errors as $e): ?><div class="pn-alert pn-alert--err" role="alert"><?= h($e) ?></div><?php endforeach; ?>

<div class="pn-grid">
  <form method="post" class="pn-card pn-form pn-span2"><?= nl_csrf_field() ?><input type="hidden" name="section" value="general">
    <h2>Remetente e envio</h2>
    <div class="pn-row">
      <label class="pn-f"><span>Nome do remetente</span><input type="text" name="from_name" value="<?= h($val('from_name', nl_from_name())) ?>" maxlength="100" required></label>
      <label class="pn-f"><span>E-mail do remetente</span><input type="email" name="from_email" value="<?= h($val('from_email', nl_from_email())) ?>" maxlength="160" required></label>
    </div>
    <label class="pn-f"><span>E-mail para respostas</span><input type="email" name="reply_to" value="<?= h($val('reply_to', nl_reply_to())) ?>" maxlength="160"></label>
    <label class="pn-f"><span>Texto do rodapé dos e-mails</span><input type="text" name="footer_text" value="<?= h($val('footer_text', nl_footer_text())) ?>" maxlength="200"></label>
    <div class="pn-row">
      <label class="pn-f"><span>Limite de envios por hora <small>(0 = sem limite)</small></span><input type="number" name="per_hour" min="0" max="100000" value="<?= (int) $val('per_hour', nl_per_hour()) ?>"></label>
      <label class="pn-f"><span>Mensagens por lote</span><input type="number" name="batch_size" min="1" max="100" value="<?= (int) $val('batch_size', nl_batch_size()) ?>"></label>
    </div>
    <label class="pn-check"><input type="checkbox" name="tracking" value="1"<?= (isset($_POST['section']) ? pn_post('tracking') === '1' : nl_tracking_enabled()) ? ' checked' : '' ?>> <span>Contar aberturas e cliques nas campanhas</span></label>
    <p class="pn-hint">Pergunte ao seu alojamento quantos e-mails por hora pode enviar (em cPanel é habitual 100 a 500) e defina aqui um valor abaixo desse limite. O e-mail do remetente deve ser do seu próprio domínio.</p>
    <div class="pn-actions"><button type="submit" class="pn-btn">Guardar definições</button></div>
  </form>

  <section class="pn-card">
    <h2>Sistema</h2>
    <dl class="pn-dl">
      <dt>Transporte</dt><dd><?= h($transport) ?></dd>
      <dt>Fuso horário</dt><dd><?= h(nl_cfg('timezone', 'UTC')) ?></dd>
      <dt>Último cron</dt><dd><?= h($cronLast !== '' ? nl_fmt_date($cronLast) : 'nunca') ?></dd>
      <dt>Base de dados</dt><dd>MySQL / MariaDB</dd>
      <dt>PHP</dt><dd><?= h(PHP_VERSION) ?></dd>
    </dl>
    <p class="pn-hint">O transporte (mail/SMTP), as chaves e a base de dados alteram-se em <code>api/newsletter/config.php</code>.</p>
  </section>

  <section class="pn-card pn-span2">
    <h2>Envio em segundo plano (cron)</h2>
    <p class="pn-hint">Opcional, mas recomendado: permite agendar campanhas e enviar listas grandes sem manter o painel aberto. No cPanel, em <em>Tarefas Cron</em>, crie uma tarefa <strong>a cada 5 minutos</strong> com este comando:</p>
    <pre class="pn-code">wget -q -O - "<?= h($cronUrl) ?>" &gt;/dev/null 2&gt;&amp;1</pre>
    <p class="pn-hint">Guarde este endereço em segurança: quem o conhecer pode accionar a fila de envio.</p>
  </section>

  <form method="post" class="pn-card pn-form"><?= nl_csrf_field() ?><input type="hidden" name="section" value="password">
    <h2>Alterar palavra-passe</h2>
    <label class="pn-f"><span>Palavra-passe actual</span><input type="password" name="current_password" required autocomplete="current-password"></label>
    <label class="pn-f"><span>Nova palavra-passe</span><input type="password" name="new_password" required minlength="10" autocomplete="new-password"></label>
    <label class="pn-f"><span>Repetir nova palavra-passe</span><input type="password" name="new_password2" required minlength="10" autocomplete="new-password"></label>
    <div class="pn-actions"><button type="submit" class="pn-btn">Alterar</button></div>
  </form>
</div>
<?php pn_foot();
