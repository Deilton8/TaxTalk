<?php
use App\Core\Config;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Session;

function e($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function cfg($path, $default = null)
{
    return Config::get($path, $default);
}

/** Endereço dentro da aplicação (respeita a pasta onde está instalada, ex.: /bilhetes). */
function url($path = '')
{
    $p = (string) $path;
    return Request::basePath() . ($p === '' || $p === '/' ? '/' : '/' . ltrim($p, '/'));
}

function abs_url($path = '')
{
    return rtrim((string) cfg('site_url'), '/') . url($path);
}

function asset($p)
{
    return url('assets/' . ltrim($p, '/')) . '?v=' . BL_ASSET_V;
}

function money($v)
{
    return number_format((float) $v, 2, ',', ' ') . ' MT';
}

function utc_now()
{
    return gmdate('Y-m-d H:i:s');
}

function tz()
{
    try {
        return new DateTimeZone((string) cfg('timezone', 'UTC'));
    } catch (Exception $e) {
        return new DateTimeZone('UTC');
    }
}

/** Data UTC (da base de dados) -> texto no fuso local. */
function local_fmt($utc, $fmt = 'd/m/Y H:i')
{
    if (!$utc) {
        return '—';
    }
    try {
        $d = new DateTime((string) $utc, new DateTimeZone('UTC'));
        $d->setTimezone(tz());
        return $d->format($fmt);
    } catch (Exception $e) {
        return (string) $utc;
    }
}

/** "sábado, 12 de dezembro de 2026 · 18:00" */
function pt_date_long($utc)
{
    if (!$utc) {
        return '—';
    }
    $days   = ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'];
    $months = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
    try {
        $d = new DateTime((string) $utc, new DateTimeZone('UTC'));
        $d->setTimezone(tz());
        return $days[(int) $d->format('w')] . ', ' . $d->format('j') . ' de ' . $months[(int) $d->format('n') - 1]
            . ' de ' . $d->format('Y') . ' · ' . $d->format('H:i');
    } catch (Exception $e) {
        return (string) $utc;
    }
}

/** Valor para <input type="datetime-local"> (hora local). */
function local_input($utc)
{
    if (!$utc) {
        return '';
    }
    return local_fmt($utc, 'Y-m-d\TH:i');
}

/** "2026-12-12T18:00" (hora local) -> "2026-12-12 16:00:00" (UTC), ou null. */
function utc_from_local($s)
{
    $s = trim((string) $s);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}$/', $s)) {
        return null;
    }
    try {
        $d = new DateTime(str_replace('T', ' ', $s) . ':00', tz());
        $d->setTimezone(new DateTimeZone('UTC'));
        return $d->format('Y-m-d H:i:s');
    } catch (Exception $e) {
        return null;
    }
}

function csrf_field()
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

/** Valor antigo de um campo (após erro de validação). */
function old($key, $default = '')
{
    $old = Session::get('old', []);
    return isset($old[$key]) ? $old[$key] : $default;
}

function flash_html()
{
    $out = '';
    foreach (Session::pullFlash() as $f) {
        $out .= '<div class="bl-alert bl-alert--' . ($f['t'] === 'err' ? 'err' : 'ok') . '" role="status">' . e($f['m']) . '</div>';
    }
    return $out;
}

function slugify($s)
{
    $s = mb_strtolower(trim((string) $s), 'UTF-8');
    $s = strtr($s, ['á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'é' => 'e', 'ê' => 'e', 'è' => 'e', 'í' => 'i', 'ì' => 'i',
        'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ò' => 'o', 'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'ç' => 'c', 'ñ' => 'n']);
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    $s = trim((string) $s, '-');
    return $s !== '' ? mb_substr($s, 0, 80, 'UTF-8') : 'evento';
}

/** Código aleatório sem caracteres ambíguos (sem 0/O/1/I/L). */
function rand_code($len, $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789')
{
    $out = '';
    $max = strlen($alphabet) - 1;
    for ($i = 0; $i < (int) $len; $i++) {
        $out .= $alphabet[random_int(0, $max)];
    }
    return $out;
}

function client_ip()
{
    $hdr = (string) cfg('trusted_ip_header', '');
    if ($hdr !== '' && !empty($_SERVER[$hdr])) {
        $parts = explode(',', (string) $_SERVER[$hdr]);
        $first = trim($parts[0]);
        if (filter_var($first, FILTER_VALIDATE_IP)) {
            return $first;
        }
    }
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

/** O IP nunca é guardado em claro. */
function ip_hash()
{
    return hash('sha256', client_ip() . '|' . (string) cfg('secret'));
}

function clean($v, $max)
{
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string) $v);
    return mb_substr(trim((string) $v), 0, (int) $max, 'UTF-8');
}

function one_line($v, $max)
{
    return clean(preg_replace('/[\r\n]+/', ' ', (string) $v), $max);
}

function valid_email($email)
{
    $email = (string) $email;
    return $email !== '' && strlen($email) <= 160 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}
