<?php
return [
    ['GET',  '/pagamento/{ref}/{token}', 'Payments\Controllers\PaymentController@page'],
    ['POST', '/pagamento/{ref}/{token}/iniciar', 'Payments\Controllers\PaymentController@start'],
    ['GET',  '/pagamento/{ref}/{token}/estado', 'Payments\Controllers\PaymentController@status'],
    // chamado pela M-Pesa (modo assíncrono): protegido por segredo no endereço, sem CSRF
    ['POST', '/pagamento/callback/{secret}', 'Payments\Controllers\PaymentController@callback', ['csrf' => false]],
];
