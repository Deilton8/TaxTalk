<?php
return [
    ['GET',  '/pedido/{ref}/{token}', 'Tickets\Controllers\TicketController@order'],
    ['POST', '/pedido/{ref}/{token}/reenviar', 'Tickets\Controllers\TicketController@resend'],
    ['GET',  '/bilhete/{code}', 'Tickets\Controllers\TicketController@show'],
];
