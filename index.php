<?php

session_start();

$config = require __DIR__ . '/config.php';
date_default_timezone_set($config['app']['timezone'] ?? 'UTC');

require __DIR__ . '/app/Core/helpers.php';
require __DIR__ . '/app/Core/Database.php';
require __DIR__ . '/app/Core/Controller.php';
require __DIR__ . '/app/Core/Csrf.php';
require __DIR__ . '/app/Core/Logger.php';
require __DIR__ . '/app/Core/RateLimiter.php';
require __DIR__ . '/app/Models/User.php';
require __DIR__ . '/app/Controllers/HomeController.php';
require __DIR__ . '/app/Controllers/AuthController.php';

set_exception_handler(function (Throwable $exception) use ($config) {
    Logger::error('Unhandled exception', [
        'message' => $exception->getMessage(),
        'file' => $exception->getFile(),
        'line' => $exception->getLine(),
    ]);

    http_response_code(500);

    if ($config['app']['debug'] ?? false) {
        echo '<pre>' . htmlspecialchars((string) $exception, ENT_QUOTES, 'UTF-8') . '</pre>';
        return;
    }

    echo 'Server error.';
});

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));

if ($scriptDir !== '/' && $scriptDir !== '.' && strpos($uri, $scriptDir) === 0) {
    $uri = substr($uri, strlen($scriptDir));
}

$path = '/' . trim($uri, '/');
$path = $path === '/' ? '/' : rtrim($path, '/');

Logger::info('Request received', [
    'method' => $method,
    'path' => $path,
    'ip' => request_ip(),
    'user_id' => current_user()['id'] ?? null,
]);

$routes = [
    'GET' => [
        '/' => [HomeController::class, 'index'],
        '/register' => [AuthController::class, 'showRegister'],
        '/login' => [AuthController::class, 'showLogin'],
        '/change-password' => [AuthController::class, 'showChangePassword'],
        '/logout' => [AuthController::class, 'logout'],
    ],
    'POST' => [
        '/register' => [AuthController::class, 'register'],
        '/login' => [AuthController::class, 'login'],
        '/change-password' => [AuthController::class, 'changePassword'],
    ],
];

if (!isset($routes[$method][$path])) {
    http_response_code(404);
    view('home/404', ['title' => 'Page Not Found']);
    exit;
}

[$controllerClass, $action] = $routes[$method][$path];
$controller = new $controllerClass();
$controller->$action();
