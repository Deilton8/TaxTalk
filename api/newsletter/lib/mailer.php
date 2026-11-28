<?php
/** TAX TALK — Newsletter: envio de e-mail (função mail() do alojamento ou SMTP). */
if (!defined('NL_BOOT')) {
    http_response_code(403);
    exit;
}

/** Assunto codificado (UTF-8) e seguro para cabeçalhos. */
function nl_mime_subject($subject)
{
    $subject = nl_one_line($subject, 200);
    if (preg_match('/^[\x20-\x7E]*$/', $subject)) {
        return $subject;
    }
    if (function_exists('mb_encode_mimeheader')) {
        return mb_encode_mimeheader($subject, 'UTF-8', 'B', "\r\n");
    }
    return '=?UTF-8?B?' . base64_encode($subject) . '?=';
}

/** "Nome <email>" com o nome codificado quando tem acentos. */
function nl_mime_addr($name, $email)
{
    $name = nl_one_line($name, 100);
    if ($name === '') {
        return $email;
    }
    if (preg_match('/^[\x20-\x7E]+$/', $name)) {
        return '"' . addcslashes($name, '"\\') . '" <' . $email . '>';
    }
    return nl_mime_subject($name) . ' <' . $email . '>';
}

/** Constrói a mensagem multipart (texto + HTML). Devolve ['headers' => [...], 'body' => '...']. */
function nl_mime_build($html, $text, array $extra = [])
{
    $boundary = 'ttnl_' . bin2hex(random_bytes(12));
    $domain   = (string) parse_url((string) nl_cfg('site_url'), PHP_URL_HOST);

    $headers = [
        'From'         => nl_mime_addr(nl_from_name(), nl_from_email()),
        'Date'         => gmdate('D, d M Y H:i:s') . ' +0000',
        'Message-ID'   => '<' . bin2hex(random_bytes(12)) . '@' . ($domain !== '' ? $domain : 'localhost') . '>',
        'MIME-Version' => '1.0',
        'Content-Type' => 'multipart/alternative; boundary="' . $boundary . '"',
    ];
    $replyTo = nl_reply_to();
    if ($replyTo !== '' && nl_valid_email($replyTo)) {
        $headers['Reply-To'] = $replyTo;
    }
    foreach ($extra as $k => $v) {
        $headers[$k] = $v;
    }

    $body  = '--' . $boundary . "\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode((string) $text), 76, "\r\n");
    $body .= '--' . $boundary . "\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode((string) $html), 76, "\r\n");
    $body .= '--' . $boundary . "--\r\n";

    return ['headers' => $headers, 'body' => $body];
}

/**
 * Envia um e-mail. Devolve [true, ''] ou [false, 'motivo'].
 * $extra: cabeçalhos adicionais (ex.: List-Unsubscribe).
 */
function nl_send_mail($to, $toName, $subject, $html, $text, array $extra = [])
{
    $to = trim(str_replace(["\r", "\n"], '', (string) $to));
    if (!nl_valid_email($to)) {
        return [false, 'Endereço de e-mail inválido.'];
    }
    $from = nl_from_email();
    if (!nl_valid_email($from)) {
        return [false, 'O e-mail do remetente não está configurado correctamente (Definições).'];
    }

    $msg     = nl_mime_build($html, $text, $extra);
    $subject = nl_mime_subject($subject);

    if ((string) nl_cfg('mail.transport', 'mail') === 'smtp') {
        $headers            = $msg['headers'];
        $headers['To']      = nl_mime_addr($toName, $to);
        $headers['Subject'] = $subject;
        $raw = '';
        foreach ($headers as $k => $v) {
            $raw .= $k . ': ' . $v . "\r\n";
        }
        $raw .= "\r\n" . $msg['body'];
        return nl_smtp_send($from, $to, $raw);
    }

    $lines = [];
    foreach ($msg['headers'] as $k => $v) {
        $lines[] = $k . ': ' . $v;
    }
    $headerString = implode("\r\n", $lines);

    $ok = @mail($to, $subject, $msg['body'], $headerString, '-f' . $from);
    if (!$ok) {
        $ok = @mail($to, $subject, $msg['body'], $headerString);   // alguns alojamentos não aceitam o parâmetro -f
    }
    return $ok ? [true, ''] : [false, 'A função mail() do servidor recusou o envio.'];
}

// ---------- Cliente SMTP mínimo (AUTH LOGIN, STARTTLS ou SSL) ----------

function nl_smtp_read($fp, &$code)
{
    $data = '';
    while (($line = fgets($fp, 1024)) !== false) {
        $data .= $line;
        if (strlen($line) < 4 || $line[3] === ' ') {
            break;
        }
    }
    $code = (int) substr($data, 0, 3);
    return $data;
}

/** Envia um comando e confirma o código de resposta. Devolve [bool, resposta]. */
function nl_smtp_cmd($fp, $cmd, array $expect)
{
    if ($cmd !== null) {
        @fwrite($fp, $cmd . "\r\n");
    }
    $code = 0;
    $resp = nl_smtp_read($fp, $code);
    return [in_array($code, $expect, true), $resp];
}

