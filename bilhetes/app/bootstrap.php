<?php
/** TAX TALK — Bilhetes: arranque. PHP 7.4+ (recomendado 8.1+). Extensões: pdo_mysql, mbstring, openssl, curl. */
define('BL_APP', __DIR__);
define('BL_ROOT', dirname(__DIR__));
define('BL_ASSET_V', '1');

ini_set('display_errors', '0');
error_reporting(E_ALL);
mb_internal_encoding('UTF-8');
date_default_timezone_set('UTC');   // tudo é guardado em UTC

spl_autoload_register(function ($class) {
    if (strpos($class, 'App\\') !== 0) {
        return;
    }
    $file = BL_APP . '/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require BL_APP . '/Core/helpers.php';
