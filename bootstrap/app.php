<?php

declare(strict_types=1);

use App\Config;
use App\Http\Response;
use App\Http\Router;
use App\Services;

require dirname(__DIR__) . '/vendor/autoload.php';

// Erros nunca são exibidos ao usuário; vão para o log do PHP-FPM.
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(static function (Throwable $e): void {
    error_log(sprintf('[proxymanager] %s: %s em %s:%d', $e::class, $e->getMessage(), $e->getFile(), $e->getLine()));
    if (!headers_sent()) {
        Response::html(
            '<!doctype html><meta charset="utf-8"><title>Erro</title><p>Ocorreu um erro inesperado. Tente novamente em instantes.</p>',
            500,
        )->send();
    }
});

$config = Config::load(getenv('PROXYMANAGER_CONFIG') ?: '/etc/proxymanager/config.php');

date_default_timezone_set((string) $config->get('app.timezone', 'America/Sao_Paulo'));

$services = new Services($config);

$router = new Router();
require dirname(__DIR__) . '/config/routes.php';

return new App\Application($services, $router);
