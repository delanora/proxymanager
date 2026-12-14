<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\ContaController;
use App\Controllers\HealthController;
use App\Controllers\InicioController;

/** @var App\Http\Router $router */

$router->get('/health', [HealthController::class, 'index']);

$router->get('/login', [AuthController::class, 'form']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout']);

$router->get('/', [InicioController::class, 'index']);

$router->get('/conta/senha', [ContaController::class, 'senhaForm']);
$router->post('/conta/senha', [ContaController::class, 'senha']);
