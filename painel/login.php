<?php
require __DIR__ . '/../api/newsletter/lib/bootstrap.php';
require __DIR__ . '/_layout.php';
header('Cache-Control: no-store');

$error = '';
try {
    if (nl_admin_count() === 0) {
        pn_redirect('setup.php');
    }
    if (nl_admin_current() !== null) {
        pn_redirect('index.php');
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        nl_csrf_check();
        list($ok, $msg) = nl_admin_login(pn_post('email'), isset($_POST['password']) ? (string) $_POST['password'] : '');
        if ($ok) {
            pn_redirect('index.php');
        }
        $error = $msg;
    }
} catch (Throwable $e) {
    nl_log('login: ' . $e->getMessage());
    $error = (get_class($e) === 'RuntimeException')
        ? 'Erro de instalação: ' . $e->getMessage()
        : 'Erro de sistema. Veja o ficheiro api/newsletter/storage/newsletter.log.';
}

pn_plain_head('Entrar');
echo '<h1 class="pn-auth-h">Iniciar sessão</h1>';
if ($error !== '') {
    echo '<div class="pn-alert pn-alert--err" role="alert">' . h($error) . '</div>';
}
echo '<form method="post" class="pn-form" autocomplete="on">' . nl_csrf_field()
    . '<label class="pn-f"><span>E-mail</span><input type="email" name="email" required autocomplete="username" autofocus></label>'
    . '<label class="pn-f"><span>Palavra-passe</span><input type="password" name="password" required autocomplete="current-password"></label>'
    . '<button type="submit" class="pn-btn pn-btn--block">Entrar</button></form>'
    . '<p class="pn-auth-note">Acesso reservado à equipa do TAX TALK.</p>';
pn_plain_foot();
