<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Hostinger: suchana.bd//admin/login must redirect before routing 404s.
// Note: parse_url('//admin/login') treats it as a host — do not use parse_url here.
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$pathPart = explode('?', $requestUri, 2)[0];
if (str_contains($pathPart, '//')) {
    $normalized = '/'.trim((string) preg_replace('#/+#', '/', $pathPart), '/');
    $query = explode('?', $requestUri, 2)[1] ?? null;
    header('Location: '.$normalized.($query ? '?'.$query : ''), true, 301);
    exit;
}

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
