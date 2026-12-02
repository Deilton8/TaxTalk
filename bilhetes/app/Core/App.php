<?php
namespace App\Core;

/** Núcleo da aplicação: carrega a configuração, os módulos (ficheiro routes.php de cada pasta em app/Modules) e despacha o pedido. */
class App
{
    public static function run()
    {
        $configFile = BL_ROOT . '/config.php';
        if (!is_file($configFile)) {
            http_response_code(500);
            exit('Falta o ficheiro config.php.');
        }
        Config::load($configFile);
        Session::start();

        $router = new Router();
        foreach (glob(BL_APP . '/Modules/*/routes.php') as $file) {
            foreach ((array) require $file as $r) {
                $router->add($r[0], $r[1], $r[2], isset($r[3]) ? $r[3] : []);
            }
        }

        $req = Request::capture();
        header('X-Content-Type-Options: nosniff');
        try {
            $router->dispatch($req);
        } catch (\Throwable $e) {
            Log::write('erro: ' . get_class($e) . ': ' . $e->getMessage() . ' em ' . basename($e->getFile()) . ':' . $e->getLine());
            if (!headers_sent()) {
                http_response_code(500);
            }
            if ($req->isJson()) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => false, 'error' => 'Ocorreu um erro inesperado. Tente novamente dentro de instantes.'], JSON_UNESCAPED_UNICODE);
                return;
            }
            $msg = get_class($e) === 'RuntimeException'
                ? 'Erro de instalação: ' . $e->getMessage()
                : 'Ocorreu um erro inesperado. Tente novamente dentro de instantes.';
            // limpa saída parcial
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            View::render('errors/error', ['code' => 500, 'message' => $msg]);
        }
    }
}
