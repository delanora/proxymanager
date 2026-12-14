#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Comandos de administração pela linha de comando (uso no servidor).
 *
 *   php bin/console.php migrate
 */

use App\Config;
use App\Database\Migrator;
use App\Services;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require dirname(__DIR__) . '/vendor/autoload.php';

$app = new Services(Config::load(getenv('PROXYMANAGER_CONFIG') ?: '/etc/proxymanager/config.php'));
date_default_timezone_set((string) $app->config->get('app.timezone', 'America/Sao_Paulo'));

$cmd = $argv[1] ?? '';

$fail = static function (string $msg): never {
    fwrite(STDERR, "ERRO: {$msg}\n");
    exit(1);
};

try {
    switch ($cmd) {
        case 'migrate':
            $done = (new Migrator($app->db(), dirname(__DIR__) . '/database/migrations'))->run();
            echo $done ? 'Aplicadas: ' . implode(', ', $done) . "\n" : "Nenhuma migration pendente.\n";
            break;

        default:
            $fail("comando desconhecido: '{$cmd}'. Veja o cabeçalho de bin/console.php.");
    }
} catch (Throwable $e) {
    $fail($e->getMessage());
}
