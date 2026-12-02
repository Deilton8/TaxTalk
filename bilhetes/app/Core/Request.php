<?php
namespace App\Core;

class Request
{
    public $method = 'GET';
    public $path = '/';
    public $query = [];
    public $body = [];
    private static $base = null;

    /** Pasta onde a aplicação está instalada (ex.: "/bilhetes"), sem barra final. */
    public static function basePath()
    {
        if (self::$base === null) {
            $dir = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php')));
            self::$base = ($dir === '/' || $dir === '.') ? '' : rtrim($dir, '/');
        }
        return self::$base;
    }

    public static function capture()
    {
        $r = new self();
        $r->method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        $base = self::basePath();
        if ($base !== '' && strpos($path, $base) === 0) {
            $path = substr($path, strlen($base));
        }
        $path = '/' . trim(rawurldecode($path), '/');
        if (substr($path, 0, 10) === '/index.php') {
            $path = '/' . ltrim(substr($path, 10), '/');
        }
        $r->path  = $path;
        $r->query = $_GET;
        if (stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== false) {
            $raw  = (string) file_get_contents('php://input', false, null, 0, 65536);
            $data = json_decode($raw, true);
            $r->body = is_array($data) ? $data : [];
        } else {
            $r->body = $_POST;
            if (!$r->body && $r->method === 'POST') {   // callbacks que enviam JSON sem o cabeçalho certo
                $raw  = trim((string) file_get_contents('php://input', false, null, 0, 65536));
                $data = ($raw !== '' && $raw[0] === '{') ? json_decode($raw, true) : null;
                if (is_array($data)) {
                    $r->body = $data;
                }
            }
        }
        return $r;
    }

    public function isJson()
    {
        return stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== false
            || stripos((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false;
    }

    /** Valor de texto vindo do corpo ou do endereço. */
    public function input($key, $default = '')
    {
        if (isset($this->body[$key]) && is_scalar($this->body[$key])) {
            return trim((string) $this->body[$key]);
        }
        if (isset($this->query[$key]) && is_scalar($this->query[$key])) {
            return trim((string) $this->query[$key]);
        }
        return $default;
    }

    /** Valor do corpo que pode ser um array (ex.: qty[3]=2). */
    public function arr($key)
    {
        return (isset($this->body[$key]) && is_array($this->body[$key])) ? $this->body[$key] : [];
    }
}
