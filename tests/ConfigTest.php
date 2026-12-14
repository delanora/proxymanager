<?php

declare(strict_types=1);

use App\Config;

/** @var T $t */

$t->test('config lê caminho com ponto e usa padrão', function (T $t): void {
    $c = Config::fromArrays(['squid' => ['access_log' => '/x.log']], []);
    $t->eq('/x.log', $c->get('squid.access_log'));
    $t->eq('padrao', $c->get('squid.nao_existe', 'padrao'));
});

$t->test('segredo no config.php impede a aplicação de subir', function (T $t): void {
    try {
        Config::fromArrays(['app' => ['key' => 'abc']], []);
        $t->true(false, 'deveria ter falhado');
    } catch (RuntimeException $e) {
        $t->true(str_contains($e->getMessage(), 'APP_KEY'));
    }
});

$t->test('segredo vem do .env', function (T $t): void {
    $c = Config::fromArrays([], ['APP_KEY' => 'xyz']);
    $t->eq('xyz', $c->get('app.key'));
});
