<?php
/**
 * TAX TALK — receptor do formulário de contacto (PHP 7.2 ou superior).
 *
 * Recebe o pedido do formulário do site (JSON), valida, aplica protecções anti-spam e envia
 * um e-mail para MAIL_TO. Não usa base de dados nem bibliotecas externas.
 *
 * ANTES DE PUBLICAR:
 *   1. Confirme MAIL_TO e crie essa caixa de correio no painel do alojamento (cPanel > Contas de e-mail).
 *   2. MAIL_FROM deve ser um endereço do próprio domínio (melhora a entrega: SPF/DKIM).
 *   3. Se o site tiver outro domínio/endereço de teste, adicione-o a ALLOWED_HOSTS.
 */

declare(strict_types=1);

ini_set('display_errors', '0'); // nunca mostrar erros PHP ao visitante

const MAIL_TO       = 'contacto@taxtalkmz.com';   // quem recebe as mensagens
const MAIL_FROM     = 'no-reply@taxtalkmz.com';   // remetente técnico (do próprio domínio)
const ALLOWED_HOSTS = ['taxtalkmz.com', 'www.taxtalkmz.com'];
const RATE_LIMIT    = 5;      // máximo de envios ...
const RATE_WINDOW   = 900;    // ... por IP, em cada 15 minutos
const MIN_FILL_MS   = 2500;   // um humano demora mais do que isto a preencher o formulário
const PERFIS        = [
    'Empresário / Gestor',
    'Fiscalidade / Contabilidade',
    'Direito / Compliance',
    'Instituição Pública / Academia',
    'Parceiro Institucional',
];

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex');

function respond($code, array $body)
{
    http_response_code((int) $code);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Remove caracteres de controlo e limita o tamanho. */
function clean($value, $max)
{
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string) $value);
    if ($value === null) {
        return '';
    }
    return mb_substr(trim($value), 0, (int) $max, 'UTF-8');
}

/** Texto numa só linha (impede injecção de cabeçalhos de e-mail). */
function one_line($value, $max)
{
    $value = preg_replace('/[\r\n]+/', ' ', (string) $value);
    return clean($value === null ? '' : $value, $max);
}

/** Limite de pedidos por IP (ficheiro temporário fora da pasta pública). */
function rate_limited($ip)
{
    $dir  = sys_get_temp_dir();
    $file = $dir . DIRECTORY_SEPARATOR . 'tt_rl_' . hash('sha256', $ip . '|taxtalk');
    $now  = time();
    $hits = [];

    if (is_readable($file)) {
        $stored = json_decode((string) @file_get_contents($file), true);
        if (is_array($stored)) {
            foreach ($stored as $ts) {
                if (is_int($ts) && $ts > $now - RATE_WINDOW) {
                    $hits[] = $ts;
                }
            }
        }
    }
    if (count($hits) >= RATE_LIMIT) {
        return true;
    }
    $hits[] = $now;
    @file_put_contents($file, json_encode($hits), LOCK_EX);

    // limpeza ocasional de ficheiros antigos
    if (mt_rand(1, 50) === 1) {
        foreach ((array) glob($dir . DIRECTORY_SEPARATOR . 'tt_rl_*') as $old) {
            if (is_file($old) && filemtime($old) < $now - RATE_WINDOW) {
                @unlink($old);
            }
        }
    }
    return false;
}

// ---------- 1) Só aceita POST ----------
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respond(405, ['ok' => false, 'error' => 'Método não permitido.']);
}

// ---------- 2) O pedido tem de vir do próprio site ----------
$origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
if ($origin !== '') {
    $host = strtolower((string) parse_url($origin, PHP_URL_HOST));
    if (!in_array($host, ALLOWED_HOSTS, true)) {
        respond(403, ['ok' => false, 'error' => 'Origem não permitida.']);
    }
}

// ---------- 3) Ler os dados (JSON ou formulário clássico) ----------
$contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
if (stripos($contentType, 'application/json') !== false) {
    $raw  = (string) file_get_contents('php://input', false, null, 0, 20000);
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        respond(400, ['ok' => false, 'error' => 'Pedido inválido.']);
    }
} else {
    $data = $_POST;
}
$get = function ($key) use ($data) {
    return (isset($data[$key]) && is_string($data[$key])) ? $data[$key] : '';
};

$nome     = one_line($get('nome'), 120);
$email    = one_line($get('email'), 160);
$perfil   = one_line($get('perfil'), 60);
$assunto  = one_line($get('assunto'), 120);
$mensagem = clean($get('mensagem'), 3000);

// ---------- 4) Anti-spam silencioso (o robô recebe "ok" e nada é enviado) ----------
$tOpen   = (int) $get('t');    // momento em que o formulário foi aberto (relógio do visitante)
$tSubmit = (int) $get('ts');   // momento do envio (mesmo relógio)
$tooFast = ($tOpen <= 0 || $tSubmit <= 0 || ($tSubmit - $tOpen) < MIN_FILL_MS);
if ($get('website') !== '' || $tooFast) {
    respond(200, ['ok' => true]);
}

// ---------- 5) Limite de pedidos por IP ----------
$ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'desconhecido');
if (rate_limited($ip)) {
    respond(429, ['ok' => false, 'error' => 'Demasiados pedidos. Tente novamente mais tarde.']);
}

// ---------- 6) Validação ----------
$errors = [];
if (mb_strlen($nome, 'UTF-8') < 2) {
    $errors['nome'] = 'Indique o seu nome completo.';
}
if ($email === '' || strlen($email) > 160 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Indique um endereço de e-mail válido.';
}
if (mb_strlen($mensagem, 'UTF-8') > 3000) {
    $errors['mensagem'] = 'A mensagem é demasiado longa (máximo de 3000 caracteres).';
}
if ($perfil !== '' && !in_array($perfil, PERFIS, true)) {
    $perfil = 'Outro';
}
if ($errors) {
    respond(400, ['ok' => false, 'fields' => $errors]);
}

// ---------- 7) Enviar o e-mail ----------
$subject = '[TAX TALK] ' . ($assunto !== '' ? $assunto : 'Contacto') . ' — ' . $nome;
$encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';

$body  = "Novo contacto através de taxtalkmz.com\r\n\r\n";
$body .= 'Assunto: ' . ($assunto !== '' ? $assunto : '-') . "\r\n";
$body .= 'Nome: ' . $nome . "\r\n";
$body .= 'E-mail: ' . $email . "\r\n";
$body .= 'Perfil: ' . ($perfil !== '' ? $perfil : '-') . "\r\n\r\n";
$body .= "Mensagem:\r\n" . ($mensagem !== '' ? $mensagem : '(sem mensagem)') . "\r\n\r\n";
$body .= '-- ' . "\r\n" . 'Enviado em ' . gmdate('Y-m-d H:i') . " UTC\r\n";

$headers  = 'From: TAX TALK <' . MAIL_FROM . ">\r\n";
$headers .= 'Reply-To: ' . $email . "\r\n";
$headers .= "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
$headers .= "Content-Transfer-Encoding: 8bit\r\n";
$headers .= 'X-Mailer: taxtalkmz.com';

$sent = @mail(MAIL_TO, $encodedSubject, $body, $headers, '-f' . MAIL_FROM);
if (!$sent) {
    $sent = @mail(MAIL_TO, $encodedSubject, $body, $headers); // alguns alojamentos não aceitam o parâmetro -f
}

if (!$sent) {
    error_log('[TAX TALK] contact.php: a função mail() falhou');
    respond(500, ['ok' => false, 'error' => 'Não foi possível enviar a mensagem.']);
}

respond(200, ['ok' => true]);
