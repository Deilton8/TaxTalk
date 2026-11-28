<?php
/** TAX TALK — Newsletter: limpeza do HTML do editor, modelo do e-mail, versão em texto e rastreio. */
if (!defined('NL_BOOT')) {
    http_response_code(403);
    exit;
}

// ---------- DOM ----------

/** Carrega um fragmento HTML dentro de um <div> raiz. */
function nl_dom_load($html)
{
    $prev = libxml_use_internal_errors(true);
    $doc  = new DOMDocument('1.0', 'UTF-8');
    $doc->loadHTML('<?xml encoding="UTF-8"><div>' . (string) $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);
    return $doc;
}

function nl_dom_root(DOMDocument $doc)
{
    $divs = $doc->getElementsByTagName('div');
    return $divs->length ? $divs->item(0) : null;
}

function nl_dom_inner(DOMNode $root)
{
    $doc = $root->ownerDocument;
    $out = '';
    foreach ($root->childNodes as $child) {
        $out .= $doc->saveHTML($child);
    }
    return $out;
}

/** Aceita só endereços absolutos com protocolos seguros. */
function nl_safe_url($url, array $schemes)
{
    $url = trim(preg_replace('/[\x00-\x20\x7F]+/', '', (string) $url));
    if ($url === '' || strlen($url) > 2000) {
        return '';
    }
    if (!preg_match('/^([a-z][a-z0-9+.\-]*):/i', $url, $m)) {
        return '';
    }
    return in_array(strtolower($m[1]), $schemes, true) ? $url : '';
}

function nl_allowed_tags()
{
    return ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'a', 'ul', 'ol', 'li', 'h2', 'h3', 'h4',
        'blockquote', 'hr', 'img', 'span', 'div'];
}

function nl_sanitize_children(DOMNode $node)
{
    $allowed = nl_allowed_tags();
    $drop    = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select',
        'link', 'meta', 'svg', 'math', 'head', 'title', 'noscript', 'video', 'audio', 'canvas', 'template'];

    $children = [];
    foreach ($node->childNodes as $c) {
        $children[] = $c;
    }
    foreach ($children as $c) {
        if ($c->nodeType === XML_TEXT_NODE) {
            continue;
        }
        if ($c->nodeType !== XML_ELEMENT_NODE) {
            $node->removeChild($c);   // comentários, instruções de processamento, etc.
            continue;
        }
        $name = strtolower($c->nodeName);
        if (in_array($name, $drop, true)) {
            $node->removeChild($c);
            continue;
        }
        if (!in_array($name, $allowed, true)) {
            // elemento desconhecido: mantém só o conteúdo
            nl_sanitize_children($c);
            while ($c->firstChild) {
                $node->insertBefore($c->firstChild, $c);
            }
            $node->removeChild($c);
            continue;
        }
        nl_sanitize_attributes($c);
        if ($name === 'img' && !$c->hasAttribute('src')) {
            $node->removeChild($c);
            continue;
        }
        nl_sanitize_children($c);
    }
}

function nl_sanitize_attributes(DOMElement $el)
{
    $name = strtolower($el->nodeName);
    $keep = [];
    if ($name === 'a') {
        $href = nl_safe_url($el->getAttribute('href'), ['http', 'https', 'mailto', 'tel']);
        if ($href !== '') {
            $keep['href'] = $href;
        }
    } elseif ($name === 'img') {
        $src = nl_safe_url($el->getAttribute('src'), ['https', 'http']);
        if ($src !== '') {
            $keep['src'] = $src;
            $keep['alt'] = mb_substr($el->getAttribute('alt'), 0, 200, 'UTF-8');
        }
    }
    $names = [];
    foreach ($el->attributes as $attr) {
        $names[] = $attr->nodeName;
    }
    foreach ($names as $n) {
        $el->removeAttribute($n);
    }
    foreach ($keep as $k => $v) {
        $el->setAttribute($k, $v);
    }
}

/** Limpa o HTML escrito no editor: só etiquetas e atributos seguros (sem scripts, formulários, eventos...). */
function nl_sanitize_html($html)
{
    $html = (string) $html;
    if (trim($html) === '') {
        return '';
    }
    $doc  = nl_dom_load($html);
    $root = nl_dom_root($doc);
    if ($root === null) {
        return '';
    }
    nl_sanitize_children($root);
    return trim(nl_dom_inner($root));
}

