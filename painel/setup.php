<?php
/**
 * Instalação / reposição do acesso. Pede a "chave de instalação" (setup_key) que está em
 * api/newsletter/config.php. Com um e-mail novo cria o administrador; com um e-mail
 * existente repõe a palavra-passe.
 */
require __DIR__ . '/../api/newsletter/lib/bootstrap.php';
require __DIR__ . '/_layout.php';
header('Cache-Control: no-store');

$error = '';
$done  = false;
$first = false;
try {
    $first = nl_admin_count() === 0;
    nl_session_start();
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        nl_csrf_check();
        $key      = isset($_POST['setup_key']) ? (string) $_POST['setup_key'] : '';
        $email    = strtolower(nl_one_line(pn_post('email'), 160));
        $name     = nl_one_line(pn_post('name'), 100);
        $password = isset($_POST['password']) ? (string) $_POST['password'] : '';
        $confirm  = isset($_POST['password2']) ? (string) $_POST['password2'] : '';

        if (nl_rate_limited('setup:' . nl_ip(), 8, 900)) {
            $error = 'Demasiadas tentativas. Aguarde 15 minutos.';
        } elseif (!hash_equals((string) nl_cfg('setup_key'), $key)) {
            $error = 'Chave de instalação incorrecta (está em api/newsletter/config.php).';
        } elseif (!nl_valid_email($email)) {
            $error = 'Indique um e-mail válido.';
        } elseif ($password !== $confirm) {
            $error = 'As palavras-passe não coincidem.';
        } elseif (nl_password_problem($password) !== '') {
            $error = nl_password_problem($password);
        } else {
            nl_admin_upsert($email, $name, $password);
            $done = true;
        }
    }
} catch (Throwable $e) {
    nl_log('setup: ' . $e->getMessage());
    $error = (get_class($e) === 'RuntimeException')
        ? 'Erro de instalação: ' . $e->getMessage()
        : 'Erro de sistema. Veja o ficheiro api/newsletter/storage/newsletter.log.';
}

pn_plain_head($first ? 'Instalação' : 'Repor acesso');
if ($done) {
    echo '<h1 class="pn-auth-h">Pronto!</h1><div class="pn-alert pn-alert--ok">Acesso criado. Já pode iniciar sessão.</div>'
        . '<a class="pn-btn pn-btn--block" href="login.php">Ir para o início de sessão</a>';
    pn_plain_foot();
    exit;
}
echo '<h1 class="pn-auth-h">' . ($first ? 'Criar administrador' : 'Repor acesso') . '</h1>';
echo '<p class="pn-auth-note">' . ($first
    ? 'Primeira utilização: crie a conta de administrador. Precisa da chave de instalação guardada em <code>api/newsletter/config.php</code>.'
    : 'Introduza o e-mail do administrador para definir uma nova palavra-passe, ou um e-mail novo para criar outra conta.') . '</p>';
if ($error !== '') {
    echo '<div class="pn-alert pn-alert--err" role="alert">' . h($error) . '</div>';
}
echo '<form method="post" class="pn-form" autocomplete="off">' . nl_csrf_field()
    . '<label class="pn-f"><span>Chave de instalação</span><input type="password" name="setup_key" required autocomplete="off"></label>'
    . '<label class="pn-f"><span>Nome</span><input type="text" name="name" maxlength="100" autocomplete="name"></label>'
    . '<label class="pn-f"><span>E-mail</span><input type="email" name="email" required autocomplete="username"></label>'
    . '<label class="pn-f"><span>Palavra-passe (mín. 10, letras e números)</span><input type="password" name="password" required minlength="10" autocomplete="new-password"></label>'
    . '<label class="pn-f"><span>Repetir palavra-passe</span><input type="password" name="password2" required minlength="10" autocomplete="new-password"></label>'
    . '<button type="submit" class="pn-btn pn-btn--block">' . ($first ? 'Criar administrador' : 'Guardar') . '</button></form>';
pn_plain_foot();
