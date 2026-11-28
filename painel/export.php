<?php
require __DIR__ . '/../api/newsletter/lib/bootstrap.php';
nl_admin_require();
try {
    $f = [
        'q'       => isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '',
        'status'  => isset($_GET['status']) && is_string($_GET['status']) ? trim($_GET['status']) : '',
        'profile' => isset($_GET['profile']) && is_string($_GET['profile']) ? trim($_GET['profile']) : '',
    ];
    nl_sub_export($f);
} catch (Throwable $e) {
    nl_log('export: ' . $e->getMessage());
    http_response_code(500);
    exit('Erro de sistema.');
}
