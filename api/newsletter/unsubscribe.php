<?php
/**
 * TAX TALK — Newsletter: cancelar subscrição.
 *  - GET  : mostra uma página de confirmação (evita que verificadores automáticos de e-mail cancelem por engano);
 *  - POST : cancela (botão da página ou "um clique" dos clientes de e-mail, RFC 8058).
 */
require __DIR__ . '/lib/bootstrap.php';

$token = (string) ($_GET['t'] ?? ($_POST['t'] ?? ''));
$valid = preg_match('/^[a-f0-9]{40}$/', $token) === 1;
$method = (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET');

try {
    $sub = $valid ? nl_sub_by_token($token) : null;

    if ($method === 'POST') {
        $oneClick = (string) ($_POST['List-Unsubscribe'] ?? '') === 'One-Click';
        if ($sub === null) {
            if ($oneClick) {
                http_response_code(400);
                header('Content-Type: text/plain; charset=utf-8');
                exit('Invalid');
            }
            nl_page('Ligação inválida', 'Ligação inválida', 'Não foi possível encontrar esta subscrição.', 'err', '', 400);
            exit;
        }
        nl_unsubscribe($token);
        if ($oneClick) {
            http_response_code(200);
            header('Content-Type: text/plain; charset=utf-8');
            exit('OK');
        }
        nl_page('Subscrição cancelada', 'Subscrição cancelada', 'O endereço ' . nl_mask_email($sub['email']) . ' deixou de receber a newsletter do TAX TALK. Lamentamos a sua partida. Se foi engano, pode voltar a subscrever no nosso site.', 'ok');
        exit;
    }

    if ($sub === null) {
        nl_page('Ligação inválida', 'Ligação inválida', 'Não foi possível encontrar esta subscrição. Pode já ter sido cancelada.', 'err', '', 400);
        exit;
    }
    if ($sub['status'] === 'unsubscribed') {
        nl_page('Subscrição cancelada', 'Já cancelou a subscrição', 'O endereço ' . nl_mask_email($sub['email']) . ' já não recebe a newsletter do TAX TALK.', 'info');
        exit;
    }

    $form = '<form method="post" action="unsubscribe.php" class="nlp-form"><input type="hidden" name="t" value="' . h($token) . '">'
        . '<button type="submit" class="nlp-btn">Confirmar cancelamento</button></form>';
    nl_page('Cancelar subscrição', 'Cancelar a subscrição?', 'Vai deixar de receber a newsletter do TAX TALK em ' . nl_mask_email($sub['email']) . '. Confirme abaixo.', 'info', $form);
} catch (Throwable $e) {
    nl_log('unsubscribe: ' . $e->getMessage());
    nl_page('Erro', 'Ocorreu um erro', 'Não foi possível concluir o pedido neste momento. Tente novamente mais tarde.', 'err', '', 500);
}
