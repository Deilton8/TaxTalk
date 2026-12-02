<?php
return [
    ['GET',  '/admin/login', 'Admin\Controllers\AuthController@loginForm'],
    ['POST', '/admin/login', 'Admin\Controllers\AuthController@login'],
    ['POST', '/admin/logout', 'Admin\Controllers\AuthController@logout'],
    ['GET',  '/admin/setup', 'Admin\Controllers\AuthController@setupForm'],
    ['POST', '/admin/setup', 'Admin\Controllers\AuthController@setup'],

    ['GET',  '/admin', 'Admin\Controllers\DashboardController@index', ['auth' => 'staff']],

    ['GET',  '/admin/eventos', 'Admin\Controllers\EventsController@index', ['auth' => 'admin']],
    ['GET',  '/admin/eventos/novo', 'Admin\Controllers\EventsController@form', ['auth' => 'admin']],
    ['GET',  '/admin/eventos/{id}/editar', 'Admin\Controllers\EventsController@form', ['auth' => 'admin']],
    ['POST', '/admin/eventos/guardar', 'Admin\Controllers\EventsController@save', ['auth' => 'admin']],
    ['POST', '/admin/eventos/{id}/apagar', 'Admin\Controllers\EventsController@delete', ['auth' => 'admin']],
    ['POST', '/admin/eventos/{id}/bilhetes', 'Admin\Controllers\EventsController@saveType', ['auth' => 'admin']],
    ['POST', '/admin/eventos/{id}/bilhetes/{tid}/apagar', 'Admin\Controllers\EventsController@deleteType', ['auth' => 'admin']],

    ['GET',  '/admin/pedidos', 'Admin\Controllers\OrdersController@index', ['auth' => 'admin']],
    ['GET',  '/admin/pedidos/{id}', 'Admin\Controllers\OrdersController@show', ['auth' => 'admin']],
    ['POST', '/admin/pedidos/{id}/accao', 'Admin\Controllers\OrdersController@action', ['auth' => 'admin']],

    ['GET',  '/admin/portaria', 'Admin\Controllers\CheckinController@index', ['auth' => 'staff']],
    ['POST', '/admin/portaria/validar', 'Admin\Controllers\CheckinController@validate', ['auth' => 'staff']],

    ['GET',  '/admin/exportar', 'Admin\Controllers\ReportsController@export', ['auth' => 'admin']],

    ['GET',  '/admin/definicoes', 'Admin\Controllers\SettingsController@index', ['auth' => 'admin']],
    ['POST', '/admin/definicoes/senha', 'Admin\Controllers\SettingsController@password', ['auth' => 'admin']],
    ['POST', '/admin/definicoes/utilizadores', 'Admin\Controllers\SettingsController@addUser', ['auth' => 'admin']],
    ['POST', '/admin/definicoes/utilizadores/{id}/estado', 'Admin\Controllers\SettingsController@toggleUser', ['auth' => 'admin']],
    ['POST', '/admin/definicoes/teste-email', 'Admin\Controllers\SettingsController@testMail', ['auth' => 'admin']],
    ['POST', '/admin/definicoes/teste-mpesa', 'Admin\Controllers\SettingsController@testMpesa', ['auth' => 'admin']],
];