/** Abre e autentica a ligação. Devolve [recurso|null, erro]. */
function nl_smtp_connect()
{
    $c      = (array) nl_cfg('mail.smtp', []);
    $host   = trim((string) ($c['host'] ?? ''));
    $port   = (int) ($c['port'] ?? 587);
    $secure = strtolower((string) ($c['secure'] ?? 'tls'));
    if ($host === '') {
        return [null, 'SMTP não configurado (falta o servidor em config.php).'];
    }

    $errno = 0;
    $errstr = '';
    $fp = @stream_socket_client(($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port, $errno, $errstr, 20, STREAM_CLIENT_CONNECT);
    if (!$fp) {
        return [null, 'Não foi possível ligar ao servidor SMTP (' . $errstr . ').'];
    }
    stream_set_timeout($fp, 30);

    $code = 0;
    nl_smtp_read($fp, $code);
    if ($code !== 220) {
        fclose($fp);
        return [null, 'O servidor SMTP não respondeu correctamente.'];
    }

    $me = (string) parse_url((string) nl_cfg('site_url'), PHP_URL_HOST);
    $me = $me !== '' ? $me : 'localhost';

    list($ok, $resp) = nl_smtp_cmd($fp, 'EHLO ' . $me, [250]);
    if ($ok && $secure === 'tls') {
        list($ok, $resp) = nl_smtp_cmd($fp, 'STARTTLS', [220]);
        if ($ok && !@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            fclose($fp);
            return [null, 'Não foi possível iniciar a ligação cifrada (STARTTLS).'];
        }
        if ($ok) {
            list($ok, $resp) = nl_smtp_cmd($fp, 'EHLO ' . $me, [250]);
        }
    }
    if ($ok && (string) ($c['user'] ?? '') !== '') {
        list($ok, $resp) = nl_smtp_cmd($fp, 'AUTH LOGIN', [334]);
        if ($ok) {
            list($ok, $resp) = nl_smtp_cmd($fp, base64_encode((string) $c['user']), [334]);
        }
        if ($ok) {
            list($ok, $resp) = nl_smtp_cmd($fp, base64_encode((string) ($c['pass'] ?? '')), [235]);
        }
        if (!$ok) {
            fclose($fp);
            return [null, 'Autenticação SMTP recusada: verifique o utilizador e a palavra-passe.'];
        }
    }
    if (!$ok) {
        fclose($fp);
        return [null, 'Erro SMTP: ' . trim($resp)];
    }
    return [$fp, ''];
}

function nl_smtp_close()
{
    $fp = isset($GLOBALS['NL_SMTP']) ? $GLOBALS['NL_SMTP'] : null;
    if (is_resource($fp)) {
        @fwrite($fp, "QUIT\r\n");
        @fclose($fp);
    }
    $GLOBALS['NL_SMTP'] = null;
}

/** Envia uma mensagem já formatada. Reutiliza a ligação entre mensagens do mesmo lote. */
function nl_smtp_send($from, $to, $raw)
{
    $fp = isset($GLOBALS['NL_SMTP']) ? $GLOBALS['NL_SMTP'] : null;

    for ($attempt = 0; $attempt < 2; $attempt++) {
        if (!is_resource($fp)) {
            list($fp, $err) = nl_smtp_connect();
            if ($fp === null) {
                return [false, $err];
            }
            $GLOBALS['NL_SMTP'] = $fp;
        }

        list($ok, $resp) = nl_smtp_cmd($fp, 'MAIL FROM:<' . $from . '>', [250]);
        if ($ok) {
            list($ok, $resp) = nl_smtp_cmd($fp, 'RCPT TO:<' . $to . '>', [250, 251]);
        }
        if ($ok) {
            list($ok, $resp) = nl_smtp_cmd($fp, 'DATA', [354]);
        }
        if ($ok) {
            $data = preg_replace('/(?<!\r)\n/', "\r\n", $raw);
            $data = preg_replace('/^\./m', '..', (string) $data);
            @fwrite($fp, $data . "\r\n.\r\n");
            $code = 0;
            $resp = nl_smtp_read($fp, $code);
            if ($code === 250) {
                return [true, ''];
            }
        }

        if (trim($resp) === '') {
            // sem resposta: a ligação caiu; volta a ligar e tenta uma vez mais
            @fclose($fp);
            $fp = null;
            $GLOBALS['NL_SMTP'] = null;
            continue;
        }
        // o servidor recusou esta mensagem: repõe a sessão e devolve o motivo
        @fwrite($fp, "RSET\r\n");
        $code = 0;
        nl_smtp_read($fp, $code);
        return [false, 'SMTP: ' . trim(preg_replace('/\s+/', ' ', $resp))];
    }
    return [false, 'Não foi possível enviar através do servidor SMTP.'];
}
