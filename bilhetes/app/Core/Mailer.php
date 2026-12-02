<?php
namespace App\Core;

/** Envio de e-mail (função mail() do alojamento ou SMTP com AUTH LOGIN, STARTTLS ou SSL). */
class Mailer
{
    private static function subject($s)
    {
        $s = one_line($s, 200);
        if (preg_match('/^[\x20-\x7E]*$/', $s)) {
            return $s;
        }
        return function_exists('mb_encode_mimeheader') ? mb_encode_mimeheader($s, 'UTF-8', 'B', "\r\n") : '=?UTF-8?B?' . base64_encode($s) . '?=';
    }

    private static function addr($name, $email)
    {
        $name = one_line($name, 100);
        if ($name === '') {
            return $email;
        }
        if (preg_match('/^[\x20-\x7E]+$/', $name)) {
            return '"' . addcslashes($name, '"\\') . '" <' . $email . '>';
        }
        return self::subject($name) . ' <' . $email . '>';
    }

    /** Devolve [true, ''] ou [false, 'motivo']. */
    public static function send($to, $toName, $subject, $html, $text)
    {
        $to   = trim(str_replace(["\r", "\n"], '', (string) $to));
        $from = (string) cfg('mail.from_email', '');
        if (!valid_email($to)) {
            return [false, 'Endereço de e-mail inválido.'];
        }
        if (!valid_email($from)) {
            return [false, 'O e-mail do remetente não está configurado (config.php → mail.from_email).'];
        }
        $boundary = 'ttbl_' . bin2hex(random_bytes(12));
        $domain   = (string) parse_url((string) cfg('site_url'), PHP_URL_HOST);
        $headers  = [
            'From'         => self::addr((string) cfg('mail.from_name', 'TAX TALK'), $from),
            'Date'         => gmdate('D, d M Y H:i:s') . ' +0000',
            'Message-ID'   => '<' . bin2hex(random_bytes(12)) . '@' . ($domain !== '' ? $domain : 'localhost') . '>',
            'MIME-Version' => '1.0',
            'Content-Type' => 'multipart/alternative; boundary="' . $boundary . '"',
        ];
        $reply = (string) cfg('mail.reply_to', '');
        if ($reply !== '' && valid_email($reply)) {
            $headers['Reply-To'] = $reply;
        }
        $body  = '--' . $boundary . "\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode((string) $text), 76, "\r\n");
        $body .= '--' . $boundary . "\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode((string) $html), 76, "\r\n");
        $body .= '--' . $boundary . "--\r\n";
        $subj  = self::subject($subject);

        if ((string) cfg('mail.transport', 'mail') === 'smtp') {
            $headers['To']      = self::addr($toName, $to);
            $headers['Subject'] = $subj;
            $raw = '';
            foreach ($headers as $k => $v) {
                $raw .= $k . ': ' . $v . "\r\n";
            }
            return self::smtp($from, $to, $raw . "\r\n" . $body);
        }
        $lines = [];
        foreach ($headers as $k => $v) {
            $lines[] = $k . ': ' . $v;
        }
        $hs = implode("\r\n", $lines);
        $ok = @mail($to, $subj, $body, $hs, '-f' . $from);
        if (!$ok) {
            $ok = @mail($to, $subj, $body, $hs);
        }
        return $ok ? [true, ''] : [false, 'A função mail() do servidor recusou o envio.'];
    }

    private static function read($fp, &$code)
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

    private static function cmd($fp, $cmd, array $expect)
    {
        if ($cmd !== null) {
            @fwrite($fp, $cmd . "\r\n");
        }
        $code = 0;
        $resp = self::read($fp, $code);
        return [in_array($code, $expect, true), $resp];
    }

    private static function smtp($from, $to, $raw)
    {
        $c      = (array) cfg('mail.smtp', []);
        $host   = trim((string) (isset($c['host']) ? $c['host'] : ''));
        $port   = (int) (isset($c['port']) ? $c['port'] : 587);
        $secure = strtolower((string) (isset($c['secure']) ? $c['secure'] : 'tls'));
        if ($host === '') {
            return [false, 'SMTP não configurado (config.php → mail.smtp.host).'];
        }
        $errno = 0;
        $errstr = '';
        $fp = @stream_socket_client(($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port, $errno, $errstr, 20, STREAM_CLIENT_CONNECT);
        if (!$fp) {
            return [false, 'Não foi possível ligar ao servidor SMTP (' . $errstr . ').'];
        }
        stream_set_timeout($fp, 30);
        $code = 0;
        self::read($fp, $code);
        if ($code !== 220) {
            fclose($fp);
            return [false, 'O servidor SMTP não respondeu correctamente.'];
        }
        $me = (string) parse_url((string) cfg('site_url'), PHP_URL_HOST);
        $me = $me !== '' ? $me : 'localhost';
        list($ok, $resp) = self::cmd($fp, 'EHLO ' . $me, [250]);
        if ($ok && $secure === 'tls') {
            list($ok, $resp) = self::cmd($fp, 'STARTTLS', [220]);
            if ($ok && !@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                fclose($fp);
                return [false, 'Não foi possível iniciar a ligação cifrada (STARTTLS).'];
            }
            if ($ok) {
                list($ok, $resp) = self::cmd($fp, 'EHLO ' . $me, [250]);
            }
        }
        if ($ok && (string) (isset($c['user']) ? $c['user'] : '') !== '') {
            list($ok, $resp) = self::cmd($fp, 'AUTH LOGIN', [334]);
            if ($ok) {
                list($ok, $resp) = self::cmd($fp, base64_encode((string) $c['user']), [334]);
            }
            if ($ok) {
                list($ok, $resp) = self::cmd($fp, base64_encode((string) (isset($c['pass']) ? $c['pass'] : '')), [235]);
            }
            if (!$ok) {
                fclose($fp);
                return [false, 'Autenticação SMTP recusada: verifique o utilizador e a palavra-passe.'];
            }
        }
        if ($ok) {
            list($ok, $resp) = self::cmd($fp, 'MAIL FROM:<' . $from . '>', [250]);
        }
        if ($ok) {
            list($ok, $resp) = self::cmd($fp, 'RCPT TO:<' . $to . '>', [250, 251]);
        }
        if ($ok) {
            list($ok, $resp) = self::cmd($fp, 'DATA', [354]);
        }
        if ($ok) {
            $data = preg_replace('/(?<!\r)\n/', "\r\n", $raw);
            $data = preg_replace('/^\./m', '..', (string) $data);
            @fwrite($fp, $data . "\r\n.\r\n");
            $code = 0;
            $resp = self::read($fp, $code);
            $ok   = ($code === 250);
        }
        @fwrite($fp, "QUIT\r\n");
        @fclose($fp);
        return $ok ? [true, ''] : [false, 'SMTP: ' . trim(preg_replace('/\s+/', ' ', (string) $resp))];
    }
}
