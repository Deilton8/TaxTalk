<?php
/** TAX TALK — Newsletter: confirmação da subscrição (ligação enviada por e-mail). */
require __DIR__ . '/lib/bootstrap.php';

$token = (string) ($_GET['t'] ?? '');
if (!preg_match('/^[a-f0-9]{40}$/', $token)) {
    nl_page('Ligação inválida', 'Ligação inválida', 'Esta ligação de confirmação não é válida. Pode subscrever novamente a partir do site.', 'err', '', 400);
    exit;
}

try {
    $res = nl_confirm($token);
} catch (Throwable $e) {
    nl_log('confirm: ' . $e->getMessage());
    nl_page('Erro', 'Ocorreu um erro', 'Não foi possível confirmar a subscrição neste momento. Tente novamente mais tarde.', 'err', '', 500);
    exit;
}

if ($res === 'ok') {
    nl_page('Subscrição confirmada', 'Subscrição confirmada', 'Obrigado! A partir de agora vai receber as novidades, conteúdos e convites do TAX TALK. Pode cancelar a subscrição em qualquer momento através da ligação no fim de cada e-mail.', 'ok');
} elseif ($res === 'already') {
    nl_page('Subscrição já confirmada', 'Já está subscrito', 'Esta subscrição já tinha sido confirmada. Não precisa de fazer mais nada.', 'info');
} else {
    nl_page('Ligação inválida', 'Ligação inválida ou expirada', 'Não foi possível confirmar esta subscrição. Se cancelou anteriormente, subscreva novamente a partir do site.', 'err', '', 400);
}
