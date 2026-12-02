<?php
namespace App\Core;

class Config
{
    private static $data = [];

    public static function load($file)
    {
        self::$data = require $file;
    }

    /** Lê "grupo.chave" (ex.: mpesa.api_key). */
    public static function get($path, $default = null)
    {
        $v = self::$data;
        foreach (explode('.', (string) $path) as $k) {
            if (is_array($v) && array_key_exists($k, $v)) {
                $v = $v[$k];
            } else {
                return $default;
            }
        }
        return $v;
    }
}
