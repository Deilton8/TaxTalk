<?php
/**
 * TAX TALK — Newsletter: pedido de subscrição (vindo do formulário do site).
 *
 * Aceita JSON (formulário com JavaScript) ou formulário clássico (sem JavaScript).
 * Protecções: origem, campo-armadilha, tempo de preenchimento, limite por IP e por e-mail,
 * validação e dupla confirmação por e-mail. Nunca revela se um e-mail já está inscrito.
 */
require __DIR__ . '/lib/bootstrap.php';

$isJson = stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== false;

/** Responde em JSON ou numa página, conforme o tipo de pedido. */
$reply = function ($code, $ok, $message, array $fields = []) use ($isJson) {
    if ($isJson) {
        $body = ['ok' => (bool) $ok];
        if (!$ok) {
            $body['error'] = $message;
            if ($fields) {
                $body['fields'] = $fields;
            }
        }
        nl_json($code, $body);
    }
    if ($ok) {
        nl_page('Verifique o seu e-mail', 'Quase lá!', $message, 'ok', '', 200);
    } else {
        nl_page('Não foi possível subscrever', 'Não foi possível concluir', $message, 'err', '', $code);
    }
    exit;
};

try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        $reply(405, false, 'Método não permitido.');
    }
    if (!nl_origin_ok()) {
        $reply(403, false, 'Origem não permitida.');
    }

    // ---------- Ler os dados ----------
    if ($isJson) {
        $raw  = (string) file_get_contents('php://input', false, null, 0, 20000);
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            $reply(400, false, 'Pedido inválido.');
        }
    } else {
        $data = $_POST;
    }
    $get = function ($key) use ($data) {
        return (isset($data[$key]) && is_scalar($data[$key])) ? (string) $data[$key] : '';
    };

    $email   = strtolower(nl_one_line($get('email'), 160));
    $name    = nl_one_line($get('nome'), 120);
    $profile = nl_one_line($get('perfil'), 60);
    $consent = in_array(strtolower($get('consent')), ['1', 'true', 'on', 'yes', 'sim'], true);

    $okMessage = 'Enviámos uma mensagem de confirmação para o seu e-mail. Abra-a e clique em "Confirmar subscrição" para activar a newsletter. Se não a encontrar, verifique a pasta de spam.';

    // ---------- Anti-spam silencioso (o robô recebe "ok" e nada é feito) ----------
    $tOpen   = (int) $get('t');
    $tSubmit = (int) $get('ts');
    $timed   = ($get('t') !== '' || $get('ts') !== '');
    $tooFast = $timed && ($tOpen <= 0 || $tSubmit <= 0 || ($tSubmit - $tOpen) < (int) nl_cfg('min_fill_ms', 2500));
    if ($get('website') !== '' || $tooFast) {
        $reply(200, true, $okMessage);
    }

    // ---------- Limites ----------
    $limit  = (int) nl_cfg('subscribe.limit', 6);
    $window = (int) nl_cfg('subscribe.window', 900);
    if (nl_rate_limited('subscribe-ip:' . nl_ip(), $limit, $window)) {
        $reply(429, false, 'Demasiados pedidos. Tente novamente dentro de alguns minutos.');
    }

    // ---------- Validação ----------
    $errors = [];
    if (!nl_valid_email($email)) {
        $errors['email'] = 'Indique um endereço de e-mail válido.';
    }
    if (!$consent) {
        $errors['consent'] = 'Confirme que aceita receber a newsletter.';
    }
    if ($errors) {
        $reply(400, false, 'Verifique os campos assinalados.', $errors);
    }
    if ($profile !== '' && !in_array($profile, nl_profiles(), true)) {
        $profile = 'Outro';
    }
    // no máximo 3 pedidos por hora para o mesmo e-mail (impede usar o formulário para "bombardear" uma caixa de correio)
    if (nl_rate_limited('subscribe-em:' . $email, 3, 3600)) {
        $reply(200, true, $okMessage);
    }

    $res = nl_subscribe($email, $name, $profile, 'website');
    if ($res['state'] === 'mail_error') {
        nl_log('subscribe: falha no envio da confirmação: ' . $res['error']);
        $reply(500, false, 'Não foi possível enviar o e-mail de confirmação. Tente novamente mais tarde ou escreva para contacto@taxtalkmz.com.');
    }
    $reply(200, true, $okMessage);
} catch (Throwable $e) {
    nl_log('subscribe: ' . $e->getMessage());
    $reply(500, false, 'Ocorreu um erro inesperado. Tente novamente mais tarde.');
}
