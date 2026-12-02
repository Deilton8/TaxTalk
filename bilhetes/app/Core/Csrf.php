<?php
namespace App\Core;

class Csrf
{
    public static function token()
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(24));
        }
        return $_SESSION['_csrf'];
    }

    /** Termina o pedido (400) se o token não corresponder. Aceita o campo "_csrf" ou o cabeçalho X-CSRF-Token. */
    public static function check(Request $req)
    {
        $sent = isset($req->body['_csrf']) && is_string($req->body['_csrf'])
            ? $req->body['_csrf']
            : (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if ($sent === '' || !hash_equals(self::token(), $sent)) {
            http_response_code(400);
            if ($req->isJson()) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => false, 'error' => 'Pedido inválido ou expirado. Actualize a página e tente novamente.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            View::render('errors/error', ['code' => 400, 'message' => 'Pedido inválido ou expirado. Volte atrás, actualize a página e tente novamente.']);
            exit;
        }
    }
}
