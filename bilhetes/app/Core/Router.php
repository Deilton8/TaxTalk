<?php
namespace App\Core;

class Router
{
    private $routes = [];

    /** $handler = "Modulo\Controllers\NomeController@accao" (relativo a App\Modules\). */
    public function add($method, $pattern, $handler, array $opts = [])
    {
        $regex = preg_replace_callback('/\{(\w+)\}/', function ($m) {
            return '(?P<' . $m[1] . '>[^/]+)';
        }, str_replace('/', '\/', $pattern));
        $this->routes[] = [strtoupper($method), '#^' . str_replace('\/', '/', $regex) . '$#u', $handler, $opts];
    }

    public function dispatch(Request $req)
    {
        $pathMatched = false;
        foreach ($this->routes as $route) {
            list($method, $regex, $handler, $opts) = $route;
            if (!preg_match($regex, $req->path, $m)) {
                continue;
            }
            $pathMatched = true;
            if ($method !== $req->method) {
                continue;
            }
            $params = [];
            foreach ($m as $k => $v) {
                if (is_string($k)) {
                    $params[$k] = $v;
                }
            }
            // proteção CSRF em todos os pedidos POST (excepto os marcados com csrf => false)
            if ($req->method === 'POST' && (!isset($opts['csrf']) || $opts['csrf'] !== false)) {
                Csrf::check($req);
            }
            // acesso restrito
            if (!empty($opts['auth'])) {
                Auth::guard($opts['auth'], $req);
            }
            list($class, $action) = explode('@', $handler, 2);
            $fqcn = 'App\\Modules\\' . $class;
            if (!class_exists($fqcn) || !method_exists($fqcn, $action)) {
                throw new \RuntimeException('Controlador não encontrado: ' . $handler);
            }
            $controller = new $fqcn();
            $controller->$action($req, $params);
            return;
        }
        if ($pathMatched) {
            http_response_code(405);
            header('Allow: GET, POST');
            View::render('errors/error', ['code' => 405, 'message' => 'Método não permitido.']);
            return;
        }
        http_response_code(404);
        View::render('errors/error', ['code' => 404, 'message' => 'A página que procura não existe ou foi removida.']);
    }
}
