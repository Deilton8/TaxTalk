<?php
/** TAX TALK — Newsletter: regista o clique e redirecciona (só para ligações assinadas por este sistema). */
require __DIR__ . '/lib/bootstrap.php';

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
header('Referrer-Policy: no-referrer');

$d   = (int) ($_GET['d'] ?? 0);
$url = nl_b64u_dec((string) ($_GET['u'] ?? ''));
$s   = (string) ($_GET['s'] ?? '');

$target = nl_url('/');
if ($d > 0 && $url !== '' && preg_match('#^https?://#i', $url) && hash_equals(nl_sign_short('c|' . $d . '|' . $url), $s)) {
    $target = $url;
    try {
        $db  = nl_db();
        $now = nl_now();
        $st  = $db->prepare('SELECT campaign_id FROM nl_deliveries WHERE id = ?');
        $st->execute([$d]);
        $cid = $st->fetchColumn();
        if ($cid) {
            $db->prepare('INSERT INTO nl_clicks (delivery_id, campaign_id, url, clicked_at) VALUES (?, ?, ?, ?)')
                ->execute([$d, (int) $cid, mb_substr($url, 0, 1000, 'UTF-8'), $now]);
            $db->prepare('UPDATE nl_deliveries SET clicked_at = COALESCE(clicked_at, ?), opened_at = COALESCE(opened_at, ?) WHERE id = ?')
                ->execute([$now, $now, $d]);
        }
    } catch (Throwable $e) {
        nl_log('click: ' . $e->getMessage());
    }
}
header('Location: ' . $target, true, 302);
