<?php

declare(strict_types=1);

use App\Controllers\HealthController;
use App\Controllers\InicioController;

/** @var App\Http\Router $router */

$router->get('/health', [HealthController::class, 'index']);
$router->get('/', [InicioController::class, 'index']);
