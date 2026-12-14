<?php

declare(strict_types=1);

use App\Database\Migrator;

/** Banco SQLite em memória com todas as migrations aplicadas. */
function banco_de_teste(): PDO
{
    $pdo = new PDO('sqlite::memory:', null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    (new Migrator($pdo, dirname(__DIR__) . '/database/migrations'))->run();

    return $pdo;
}
