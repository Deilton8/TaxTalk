<?php
namespace App\Core;

class Log
{
    public static function write($msg)
    {
        $dir = BL_ROOT . '/storage';
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        $file = $dir . '/bilhetes.log';
        if (is_file($file) && @filesize($file) > 2097152) {
            @rename($file, $file . '.1');
        }
        @file_put_contents($file, gmdate('Y-m-d H:i:s') . ' ' . preg_replace('/\s+/', ' ', (string) $msg) . "\n", FILE_APPEND | LOCK_EX);
    }
}
