<?php
return [
    ['POST', '/comprar', 'Checkout\Controllers\CheckoutController@cart'],
    ['GET',  '/checkout', 'Checkout\Controllers\CheckoutController@form'],
    ['POST', '/checkout', 'Checkout\Controllers\CheckoutController@submit'],
];
