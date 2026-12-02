<?php
return [
    ['GET', '/', 'Events\Controllers\EventController@index'],
    ['GET', '/evento/{slug}', 'Events\Controllers\EventController@show'],
];
