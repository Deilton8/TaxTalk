<?php
/** TAX TALK — Newsletter: funções utilitárias. */
if (!defined('NL_BOOT')) {
    http_response_code(403);
    exit;
}

/** Lê um valor da configuração com notação "grupo.chave". */
function nl_cfg($path, $default = null)
{
    $v = $GLOBALS['NL_CONFIG'];
    foreach (explode('.', (string) $path) as $k) {
        if (is_array($v) && array_key_exists($k, $v)) {
            $v = $v[$k];
        } else {
            return $default;
        }
    }
    return $v;
}

/** Escapa texto para HTML. */
function h($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function nl_now()
{
    return gmdate('Y-m-d H:i:s');
}

function nl_is_https()
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
        return true;
    }
    return ((int) ($_SERVER['SERVER_PORT'] ?? 0)) === 443;
}

/** IP do visitante (respeita o cabeçalho de proxy configurado, se existir). */
function nl_ip()
{
    $hdr = (string) nl_cfg('trusted_ip_header', '');
    if ($hdr !== '' && !empty($_SERVER[$hdr])) {
        $parts = explode(',', (string) $_SERVER[$hdr]);
        $first = trim($parts[0]);
        if (filter_var($first, FILTER_VALIDATE_IP)) {
            return $first;
        }
    }
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

/** O IP nunca é guardado em claro: só um resumo irreversível (prova de consentimento). */
function nl_ip_hash()
{
    return hash('sha256', nl_ip() . '|' . (string) nl_cfg('secret'));
}

function nl_token($bytes = 20)
{
    return bin2hex(random_bytes((int) $bytes));
}

function nl_sign($data)
{
    return hash_hmac('sha256', (string) $data, (string) nl_cfg('secret'));
}

/** Assinatura curta (24 caracteres) para ligações de rastreio. */
function nl_sign_short($data)
{
    return substr(nl_sign($data), 0, 24);
}

function nl_b64u_enc($s)
{
    return rtrim(strtr(base64_encode((string) $s), '+/', '-_'), '=');
}

function nl_b64u_dec($s)
{
    $s = strtr((string) $s, '-_', '+/');
    $pad = strlen($s) % 4;
    if ($pad) {
        $s .= str_repeat('=', 4 - $pad);
    }
    $out = base64_decode($s, true);
    return $out === false ? '' : $out;
}

/** Remove caracteres de controlo e limita o tamanho. */
function nl_clean($value, $max)
{
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string) $value);
    if ($value === null) {
        return '';
    }
    return mb_substr(trim($value), 0, (int) $max, 'UTF-8');
}

/** Texto numa só linha (impede injecção de cabeçalhos de e-mail). */
function nl_one_line($value, $max)
{
    $value = preg_replace('/[\r\n]+/', ' ', (string) $value);
    return nl_clean($value === null ? '' : $value, $max);
}

function nl_valid_email($email)
{
    $email = (string) $email;
    return $email !== '' && strlen($email) <= 160 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false
        && strpos($email, '..') === false && preg_match('/@[^@]+\.[^@]{2,}$/', $email) === 1;
}

/** Endereço absoluto no site. */
function nl_url($path)
{
    return rtrim((string) nl_cfg('site_url'), '/') . '/' . ltrim((string) $path, '/');
}

function nl_first_name($name)
{
    $parts = preg_split('/\s+/', trim((string) $name));
    $first = isset($parts[0]) ? $parts[0] : '';
    return mb_substr($first, 0, 40, 'UTF-8');
}

function nl_profiles()
{
    return (array) nl_cfg('profiles', []);
}

function nl_log($msg)
{
    $dir  = rtrim((string) nl_cfg('data_dir'), '/\\');
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    $file = $dir . '/newsletter.log';
    if (is_file($file) && @filesize($file) > 1048576) {
        @rename($file, $file . '.1');
    }
    $line = gmdate('Y-m-d H:i:s') . ' ' . preg_replace('/\s+/', ' ', (string) $msg) . "\n";
    @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
}

/** Termina o pedido do painel com uma mensagem de erro útil (sem expor detalhes técnicos). */
function nl_fail(Throwable $e)
{
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    exit(get_class($e) === 'RuntimeException'
        ? 'Erro de instalação: ' . $e->getMessage()
        : 'Erro de sistema. Veja o ficheiro api/newsletter/storage/newsletter.log.');
}

