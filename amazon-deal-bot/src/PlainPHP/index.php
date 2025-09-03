<?php
// File: src/PlainPHP/index.php
require_once __DIR__ . '/vendor/autoload.php';

use Monolog\Logger;
use Monolog\Handler\StreamHandler;

// Simple router
$request = $_SERVER['REQUEST_URI'];
$method = $_SERVER['REQUEST_METHOD'];

switch ($request) {
    case '/webhook/apify':
        if ($method === 'POST') {
            $controller = new \App\WebhookController();
            $controller->handle();
        }
        break;
    case '/health':
        echo json_encode(['status' => 'ok', 'timestamp' => time()]);
        break;
    default:
        http_response_code(404);
        echo 'Not Found';
}