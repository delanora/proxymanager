<?php

declare(strict_types=1);

namespace App\Logs;

use PDO;

/** Apelidos de máquinas por IP. */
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

    /** Define (ou remove, se vazio) o apelido. */
    public function definir(string $ip, string $apelido, string $usuario): void
    {
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            throw new \InvalidArgumentException('IP inválido.');
        }
        $apelido = mb_substr(trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $apelido)), 0, 60);
        if ($apelido === '') {
            $this->pdo->prepare('DELETE FROM maquinas WHERE ip = ?')->execute([$ip]);
            return;
        }
        $this->pdo->prepare(
            'INSERT INTO maquinas (ip, apelido, atualizado_por, atualizado_em) VALUES (?, ?, ?, ?)
             ON CONFLICT (ip) DO UPDATE SET apelido = excluded.apelido, atualizado_por = excluded.atualizado_por, atualizado_em = excluded.atualizado_em'
        )->execute([$ip, $apelido, $usuario, date('Y-m-d H:i:s')]);
    }
}
