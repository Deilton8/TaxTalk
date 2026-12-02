<?php
namespace App\Core;

abstract class Controller
{
    protected function view($template, array $data = [], $layout = 'layouts/main')
    {
        View::render($template, $data, $layout);
    }

    protected function json(array $data, $code = 200)
    {
        http_response_code((int) $code);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    protected function redirect($path)
    {
        header('Location: ' . (preg_match('#^https?://#', (string) $path) ? $path : url($path)));
        exit;
    }

    protected function notFound($message = 'A página que procura não existe ou foi removida.')
    {
        http_response_code(404);
        View::render('errors/error', ['code' => 404, 'message' => $message]);
        exit;
    }

    protected function flash($type, $message)
    {
        Session::flash($type, $message);
    }

    /** Guarda os valores do formulário para os repor após um erro. */
    protected function keepOld(array $values)
    {
        Session::set('old', $values);
    }
}
