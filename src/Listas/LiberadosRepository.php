<?php

declare(strict_types=1);

namespace App\Listas;

use InvalidArgumentException;
use PDO;

/**
 * Domínios liberados (fonte da verdade do liberados.txt) e seus grupos.
 */
final class LiberadosRepository
{
    public const LISTA = 'liberados';

    public function __construct(private readonly PDO $pdo, private readonly Historico $historico)
    {
    }

    /** @return list<array{id: int, nome: string, ordem: int, ativos: int}> */
    public function grupos(): array
    {
        return $this->pdo->query(
            'SELECT g.id, g.nome, g.ordem, COUNT(d.id) FILTER (WHERE d.ativo = 1) AS ativos
               FROM grupos g LEFT JOIN dominios d ON d.grupo_id = g.id
              GROUP BY g.id ORDER BY g.ordem, g.nome'
        )->fetchAll();
    }

    public function grupoId(string $nome): int
    {
        $nome = ArquivoLista::nomeGrupo($nome);
        if ($nome === '') {
            throw new InvalidArgumentException('Informe o nome do grupo.');
        }
        $stmt = $this->pdo->prepare('SELECT id FROM grupos WHERE nome = ?');
        $stmt->execute([$nome]);
        $id = $stmt->fetchColumn();
        if ($id !== false) {
            return (int) $id;
        }
        $ordem = (int) $this->pdo->query('SELECT COALESCE(MAX(ordem), 0) + 1 FROM grupos')->fetchColumn();
        $this->pdo->prepare('INSERT INTO grupos (nome, ordem) VALUES (?, ?)')->execute([$nome, $ordem]);

        return (int) $this->pdo->lastInsertId();
    }

    public function grupoExiste(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM grupos WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetchColumn() !== false;
    }

    /** @return list<array<string, mixed>> */
    public function listar(string $busca = '', bool $inativos = false): array
    {
        $where = [];
        $params = [];
        if (!$inativos) {
            $where[] = 'd.ativo = 1';
        }
        if ($busca !== '') {
            $where[] = '(d.regra LIKE ? OR d.observacao LIKE ? OR g.nome LIKE ?)';
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($busca)) . '%';
            array_push($params, $like, $like, $like);
        }
        $sql = 'SELECT d.*, g.nome AS grupo, g.ordem AS grupo_ordem FROM dominios d JOIN grupos g ON g.id = d.grupo_id'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY g.ordem, g.nome';
        $stmt = $this->pdo->prepare(str_replace('LIKE ?', "LIKE ? ESCAPE '\\'", $sql));
        $stmt->execute($params);
        $linhas = $stmt->fetchAll();
        usort($linhas, static fn (array $a, array $b): int
            => [$a['grupo_ordem'], $a['grupo']] <=> [$b['grupo_ordem'], $b['grupo']] ?: Dominio::comparar($a['regra'], $b['regra']));