/** Aplica o estilo da marca em linha (os clientes de e-mail ignoram folhas de estilo externas). */
function nl_style_html($html)
{
    $doc  = nl_dom_load($html);
    $root = nl_dom_root($doc);
    if ($root === null) {
        return '';
    }
    $styles = [
        'p'          => 'margin:0 0 18px;font-size:16px;line-height:1.7;color:#334155;',
        'h2'         => 'margin:32px 0 12px;font-family:Georgia,\'Times New Roman\',serif;font-size:24px;line-height:1.25;font-weight:700;color:#0b1b2b;',
        'h3'         => 'margin:26px 0 10px;font-family:Georgia,\'Times New Roman\',serif;font-size:19px;line-height:1.3;font-weight:700;color:#0b1b2b;',
        'h4'         => 'margin:22px 0 8px;font-size:15px;line-height:1.4;font-weight:700;color:#0b1b2b;text-transform:uppercase;letter-spacing:.04em;',
        'a'          => 'color:#8a5e1f;font-weight:700;text-decoration:underline;',
        'ul'         => 'margin:0 0 18px;padding-left:22px;color:#334155;',
        'ol'         => 'margin:0 0 18px;padding-left:22px;color:#334155;',
        'li'         => 'margin:0 0 8px;font-size:16px;line-height:1.7;color:#334155;',
        'blockquote' => 'margin:0 0 18px;padding:6px 0 6px 18px;border-left:4px solid #c99550;color:#475569;font-style:italic;font-size:16px;line-height:1.7;',
        'hr'         => 'border:0;border-top:1px solid #e2e8f0;margin:28px 0;',
        'img'        => 'display:block;max-width:100%;height:auto;border:0;border-radius:12px;margin:0 0 18px;',
    ];
    foreach ($styles as $tag => $css) {
        foreach ($root->getElementsByTagName($tag) as $el) {
            $el->setAttribute('style', $css);
        }
    }
    return nl_dom_inner($root);
}

