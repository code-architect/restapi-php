<?php

/*
|--------------------------------------------------------------------------
| Application Entry Point
|--------------------------------------------------------------------------
| All HTTP requests are funnelled through this file by the web server's
| rewrite rules. From here we boot the application and dispatch.
*/

define('BASE_PATH', dirname(__DIR__));

// Composer autoloader (PSR-4 for Core\ and App\)
require BASE_PATH . '/vendor/autoload.php';

// Load environment variables from .env
$dotenv = Dotenv\Dotenv::createImmutable(BASE_PATH);
$dotenv->safeLoad();

// CORS headers — adjust origin as needed for production
header('Access-Control-Allow-Origin: ' . ($_ENV['CORS_ORIGIN'] ?? '*'));
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Content-Type: application/json');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Boot and run
$app = new Core\Application();

require BASE_PATH . '/routes/api.php';

$app->run();
