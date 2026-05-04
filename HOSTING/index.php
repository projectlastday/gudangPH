<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', '0');

$corePath = __DIR__.'/Gudang_PH host';

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = $corePath.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require $corePath.'/vendor/autoload.php';

// Bootstrap Laravel and handle the request...
(require_once $corePath.'/bootstrap/app.php')
    ->handleRequest(Request::capture());
