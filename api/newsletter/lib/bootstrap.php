<?php
/**
 * TAX TALK — Newsletter: arranque comum.
 * Carregado por todos os ficheiros públicos (api/newsletter/*.php) e pelo painel (painel/*.php).
 * Compatível com PHP 7.2 ou superior. Requer as extensões pdo_mysql, mbstring e dom (habituais) e uma base de dados MySQL/MariaDB.
 */
if (!defined('NL_BOOT')) {
    define('NL_BOOT', true);
}

ini_set('display_errors', '0');   // nunca mostrar erros PHP ao visitante
error_reporting(E_ALL);
mb_internal_encoding('UTF-8');
date_default_timezone_set('UTC'); // a base de dados guarda sempre UTC

$GLOBALS['NL_CONFIG'] = require dirname(__DIR__) . '/config.php';

foreach (['util', 'db', 'render', 'mailer', 'subscribers', 'campaigns', 'auth'] as $nl_part) {
    require_once __DIR__ . '/' . $nl_part . '.php';
}
unset($nl_part);
