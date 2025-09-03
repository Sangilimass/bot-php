<?php
/**
 * Vercel serverless entry point.
 * Loads Laravel’s public/index.php but keeps the Vercel directory layout.
 */
$root = __DIR__ . '/../src/Laravel';
require_once $root . '/vendor/autoload.php';
$app = require_once $root . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle(
    $request = Illuminate\Http\Request::capture()
);
$response->send();
$kernel->terminate($request, $response);