        return $linhas;
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT d.*, g.nome AS grupo FROM dominios d JOIN grupos g ON g.id = d.grupo_id WHERE d.id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** @return array<string, mixed>|null */
    public function porRegra(string $regra): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM dominios WHERE regra = ?');
        $stmt->execute([$regra]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Inclui uma regra (ou reativa, se já existir desativada).
     * Regras mais específicas já cobertas pela nova são desativadas automaticamente.
     *
     * @return array{id: int, desativados: list<string>}
     */
    public function incluir(string $regra, int $grupoId, string $observacao, string $usuario): array
    {
        return $this->transacao(function () use ($regra, $grupoId, $observacao, $usuario): array {
            $existente = $this->porRegra($regra);
            if ($existente !== null && (int) $existente['ativo']) {
                throw new InvalidArgumentException("{$regra} já está na lista.");
            }
            $desativados = $this->resolverConflitos($regra, $existente !== null ? (int) $existente['id'] : null, $usuario);
            $agora = date('Y-m-d H:i:s');
            $obs = self::observacao($observacao);

            if ($existente !== null) {
                $this->pdo->prepare(
                    'UPDATE dominios SET ativo = 1, grupo_id = ?, observacao = ?, atualizado_por = ?, atualizado_em = ? WHERE id = ?'
                )->execute([$grupoId, $obs, $usuario, $agora, $existente['id']]);
                $id = (int) $existente['id'];
            } else {
                $this->pdo->prepare(
                    'INSERT INTO dominios (regra, grupo_id, observacao, ativo, criado_por, criado_em, atualizado_por, atualizado_em)
                     VALUES (?, ?, ?, 1, ?, ?, ?, ?)'
                )->execute([$regra, $grupoId, $obs, $usuario, $agora, $usuario, $agora]);
                $id = (int) $this->pdo->lastInsertId();
            }
            $this->historico->registrar(self::LISTA, 'incluido', $regra, $usuario, $desativados ? ['desativados' => $desativados] : []);

            return ['id' => $id, 'desativados' => $desativados];
        });
    }

    /** @return array{desativados: list<string>} */
    public function editar(int $id, string $regra, int $grupoId, string $observacao, string $usuario): array
    {
        return $this->transacao(function () use ($id, $regra, $grupoId, $observacao, $usuario): array {
            $atual = $this->find($id) ?? throw new InvalidArgumentException('Domínio não encontrado.');
            $outro = $this->porRegra($regra);
            if ($outro !== null && (int) $outro['id'] !== $id) {
                throw new InvalidArgumentException("{$regra} já existe na lista" . ((int) $outro['ativo'] ? '.' : ' (desativado): reative-o em vez de editar este.'));
            }
            $desativados = (int) $atual['ativo'] ? $this->resolverConflitos($regra, $id, $usuario) : [];

            $this->pdo->prepare(
                'UPDATE dominios SET regra = ?, grupo_id = ?, observacao = ?, atualizado_por = ?, atualizado_em = ? WHERE id = ?'
            )->execute([$regra, $grupoId, self::observacao($observacao), $usuario, date('Y-m-d H:i:s'), $id]);

            $detalhes = [];
            if ($atual['regra'] !== $regra) {
                $detalhes['antes'] = $atual['regra'];
            }
            if ((int) $atual['grupo_id'] !== $grupoId) {
                $detalhes['grupo_antes'] = $atual['grupo'];
            }
            if ($desativados) {
                $detalhes['desativados'] = $desativados;
            }
            $this->historico->registrar(self::LISTA, 'editado', $regra, $usuario, $detalhes);

            return ['desativados' => $desativados];
        });
    }

    /** @return array{desativados: list<string>} */
    public function setAtivo(int $id, bool $ativo, string $usuario): array
    {
        return $this->transacao(function () use ($id, $ativo, $usuario): array {
            $d = $this->find($id) ?? throw new InvalidArgumentException('Domínio não encontrado.');
            $desativados = $ativo ? $this->resolverConflitos((string) $d['regra'], $id, $usuario) : [];
            $this->pdo->prepare('UPDATE dominios SET ativo = ?, atualizado_por = ?, atualizado_em = ? WHERE id = ?')
                ->execute([(int) $ativo, $usuario, date('Y-m-d H:i:s'), $id]);
            $this->historico->registrar(self::LISTA, $ativo ? 'reativado' : 'desativado', (string) $d['regra'], $usuario,
                $desativados ? ['desativados' => $desativados] : []);

            return ['desativados' => $desativados];
        });
    }

    /**
     * Estado desejado da lista: grupo => regras ativas ordenadas.
     *
     * @return array<string, list<string>>
     */
    public function estrutura(): array
    {
        $out = [];
        foreach ($this->listar() as $d) {
            $out[(string) $d['grupo']][] = (string) $d['regra'];
        }
        return $out;
    }

    /** @return list<string> */
    public function regrasAtivas(): array
    {
        return array_merge([], ...array_values($this->estrutura()));
    }

    public function total(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM dominios')->fetchColumn();
    }

    /**
     * Substitui o estado da lista pelo de um arquivo (importação inicial ou restauração de versão).
     * Regras ausentes ficam desativadas (não são apagadas). Regras já cobertas por outra entram desativadas,
     * porque o Squid as recusaria.
     *
     * @param array<string, list<string>> $grupos
     * @return array{ativas: int, cobertas: list<string>, invalidas: list<string>}
     */
    public function substituir(array $grupos, string $usuario, string $motivo): array
    {
        return $this->transacao(function () use ($grupos, $usuario, $motivo): array {
            $agora = date('Y-m-d H:i:s');
            $this->pdo->prepare('UPDATE dominios SET ativo = 0, atualizado_por = ?, atualizado_em = ? WHERE ativo = 1')
                ->execute([$usuario, $agora]);

            // Primeiro valida tudo, depois resolve sobreposições (a regra mais ampla vence)
            $validas = [];
            $invalidas = [];
            foreach ($grupos as $grupo => $regras) {
                foreach ($regras as $bruta) {
                    try {
                        $regra = Dominio::normalizar($bruta, false);
                    } catch (InvalidArgumentException) {
                        $invalidas[] = $bruta;
                        continue;
                    }
                    $validas[$regra] ??= $grupo;
                }
            }
            $cobertas = [];
            foreach (array_keys($validas) as $r) {
                foreach (array_keys($validas) as $outra) {
                    if ($outra !== $r && Dominio::cobre($outra, $r)) {
                        $cobertas[$r] = $outra;
                        break;
                    }
                }
            }

            $ordem = 0;
            $grupoIds = [];
            foreach (array_unique(array_values($validas)) as $grupo) {
                $grupoIds[$grupo] = $this->grupoId($grupo);
                $this->pdo->prepare('UPDATE grupos SET ordem = ? WHERE id = ?')->execute([++$ordem, $grupoIds[$grupo]]);
            }

            $ativas = 0;
            foreach ($validas as $regra => $grupo) {
                $ativo = !isset($cobertas[$regra]);
                $obs = $ativo ? null : 'Já coberta por ' . $cobertas[$regra];
                $existente = $this->porRegra($regra);
                if ($existente !== null) {
                    $this->pdo->prepare(
                        'UPDATE dominios SET ativo = ?, grupo_id = ?, observacao = COALESCE(?, observacao), atualizado_por = ?, atualizado_em = ? WHERE id = ?'
                    )->execute([(int) $ativo, $grupoIds[$grupo], $obs, $usuario, $agora, $existente['id']]);
                } else {
                    $this->pdo->prepare(
                        'INSERT INTO dominios (regra, grupo_id, observacao, ativo, criado_por, criado_em, atualizado_por, atualizado_em)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                    )->execute([$regra, $grupoIds[$grupo], $obs, (int) $ativo, $usuario, $agora, $usuario, $agora]);
                }
                $ativas += (int) $ativo;
            }

            $this->historico->registrar(self::LISTA, $motivo, "{$ativas} domínios", $usuario, array_filter([
                'cobertas'  => array_keys($cobertas),
                'invalidas' => $invalidas,
            ]));

            return ['ativas' => $ativas, 'cobertas' => array_keys($cobertas), 'invalidas' => $invalidas];
        });
    }

    /**
     * Garante que a regra pode entrar: recusa se outra regra ativa já a cobre; desativa as que ela cobre.
     *
     * @return list<string> regras desativadas
     */
    private function resolverConflitos(string $regra, ?int $ignorarId, string $usuario): array
    {
        $stmt = $this->pdo->query('SELECT id, regra FROM dominios WHERE ativo = 1');
        $cobertas = [];
        foreach ($stmt->fetchAll() as $d) {
            if ($ignorarId !== null && (int) $d['id'] === $ignorarId) {
                continue;
            }
            if (Dominio::cobre((string) $d['regra'], $regra)) {
                throw new InvalidArgumentException("Já liberado pela regra {$d['regra']}" . (Dominio::comSubdominios((string) $d['regra']) ? ' (inclui subdomínios).' : '.'));
            }
            if (Dominio::cobre($regra, (string) $d['regra'])) {
                $cobertas[(int) $d['id']] = (string) $d['regra'];
            }
        }
        foreach ($cobertas as $id => $r) {
            $this->pdo->prepare('UPDATE dominios SET ativo = 0, observacao = ?, atualizado_por = ?, atualizado_em = ? WHERE id = ?')
                ->execute(["Já coberta por {$regra}", $usuario, date('Y-m-d H:i:s'), $id]);
        }

        return array_values($cobertas);
    }

    private static function observacao(string $obs): ?string
    {
        $obs = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $obs));
        return $obs === '' ? null : mb_substr($obs, 0, 200);
    }

    /**
     * @template T
     * @param callable(): T $fn
     * @return T
     */
    private function transacao(callable $fn): mixed
    {
        $dono = !$this->pdo->inTransaction();
        if ($dono) {
            $this->pdo->exec('BEGIN IMMEDIATE');
        }
        try {
            $r = $fn();
            if ($dono) {
                $this->pdo->exec('COMMIT');
            }
            return $r;
        } catch (\Throwable $e) {
            if ($dono) {
                $this->pdo->exec('ROLLBACK');
            }
            throw $e;
        }
    }
}
