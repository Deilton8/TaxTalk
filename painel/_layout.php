<?php
/** TAX TALK — Painel da newsletter: estrutura comum das páginas e funções auxiliares. */
if (!defined('NL_BOOT')) {
    http_response_code(403);
    exit;
}

const PN_ASSET_V = '1';

function pn_icon($name)
{
    $icons = [
        'home'     => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>',
        'users'    => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'send'     => '<path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/>',
        'upload'   => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/>',
        'settings' => '<path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6"/>',
        'logout'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
        'menu'     => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'mail'     => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 5L2 7"/>',
        'check'    => '<path d="M20 6 9 17l-5-5"/>',
        'external' => '<path d="M15 3h6v6M10 14 21 3M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
    ];
    $p = isset($icons[$name]) ? $icons[$name] : '';
    return '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

function pn_post($key, $default = '')
{
    return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : $default;
}

function pn_get($key, $default = '')
{
    return isset($_GET[$key]) && is_string($_GET[$key]) ? trim($_GET[$key]) : $default;
}

function pn_redirect($url)
{
    header('Location: ' . $url);
    exit;
}

/** Mensagem temporária (mostrada na página seguinte). $type: ok | err */
function pn_flash($message, $type = 'ok')
{
    nl_session_start();
    $_SESSION['pn_flash'][] = ['m' => (string) $message, 't' => $type];
}

function pn_flash_html()
{
    nl_session_start();
    if (empty($_SESSION['pn_flash'])) {
        return '';
    }
    $out = '';
    foreach ($_SESSION['pn_flash'] as $f) {
        $out .= '<div class="pn-alert pn-alert--' . ($f['t'] === 'err' ? 'err' : 'ok') . '" role="status">' . h($f['m']) . '</div>';
    }
    unset($_SESSION['pn_flash']);
    return $out;
}

function pn_badge($status, $labels)
{
    $label = isset($labels[$status]) ? $labels[$status] : $status;
    return '<span class="pn-badge pn-badge--' . h($status) . '">' . h($label) . '</span>';
}

/** Navegação por páginas. $base = endereço com os filtros (sem "page"). */
function pn_pager($page, $total, $per, $base)
{
    $pages = (int) ceil($total / max(1, $per));
    if ($pages <= 1) {
        return '';
    }
    $sep = strpos($base, '?') === false ? '?' : '&';
    $out = '<nav class="pn-pager" aria-label="Páginas">';
    if ($page > 1) {
        $out .= '<a href="' . h($base . $sep . 'page=' . ($page - 1)) . '">&larr; Anterior</a>';
    }
    $out .= '<span>Página ' . (int) $page . ' de ' . $pages . ' · ' . (int) $total . ' registos</span>';
    if ($page < $pages) {
        $out .= '<a href="' . h($base . $sep . 'page=' . ($page + 1)) . '">Seguinte &rarr;</a>';
    }
    return $out . '</nav>';
}

/** Início da página (com a barra lateral). $active: dashboard | subscribers | campaigns | import | settings */
function pn_head($title, $active, array $admin)
{
    $nav = [
        'dashboard'   => ['index.php', 'Painel', 'home'],
        'subscribers' => ['subscribers.php', 'Subscritores', 'users'],
        'campaigns'   => ['campaigns.php', 'Campanhas', 'send'],
        'import'      => ['import.php', 'Importar / Exportar', 'upload'],
        'settings'    => ['settings.php', 'Definições', 'settings'],
    ];
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="pt"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex, nofollow"><meta name="color-scheme" content="light">'
        . '<title>' . h($title) . ' · Newsletter TAX TALK</title>'
        . '<link rel="icon" href="/favicon.ico">'
        . '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&amp;display=swap">'
        . '<link rel="stylesheet" href="assets/painel.css?v=' . PN_ASSET_V . '">'
        . '<script src="assets/painel.js?v=' . PN_ASSET_V . '" defer></script>'
        . '</head><body class="pn" data-csrf="' . h(nl_csrf_token()) . '">'
        . '<a class="pn-skip" href="#conteudo">Saltar para o conteúdo</a>'
        . '<header class="pn-top"><button type="button" class="pn-burger" data-nav-toggle aria-label="Abrir menu" aria-expanded="false" aria-controls="pn-side">' . pn_icon('menu') . '</button>'
        . '<span class="pn-logo"><span>TAX</span> <b>TALK</b></span><span class="pn-top-t">' . h($title) . '</span></header>'
        . '<div class="pn-shell"><aside class="pn-side" id="pn-side">'
        . '<a class="pn-logo pn-logo--side" href="index.php"><span>TAX</span> <b>TALK</b><small>Newsletter</small></a><nav aria-label="Menu principal">';
    foreach ($nav as $key => $item) {
        echo '<a href="' . h($item[0]) . '"' . ($key === $active ? ' class="is-active" aria-current="page"' : '') . '>' . pn_icon($item[2]) . '<span>' . h($item[1]) . '</span></a>';
    }
    echo '</nav><div class="pn-user"><div class="pn-user-i"><strong>' . h($admin['name'] !== '' ? $admin['name'] : 'Administrador') . '</strong><span>' . h($admin['email']) . '</span></div>'
        . '<a class="pn-site" href="' . h(nl_url('/')) . '" target="_blank" rel="noopener">' . pn_icon('external') . '<span>Ver o site</span></a>'
        . '<form method="post" action="logout.php">' . nl_csrf_field() . '<button type="submit" class="pn-logout">' . pn_icon('logout') . '<span>Terminar sessão</span></button></form></div></aside>'
        . '<main class="pn-main" id="conteudo"><div class="pn-wrap">' . pn_flash_html();
}

function pn_foot()
{
    echo '</div></main></div></body></html>';
}

/** Página simples sem barra lateral (início de sessão, instalação). */
function pn_plain_head($title)
{
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="pt"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex, nofollow"><meta name="color-scheme" content="light">'
        . '<title>' . h($title) . ' · Newsletter TAX TALK</title><link rel="icon" href="/favicon.ico">'
        . '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&amp;display=swap">'
        . '<link rel="stylesheet" href="assets/painel.css?v=' . PN_ASSET_V . '">'
        . '</head><body class="pn pn-auth"><main class="pn-auth-card">'
        . '<span class="pn-logo pn-logo--auth"><span>TAX</span> <b>TALK</b></span><p class="pn-auth-sub">Painel da newsletter</p>';
}

function pn_plain_foot()
{
    echo '</main></body></html>';
}
