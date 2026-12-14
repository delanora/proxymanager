<?php

declare(strict_types=1);

namespace App\Listas;

use InvalidArgumentException;
use PDO;

/**
 * Redes de origem autorizadas a usar o proxy (fonte da verdade do filtrados.txt).
 */
final class RedesRepository
{
    public const LISTA = 'filtrados';

    public function __construct(private readonly PDO $pdo, private readonly Historico $historico)
    {
    }

    /** @return list<array<string, mixed>> */
    public function listar(bool $inativas = true): array
    {
        $linhas = $this->pdo->query('SELECT * FROM redes' . ($inativas ? '' : ' WHERE ativo = 1'))->fetchAll();
        usort($linhas, static fn (array $a, array $b): int => [-(int) $a['ativo']] <=> [-(int) $b['ativo']] ?: Cidr::comparar($a['cidr'], $b['cidr']));
        return $linhas;
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM redes WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** @return list<string> */
    public function ativas(): array
    {
        $r = array_map(static fn (array $l): string => (string) $l['cidr'], $this->listar(false));
        usort($r, [Cidr::class, 'comparar']);
        return $r;
    }

    public function total(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM redes')->fetchColumn();
    }

    /** @return array{id: int, desativadas: list<string>} */
    public function incluir(string $cidr, string $descricao, string $usuario): array
    {
        $this->pdo->exec('BEGIN IMMEDIATE');
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM redes WHERE cidr = ?');
            $stmt->execute([$cidr]);
            $existente = $stmt->fetch() ?: null;
            if ($existente !== null && (int) $existente['ativo']) {
                throw new InvalidArgumentException("{$cidr} já está na lista.");
            }
            $desativadas = $this->resolverConflitos($cidr, $existente !== null ? (int) $existente['id'] : null, $usuario);
            $agora = date('Y-m-d H:i:s');
            $desc = self::texto($descricao);
            if ($existente !== null) {
                $this->pdo->prepare('UPDATE redes SET ativo = 1, descricao = ?, atualizado_por = ?, atualizado_em = ? WHERE id = ?')
                    ->execute([$desc, $usuario, $agora, $existente['id']]);
                $id = (int) $existente['id'];
            } else {
                $this->pdo->prepare('INSERT INTO redes (cidr, descricao, ativo, criado_por, criado_em, atualizado_por, atualizado_em) VALUES (?, ?, 1, ?, ?, ?, ?)')
                    ->execute([$cidr, $desc, $usuario, $agora, $usuario, $agora]);
                $id = (int) $this->pdo->lastInsertId();
            }
            $this->historico->registrar(self::LISTA, 'incluido', $cidr, $usuario, $desativadas ? ['desativadas' => $desativadas] : []);
            $this->pdo->exec('COMMIT');

            return ['id' => $id, 'desativadas' => $desativadas];
        } catch (\Throwable $e) {
            $this->pdo->exec('ROLLBACK');
            throw $e;
        }
    }

    public function editarDescricao(int $id, string $descricao, string $usuario): void
    {
        $r = $this->find($id) ?? throw new InvalidArgumentException('Rede não encontrada.');
        $this->pdo->prepare('UPDATE redes SET descricao = ?, atualizado_por = ?, atualizado_em = ? WHERE id = ?')
            ->execute([self::texto($descricao), $usuario, date('Y-m-d H:i:s'), $id]);
        $this->historico->registrar(self::LISTA, 'editado', (string) $r['cidr'], $usuario);
    }

    /** @return array{desativadas: list<string>} */
    public function setAtivo(int $id, bool $ativo, string $usuario): array
    {
        $this->pdo->exec('BEGIN IMMEDIATE');
        try {
            $r = $this->find($id) ?? throw new InvalidArgumentException('Rede não encontrada.');
            if (!$ativo && count($this->ativas()) <= 1 && (int) $r['ativo']) {
                throw new InvalidArgumentException('Esta é a última rede ativa: sem ela ninguém consegue usar o proxy.');
            }
            $desativadas = $ativo ? $this->resolverConflitos((string) $r['cidr'], $id, $usuario) : [];
            $this->pdo->prepare('UPDATE redes SET ativo = ?, atualizado_por = ?, atualizado_em = ? WHERE id = ?')
                ->execute([(int) $ativo, $usuario, date('Y-m-d H:i:s'), $id]);
            $this->historico->registrar(self::LISTA, $ativo ? 'reativado' : 'desativado', (string) $r['cidr'], $usuario);
            $this->pdo->exec('COMMIT');

            return ['desativadas' => $desativadas];
        } catch (\Throwable $e) {
            $this->pdo->exec('ROLLBACK');
            throw $e;
        }
    }

    /**
     * @param list<string> $cidrs
     * @return array{ativas: int, invalidas: list<string>}
     */
    public function substituir(array $cidrs, string $usuario, string $motivo): array
    {
        $this->pdo->exec('BEGIN IMMEDIATE');
        try {
            $agora = date('Y-m-d H:i:s');
            $this->pdo->prepare('UPDATE redes SET ativo = 0, atualizado_por = ?, atualizado_em = ? WHERE ativo = 1')->execute([$usuario, $agora]);
            $invalidas = [];
            $ativas = 0;
            foreach (array_unique($cidrs) as $bruto) {
                try {
                    $cidr = Cidr::normalizar($bruto);
                } catch (InvalidArgumentException) {
                    $invalidas[] = $bruto;
                    continue;
                }
                $n = $this->pdo->prepare('UPDATE redes SET ativo = 1, atualizado_por = ?, atualizado_em = ? WHERE cidr = ?');
                $n->execute([$usuario, $agora, $cidr]);
                if ($n->rowCount() === 0) {
                    $this->pdo->prepare('INSERT INTO redes (cidr, ativo, criado_por, criado_em, atualizado_por, atualizado_em) VALUES (?, 1, ?, ?, ?, ?)')
                        ->execute([$cidr, $usuario, $agora, $usuario, $agora]);
                }
                $ativas++;
            }
            $this->historico->registrar(self::LISTA, $motivo, "{$ativas} redes", $usuario, $invalidas ? ['invalidas' => $invalidas] : []);
            $this->pdo->exec('COMMIT');

            return ['ativas' => $ativas, 'invalidas' => $invalidas];
        } catch (\Throwable $e) {
            $this->pdo->exec('ROLLBACK');
            throw $e;
        }
    }

    /** @return list<string> */
    private function resolverConflitos(string $cidr, ?int $ignorarId, string $usuario): array
    {
        $cobertas = [];
        foreach ($this->listar(false) as $r) {
            if ($ignorarId !== null && (int) $r['id'] === $ignorarId) {
                continue;
            }
            if (Cidr::contem((string) $r['cidr'], $cidr)) {
                throw new InvalidArgumentException("Já autorizada pela rede {$r['cidr']}.");
            }
            if (Cidr::contem($cidr, (string) $r['cidr'])) {
                $cobertas[(int) $r['id']] = (string) $r['cidr'];
            }
        }
        foreach ($cobertas as $id => $c) {
            $this->pdo->prepare('UPDATE redes SET ativo = 0, atualizado_por = ?, atualizado_em = ? WHERE id = ?')
                ->execute([$usuario, date('Y-m-d H:i:s'), $id]);
        }
        return array_values($cobertas);
    }

    private static function texto(string $t): ?string
    {
        $t = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $t));
        return $t === '' ? null : mb_substr($t, 0, 120);
    }
}
