<?php

use Core\Response;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
| Register all application routes here. Routes are matched in the order
| they are defined. Supports: get, post, put, patch, delete.
|
| Closures:    $app->router->get('/path', function () { ... });
| Controllers: $app->router->get('/path', 'ControllerName@method');
| Parameters:  $app->router->get('/path/{id}', 'ControllerName@show');
*/

// Health check
$app->router->get('/', function () {
    return Response::json([
        'name'    => env('APP_NAME', 'PHP REST API'),
        'version' => '1.0.0',
        'status'  => 'running',
    ]);
});

// Users resource
$app->router->get('/users',          'UserController@index');
$app->router->get('/users/{id}',     'UserController@show');
$app->router->post('/users',         'UserController@store');
$app->router->put('/users/{id}',     'UserController@update');
$app->router->patch('/users/{id}',   'UserController@update');
$app->router->delete('/users/{id}',  'UserController@destroy');
