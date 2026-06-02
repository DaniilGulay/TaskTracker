<?php

declare(strict_types=1);

use App\Config\Database;
use App\Controller\TaskController;
use App\Controller\UserController;
use App\Http\JsonResponse;
use App\Repository\TaskRepository;
use App\Repository\UserRepository;
use Slim\Factory\AppFactory;

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/src/bootstrap.php';

$app = AppFactory::create();
$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();

$errorMiddleware = $app->addErrorMiddleware(true, true, true);
$errorMiddleware->setDefaultErrorHandler(function ($request, $exception) use ($app) {
    $response = $app->getResponseFactory()->createResponse();

    return JsonResponse::error('Internal server error', 500);
});

$pdo = Database::createConnection();
$userRepository = new UserRepository($pdo);
$taskRepository = new TaskRepository($pdo);
$userController = new UserController($userRepository);
$taskController = new TaskController($taskRepository, $userRepository);

$app->get('/', function ($request, $response) {
    $htmlPath = __DIR__ . '/index.html';
    if (!is_readable($htmlPath)) {
        return JsonResponse::error('Frontend not found', 404);
    }

    $response->getBody()->write((string) file_get_contents($htmlPath));

    return $response->withHeader('Content-Type', 'text/html; charset=utf-8');
});

$app->get('/users', [$userController, 'index']);
$app->get('/tasks', [$taskController, 'index']);
$app->post('/tasks', [$taskController, 'create']);
$app->get('/tasks/{task_id}', [$taskController, 'show']);
$app->put('/tasks/{task_id}', [$taskController, 'update']);
$app->delete('/tasks/{task_id}', [$taskController, 'delete']);

$app->run();
