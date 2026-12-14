<?php

declare(strict_types=1);

/**
 * Executor de testes mínimo (sem dependências). Uso: php tests/run.php
 * Cada arquivo tests/*Test.php recebe $t e registra casos com $t->test('nome', fn () => ...).
 */

require dirname(__DIR__) . '/vendor/autoload.php';
require __DIR__ . '/helpers.php';

date_default_timezone_set('America/Sao_Paulo');

final class T
{
    public int $ok = 0;
    /** @var list<string> */
    public array $falhas = [];

    public function test(string $nome, callable $fn): void
    {
        try {
            $fn($this);
            $this->ok++;
        } catch (Throwable $e) {
            $this->falhas[] = "{$nome}: {$e->getMessage()}";
        }
    }

    public function eq(mixed $esperado, mixed $obtido, string $msg = ''): void
    {
        if ($esperado !== $obtido) {
            throw new RuntimeException(trim("{$msg} esperado " . var_export($esperado, true) . ', obtido ' . var_export($obtido, true)));
        }
    }

    public function true(bool $cond, string $msg = 'condição falsa'): void
    {
        if (!$cond) {
            throw new RuntimeException($msg);
        }
    }
}

$t = new T();
foreach (glob(__DIR__ . '/*Test.php') ?: [] as $file) {
    require $file;
}

foreach ($t->falhas as $f) {
    echo "FALHOU  {$f}\n";
}
echo "{$t->ok} ok, " . count($t->falhas) . " falha(s)\n";
exit($t->falhas === [] ? 0 : 1);