/** Resposta JSON e fim do script. */
function nl_json($code, array $body)
{
    http_response_code((int) $code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('X-Robots-Tag: noindex');
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

/** O pedido tem de vir do próprio site (quando o navegador envia a origem). */
function nl_origin_ok()
{
    $origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
    if ($origin === '') {
        return true;
    }
    $host = strtolower((string) parse_url($origin, PHP_URL_HOST));
    return in_array($host, (array) nl_cfg('allowed_hosts', []), true);
}

// ---------- Limites de pedidos (guardados na base de dados) ----------

function nl_throttle_hits($key, $window)
{
    $st = nl_db()->prepare('SELECT hits, win_start FROM nl_throttle WHERE k = ?');
    $st->execute([hash('sha256', (string) $key)]);
    $row = $st->fetch();
    if (!$row || (int) $row['win_start'] < time() - (int) $window) {
        return 0;
    }
    return (int) $row['hits'];
}

function nl_throttle_hit($key, $window)
{
    $db  = nl_db();
    $k   = hash('sha256', (string) $key);
    $now = time();
    $st  = $db->prepare('SELECT hits, win_start FROM nl_throttle WHERE k = ?');
    $st->execute([$k]);
    $row = $st->fetch();
    if (!$row || (int) $row['win_start'] < $now - (int) $window) {
        $db->prepare('REPLACE INTO nl_throttle (k, hits, win_start) VALUES (?, 1, ?)')->execute([$k, $now]);
    } else {
        $db->prepare('UPDATE nl_throttle SET hits = hits + 1 WHERE k = ?')->execute([$k]);
    }
    if (mt_rand(1, 60) === 1) {
        $db->prepare('DELETE FROM nl_throttle WHERE win_start < ?')->execute([$now - 86400]);
    }
}

function nl_throttle_reset($key)
{
    nl_db()->prepare('DELETE FROM nl_throttle WHERE k = ?')->execute([hash('sha256', (string) $key)]);
}

/** Conta o pedido e devolve true se o limite já foi ultrapassado. */
function nl_rate_limited($key, $limit, $window)
{
    if (nl_throttle_hits($key, $window) >= (int) $limit) {
        return true;
    }
    nl_throttle_hit($key, $window);
    return false;
}

// ---------- Datas (a base de dados guarda UTC; o painel mostra no fuso configurado) ----------

function nl_tz()
{
    try {
        return new DateTimeZone((string) nl_cfg('timezone', 'UTC'));
    } catch (Exception $e) {
        return new DateTimeZone('UTC');
    }
}

function nl_fmt_date($utc, $withTime = true)
{
    if (!$utc) {
        return '—';
    }
    try {
        $d = new DateTime((string) $utc, new DateTimeZone('UTC'));
        $d->setTimezone(nl_tz());
        return $d->format($withTime ? 'd/m/Y H:i' : 'd/m/Y');
    } catch (Exception $e) {
        return (string) $utc;
    }
}

/** "2026-12-01T09:30" (hora local do painel) -> "2026-12-01 07:30:00" (UTC). */
function nl_local_to_utc($local)
{
    $local = trim((string) $local);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}$/', $local)) {
        return null;
    }
    try {
        $d = new DateTime(str_replace('T', ' ', $local) . ':00', nl_tz());
        $d->setTimezone(new DateTimeZone('UTC'));
        return $d->format('Y-m-d H:i:s');
    } catch (Exception $e) {
        return null;
    }
}

function nl_utc_to_local_input($utc)
{
    if (!$utc) {
        return '';
    }
    try {
        $d = new DateTime((string) $utc, new DateTimeZone('UTC'));
        $d->setTimezone(nl_tz());
        return $d->format('Y-m-d\TH:i');
    } catch (Exception $e) {
        return '';
    }
}

// ---------- Página pública de mensagem (confirmar, cancelar, erros) ----------

/**
 * Mostra uma página simples com a identidade do site.
 * $variant: 'ok' | 'info' | 'err'. $actionHtml: HTML extra já escapado (botões/formulários).
 */
function nl_page($title, $heading, $text, $variant = 'ok', $actionHtml = '', $code = 200)
{
    http_response_code((int) $code);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    header('Referrer-Policy: no-referrer');

    $icons = [
        'ok'   => '<path d="M20 6 9 17l-5-5"/>',
        'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
        'err'  => '<circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/>',
    ];
    $icon = isset($icons[$variant]) ? $icons[$variant] : $icons['info'];
    $home = nl_url('/');

    echo '<!DOCTYPE html><html lang="pt"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex, nofollow">'
        . '<title>' . h($title) . ' | TAX TALK</title>'
        . '<link rel="icon" href="/favicon.ico">'
        . '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&amp;display=swap">'
        . '<link rel="stylesheet" href="/assets/css/newsletter.css?v=1">'
        . '</head><body class="nlp-body"><main class="nlp">'
        . '<a class="nlp-brand" href="' . h($home) . '" aria-label="TAX TALK"><span>TAX</span> <b>TALK</b></a>'
        . '<div class="nlp-card nlp-' . h($variant) . '">'
        . '<span class="nlp-ico" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">' . $icon . '</svg></span>'
        . '<h1>' . h($heading) . '</h1><p>' . h($text) . '</p>'
        . $actionHtml
        . '<a class="nlp-btn nlp-btn--ghost" href="' . h($home) . '">Voltar ao site</a>'
        . '</div></main></body></html>';
}
