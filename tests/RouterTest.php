<?php

declare(strict_types=1);

use App\Http\Router;

/** @var T $t */

$t->test('router encontra rota e recusa método errado', function (T $t): void {
    $r = new Router();
    $r->get('/health', ['X', 'y']);
    $t->eq(Router::FOUND, $r->match('GET', '/health')['status']);
    $t->eq(Router::FOUND, $r->match('HEAD', '/health/')['status']);
    $t->eq(Router::METHOD_NOT_ALLOWED, $r->match('POST', '/health')['status']);
    $t->eq(Router::NOT_FOUND, $r->match('GET', '/nada')['status']);
});
