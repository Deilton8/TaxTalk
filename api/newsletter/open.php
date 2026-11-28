<?php
/** TAX TALK — Newsletter: pixel de abertura (imagem 1x1 transparente). */
require __DIR__ . '/lib/bootstrap.php';

header('Content-Type: image/gif');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Robots-Tag: noindex');

$d = (int) ($_GET['d'] ?? 0);
$s = (string) ($_GET['s'] ?? '');
if ($d > 0 && hash_equals(nl_sign_short('o|' . $d), $s)) {
    try {
        nl_db()->prepare('UPDATE nl_deliveries SET open_count = open_count + 1, opened_at = COALESCE(opened_at, ?) WHERE id = ?')
            ->execute([nl_now(), $d]);
    } catch (Throwable $e) {
        nl_log('open: ' . $e->getMessage());
    }
}
echo base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
