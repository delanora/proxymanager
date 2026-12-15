<?php

declare(strict_types=1);

namespace App\Logs;

use PDO;

/** Nomes de máquinas por IP (view "maquinas" sobre a tabela hosts). */
final class Maquinas
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function apelido(string $ip): ?string
    {
        $stmt = $this->pdo->prepare('SELECT apelido FROM maquinas WHERE ip = ?');
        $stmt->execute([$ip]);
        $v = $stmt->fetchColumn();
        return $v === false ? null : (string) $v;
    }

    /** @return array<string, string> ip => apelido */
    public function todos(): array
    {
        return $this->pdo->query('SELECT ip, apelido FROM maquinas')->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    /** Define (ou remove, se vazio) o nome: grava no cadastro de hosts. */
    public function definir(string $ip, string $apelido, string $usuario): void
    {
        $repo = new \App\Listas\HostsRepository($this->pdo, new \App\Listas\Historico($this->pdo));
        $repo->definirNome($ip, mb_substr($apelido, 0, 60), $usuario);
    }
}
