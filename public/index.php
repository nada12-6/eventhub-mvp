<?php
declare(strict_types=1);

session_start();

spl_autoload_register(function (string $class): void {
    $map = [
        'Core\\' => dirname(__DIR__) . '/core/',
        'App\\' => dirname(__DIR__) . '/app/',
        'Mail\\' => dirname(__DIR__) . '/mail/',
    ];
    foreach ($map as $prefix => $base) {
        if (str_starts_with($class, $prefix)) {
            $file = $base . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) {
                require $file;
            }
        }
    }
});

$router = new Core\Router();
$router->get('/', [App\Controllers\EventController::class, 'index']);
$router->post('/auth/login', [App\Controllers\EventController::class, 'demoLogin']);
$router->get('/dashboard', [App\Controllers\EventController::class, 'dashboard']);
$router->get('/events/create', [App\Controllers\EventController::class, 'createForm']);
$router->post('/events/create', [App\Controllers\EventController::class, 'create']);
$router->post('/events/register', [App\Controllers\EventController::class, 'register']);
$router->get('/events/unsubscribe', [App\Controllers\EventController::class, 'unsubscribe']);
$router->post('/api/events', [App\Controllers\ApiController::class, 'events']);
$router->get('/api/stats', [App\Controllers\ApiController::class, 'stats']);
$router->get('/pdf/ticket/{id}', [App\Controllers\PdfController::class, 'ticket']);
$router->get('/pdf/report/{id}', [App\Controllers\PdfController::class, 'report']);
$router->dispatch();