/** Versão em texto simples (alternativa ao HTML). */
function nl_html_to_text($html)
{
    $t = preg_replace('/<(script|style)\b.*?<\/\1>/is', '', (string) $html);
    $t = preg_replace_callback('/<a\b[^>]*href="([^"]*)"[^>]*>(.*?)<\/a>/is', function ($m) {
        $url   = html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
        $label = trim(strip_tags($m[2]));
        if ($label === '' || $label === $url || strpos($url, 'mailto:') === 0) {
            return $label !== '' ? $label : $url;
        }
        return $label . ' (' . $url . ')';
    }, $t);
    $t = preg_replace('/<\s*br\s*\/?>/i', "\n", $t);
    $t = preg_replace('/<li\b[^>]*>/i', '- ', $t);
    $t = preg_replace('/<\/(p|div|h[1-6]|blockquote|ul|ol)>/i', "\n\n", $t);
    $t = preg_replace('/<\/li>/i', "\n", $t);
    $t = strip_tags($t);
    $t = html_entity_decode($t, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $t = preg_replace("/[ \t]+\n/", "\n", $t);
    $t = preg_replace("/\n{3,}/", "\n\n", $t);
    return trim((string) $t);
}

// ---------- Modelo do e-mail ----------

/** Botão dourado compatível com os clientes de e-mail. */
function nl_button_html($url, $label)
{
    return '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:8px 0 22px;"><tr>'
        . '<td align="center" bgcolor="#0b1b2b" style="border-radius:999px;">'
        . '<a href="' . h($url) . '" style="display:inline-block;padding:14px 30px;font-family:Arial,Helvetica,sans-serif;font-size:14px;font-weight:700;color:#ffffff;text-decoration:none;border-radius:999px;border:1px solid #c99550;">'
        . h($label) . '</a></td></tr></table>';
}

/**
 * Página HTML completa do e-mail.
 * $bodyHtml já deve estar limpo e estilizado. $unsubUrl vazio = e-mail transaccional (sem rodapé de cancelamento).
 */
function nl_email_html($subject, $preheader, $bodyHtml, $unsubUrl = '')
{
    $site   = (string) nl_cfg('site_url');
    $footer = h(nl_footer_text());
    $pre    = $preheader !== ''
        ? '<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:#f4f5f7;font-size:1px;line-height:1px;">' . h($preheader) . str_repeat('&nbsp;&zwnj;', 30) . '</div>'
        : '';

    if ($unsubUrl !== '') {
        $why = 'Recebe este e-mail porque subscreveu a newsletter do TAX TALK em ' . h(parse_url($site, PHP_URL_HOST)) . '.<br>'
            . '<a href="' . h($unsubUrl) . '" style="color:#8a5e1f;text-decoration:underline;">Cancelar subscrição</a>'
            . ' &nbsp;·&nbsp; <a href="' . h(nl_url('politica-de-privacidade/')) . '" style="color:#8a5e1f;text-decoration:underline;">Política de Privacidade</a>';
    } else {
        $why = 'Esta é uma mensagem automática do TAX TALK. Se não foi você a pedi-la, ignore-a: não será feita qualquer alteração.';
    }

    return '<!DOCTYPE html><html lang="pt"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="color-scheme" content="light"><meta name="supported-color-schemes" content="light">'
        . '<title>' . h($subject) . '</title></head>'
        . '<body style="margin:0;padding:0;background:#f4f5f7;">' . $pre
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f4f5f7;"><tr><td align="center" style="padding:28px 12px;">'
        . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;background:#ffffff;border-radius:18px;overflow:hidden;border:1px solid #e2e8f0;">'
        . '<tr><td style="background:#0b1b2b;padding:30px 36px 26px;border-bottom:4px solid #c99550;">'
        . '<a href="' . h($site) . '" style="text-decoration:none;"><span style="font-family:Georgia,\'Times New Roman\',serif;font-size:30px;font-weight:700;letter-spacing:.5px;color:#ffffff;">TAX <span style="color:#c99550;">TALK</span></span></a>'
        . '<div style="margin-top:6px;font-family:Arial,Helvetica,sans-serif;font-size:10px;font-weight:700;letter-spacing:2.4px;text-transform:uppercase;color:#c99550;">Conhecimento que impulsiona neg&oacute;cios</div>'
        . '</td></tr>'
        . '<tr><td style="padding:34px 36px 18px;font-family:Arial,Helvetica,sans-serif;font-size:16px;line-height:1.7;color:#334155;">' . $bodyHtml . '</td></tr>'
        . '<tr><td style="padding:22px 36px 28px;background:#f8fafc;border-top:1px solid #e2e8f0;font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:1.8;color:#64748b;">'
        . '<strong style="color:#0b1b2b;">' . $footer . '</strong><br>' . $why
        . '</td></tr></table></td></tr></table></body></html>';
}

function nl_email_text($bodyHtml, $unsubUrl = '')
{
    $text = nl_html_to_text($bodyHtml) . "\n\n-- \n" . nl_footer_text() . "\n";
    if ($unsubUrl !== '') {
        $text .= 'Cancelar subscrição: ' . $unsubUrl . "\n";
    }
    return $text;
}

/** Substitui {{nome}}, {{saudacao}} e {{email}} no conteúdo. */
function nl_personalise($html, array $sub)
{
    $first = nl_first_name(isset($sub['name']) ? $sub['name'] : '');
    return strtr((string) $html, [
        '{{nome}}'     => h($first),
        '{{saudacao}}' => $first !== '' ? 'Olá ' . h($first) . ',' : 'Olá,',
        '{{email}}'    => h(isset($sub['email']) ? $sub['email'] : ''),
    ]);
}

/** Troca as ligações por ligações rastreadas e acrescenta o pixel de abertura. */
function nl_track_html($html, $deliveryId)
{
    $d = (int) $deliveryId;
    $html = preg_replace_callback('/(<a\b[^>]*?\bhref=")(https?:\/\/[^"]+)(")/i', function ($m) use ($d) {
        $url = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
        if (strpos($url, '/api/newsletter/unsubscribe.php') !== false) {
            return $m[0];
        }
        $link = nl_url('api/newsletter/click.php') . '?d=' . $d . '&u=' . nl_b64u_enc($url)
            . '&s=' . nl_sign_short('c|' . $d . '|' . $url);
        return $m[1] . h($link) . $m[3];
    }, (string) $html);

    $pixel = '<img src="' . h(nl_url('api/newsletter/open.php') . '?d=' . $d . '&s=' . nl_sign_short('o|' . $d))
        . '" width="1" height="1" alt="" style="display:block;border:0;width:1px;height:1px;">';
    return str_replace('</body>', $pixel . '</body>', $html);
}
