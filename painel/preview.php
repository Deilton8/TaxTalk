<?php
require __DIR__ . '/../api/newsletter/lib/bootstrap.php';
nl_admin_require(true);
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit;
}
nl_csrf_check(true);
try {
    $raw  = isset($_POST['body_html']) && is_string($_POST['body_html']) ? $_POST['body_html'] : '';
    $subj = nl_one_line(isset($_POST['subject']) ? (string) $_POST['subject'] : '', 150);
    $pre  = nl_one_line(isset($_POST['preheader']) ? (string) $_POST['preheader'] : '', 180);
    $sub  = ['name' => 'Maria Silva', 'email' => 'maria@exemplo.com', 'token' => str_repeat('0', 40)];
    $body = nl_personalise(nl_style_html(nl_sanitize_html($raw)), $sub);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    echo nl_email_html($subj !== '' ? $subj : 'Pré-visualização', $pre, $body, nl_unsubscribe_url($sub));
} catch (Throwable $e) {
    nl_log('preview: ' . $e->getMessage());
    http_response_code(500);
    echo 'Erro ao gerar a pré-visualização.';
}
