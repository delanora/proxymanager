<?php

declare(strict_types=1);

namespace App\Listas;

use InvalidArgumentException;
use PDO;

/**
 * Ruído conhecido entre os negados. Não muda nada no Squid: só esconde da tela de negados e dos indicadores.
 */
final class Ignorados
{
    public function __construct(private readonly PDO $pdo, private readonly Historico $historico)
    {
    }

    /** @return list<array<string, mixed>> */
    public function listar(): array
    {
        $linhas = $this->pdo->query('SELECT * FROM ignorados')->fetchAll();
        usort($linhas, static fn (array $a, array $b): int => Dominio::comparar($a['regra'], $b['regra']));
        return $linhas;
    }

    /** @return list<string> */
    public function regras(): array
    {
        return $this->pdo->query('SELECT regra FROM ignorados')->fetchAll(PDO::FETCH_COLUMN);
    }

    /** @return list<string> regras mais específicas que a nova absorveu */
    public function ignorar(string $regra, string $motivo, string $usuario): array
    {
        $atuais = $this->regras();
        if (($quem = Dominio::cobertoPorAlguma($regra, $atuais)) !== null) {
            throw new InvalidArgumentException("Já ignorado pela regra {$quem}.");
        }
        $absorvidas = array_values(array_filter($atuais, static fn (string $r): bool => Dominio::cobre($regra, $r)));

        $this->pdo->exec('BEGIN IMMEDIATE');
        try {
            if ($absorvidas) {
                $in = implode(',', array_fill(0, count($absorvidas), '?'));
                $this->pdo->prepare("DELETE FROM ignorados WHERE regra IN ({$in})")->execute($absorvidas);
            }
            $motivo = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $motivo));
            $this->pdo->prepare('INSERT INTO ignorados (regra, motivo, criado_por, criado_em) VALUES (?, ?, ?, ?)')
                ->execute([$regra, $motivo === '' ? null : mb_substr($motivo, 0, 200), $usuario, date('Y-m-d H:i:s')]);
            $this->historico->registrar('liberados', 'ignorado', $regra, $usuario, $absorvidas ? ['absorvidas' => $absorvidas] : []);
            $this->pdo->exec('COMMIT');
        } catch (\Throwable $e) {
            $this->pdo->exec('ROLLBACK');
            throw $e;
        }

        return $absorvidas;
    }

    public function remover(string $regra, string $usuario): void
    {
        $n = $this->pdo->prepare('DELETE FROM ignorados WHERE regra = ?');
        $n->execute([$regra]);
        if ($n->rowCount() > 0) {
            $this->historico->registrar('liberados', 'deixou_de_ignorar', $regra, $usuario);
        }
    }
}
