<?php

declare(strict_types=1);

namespace App\Listas;

use InvalidArgumentException;
use PDO;

/**
 * Hosts cadastrados (fonte da verdade do hosts-liberados.txt).
 * Modo 'padrao' só dá nome ao IP; modo 'liberado' tira o host das restrições do proxy e exige IP + MAC.
 */
final class HostsRepository
{
    public const LISTA = 'hosts';
    public const MODOS = ['padrao' => 'Padrão', 'liberado' => 'Liberado'];

    public function __construct(private readonly PDO $pdo, private readonly Historico $historico)
    {
    }

    /** @return list<array<string, mixed>> */
    public function listar(): array
    {
        $l = $this->pdo->query('SELECT * FROM hosts')->fetchAll();
        usort($l, static fn (array $a, array $b): int => Host::comparar((string) $a['ip'], (string) $b['ip']));
        return $l;
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM hosts WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** @return array<string, mixed>|null */
    public function porIp(string $ip): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM hosts WHERE ip = ?');
        $stmt->execute([$ip]);
        return $stmt->fetch() ?: null;
    }

    /** IPs com acesso livre. @return array<string, true> */
    public function ipsLiberados(): array
    {
        $ips = $this->pdo->query("SELECT ip FROM hosts WHERE modo = 'liberado'")->fetchAll(PDO::FETCH_COLUMN);
        return array_fill_keys(array_map('strval', $ips), true);
    }

    /** Entradas do hosts-liberados.txt ("IP MAC"), em ordem de IP. @return list<string> */
    public function entradasLiberadas(): array
    {
        $out = [];
        foreach ($this->estrutura() as $entradas) {
            array_push($out, ...$entradas);
        }
        return $out;
    }

    /** Nome do host => entradas, para o arquivo (o nome vira comentário). @return array<string, list<string>> */
    public function estrutura(): array
    {
        $out = [];
        foreach ($this->listar() as $h) {
            if ($h['modo'] === 'liberado') {
                $out[ArquivoLista::nomeGrupo((string) $h['nome'])][] = "{$h['ip']} {$h['mac']}";
            }
        }
        return $out;
    }

    /**
     * Cria ($id null) ou altera um host. Devolve o id.
     *
     * @param array{nome: string, ip: string, mac: string, modo: string, observacao: string} $d
     */
    public function salvar(?int $id, array $d, string $usuario): int
    {
        $nome = self::texto($d['nome'], 60);
        if ($nome === null) {
            throw new InvalidArgumentException('Informe o nome do host (ex.: Recepção).');
        }
        $ip = Host::ip($d['ip']);
        $mac = trim($d['mac']) !== '' ? Host::mac($d['mac']) : null;
        $modo = $d['modo'];
        if (!isset(self::MODOS[$modo])) {
            throw new InvalidArgumentException('Modo inválido.');
        }
        if ($modo === 'liberado' && $mac === null) {
            throw new InvalidArgumentException('Host liberado precisa do MAC: o proxy só libera quando o IP e o MAC conferem.');
        }
        $obs = self::texto($d['observacao'], 200);

        $this->pdo->exec('BEGIN IMMEDIATE');
        try {
            $antes = $id !== null ? ($this->find($id) ?? throw new InvalidArgumentException('Host não encontrado.')) : null;
            $outro = $this->porIp($ip);
            if ($outro !== null && (int) $outro['id'] !== $id) {
                throw new InvalidArgumentException("O IP {$ip} já está cadastrado ({$outro['nome']}).");
            }
            if ($mac !== null) {
                $stmt = $this->pdo->prepare('SELECT nome FROM hosts WHERE mac = ? AND id IS NOT ?');
                $stmt->execute([$mac, $id]);
                if (($n = $stmt->fetchColumn()) !== false) {
                    throw new InvalidArgumentException("O MAC {$mac} já está cadastrado ({$n}).");
                }
            }
            $agora = date('Y-m-d H:i:s');
            if ($antes === null) {
                $this->pdo->prepare('INSERT INTO hosts (nome, ip, mac, modo, observacao, criado_por, criado_em, atualizado_por, atualizado_em) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$nome, $ip, $mac, $modo, $obs, $usuario, $agora, $usuario, $agora]);
                $id = (int) $this->pdo->lastInsertId();
                $this->historico->registrar(self::LISTA, 'incluido', $ip, $usuario, ['nome' => $nome, 'modo' => $modo, 'mac' => $mac]);
            } else {
                $this->pdo->prepare('UPDATE hosts SET nome = ?, ip = ?, mac = ?, modo = ?, observacao = ?, atualizado_por = ?, atualizado_em = ? WHERE id = ?')
                    ->execute([$nome, $ip, $mac, $modo, $obs, $usuario, $agora, $id]);
                $mud = [];
                foreach (['nome' => $nome, 'ip' => $ip, 'mac' => $mac, 'modo' => $modo] as $k => $v) {
                    if ($antes[$k] !== $v) {
                        $mud[$k] = ['de' => $antes[$k], 'para' => $v];
                    }
                }
                if ($mud) {
                    $this->historico->registrar(self::LISTA, 'alterado', $ip, $usuario, $mud);
                }
            }
            $this->pdo->exec('COMMIT');
            return $id;
        } catch (\Throwable $e) {
            $this->pdo->exec('ROLLBACK');
            throw $e;
        }
    }

    public function excluir(int $id, string $usuario): void
    {
        $h = $this->find($id) ?? throw new InvalidArgumentException('Host não encontrado.');
        $this->pdo->prepare('DELETE FROM hosts WHERE id = ?')->execute([$id]);
        $this->historico->registrar(self::LISTA, 'excluido', (string) $h['ip'], $usuario, ['nome' => $h['nome'], 'modo' => $h['modo']]);
    }

    /**
     * Nome rápido para um IP (tela de logs). Vazio remove o host, se ele for só um nome (modo padrão sem MAC).
     */
    public function definirNome(string $ip, string $nome, string $usuario): void
    {
        $ip = Host::ip($ip);
        $h = $this->porIp($ip);
        if (trim($nome) === '') {
            if ($h === null) {
                return;
            }
            if ($h['modo'] !== 'padrao' || $h['mac'] !== null || $h['observacao'] !== null) {
                throw new InvalidArgumentException('Este host tem mais dados cadastrados. Para removê-lo, use a tela Hosts.');
            }
            $this->excluir((int) $h['id'], $usuario);
            return;
        }
        $this->salvar($h !== null ? (int) $h['id'] : null, [
            'nome' => $nome, 'ip' => $ip, 'mac' => (string) ($h['mac'] ?? ''),
            'modo' => (string) ($h['modo'] ?? 'padrao'), 'observacao' => (string) ($h['observacao'] ?? ''),
        ], $usuario);
    }

    /**
     * Restauração do histórico: deixa liberados exatamente os hosts do arquivo (nome => ["IP MAC"]).
     * Hosts liberados que não estão no arquivo voltam ao modo padrão; os que não existem são criados.
     *
     * @param array<string, list<string>> $grupos
     * @return array{ativas: int}
     */
    public function substituirLiberados(array $grupos, string $usuario, string $motivo): array
    {
        $alvo = [];
        foreach ($grupos as $nome => $entradas) {
            foreach ($entradas as $e) {
                [$ip, $mac] = array_pad(explode(' ', trim($e), 2), 2, '');
                $alvo[Host::ip($ip)] = ['nome' => (string) $nome, 'mac' => Host::mac($mac)];
            }
        }
        $this->pdo->exec('BEGIN IMMEDIATE');
        try {
            $agora = date('Y-m-d H:i:s');
            foreach ($this->listar() as $h) {
                if ($h['modo'] === 'liberado' && !isset($alvo[$h['ip']])) {
                    $this->pdo->prepare("UPDATE hosts SET modo = 'padrao', atualizado_por = ?, atualizado_em = ? WHERE id = ?")->execute([$usuario, $agora, $h['id']]);
                }
            }
            foreach ($alvo as $ip => $a) {
                // Outro host com o mesmo MAC perde o MAC (o índice é único)
                $this->pdo->prepare("UPDATE hosts SET mac = NULL, modo = 'padrao' WHERE mac = ? AND ip <> ?")->execute([$a['mac'], $ip]);
                $h = $this->porIp($ip);
                if ($h === null) {
                    $this->pdo->prepare("INSERT INTO hosts (nome, ip, mac, modo, criado_por, criado_em, atualizado_por, atualizado_em) VALUES (?, ?, ?, 'liberado', ?, ?, ?, ?)")
                        ->execute([$a['nome'] !== '' ? $a['nome'] : $ip, $ip, $a['mac'], $usuario, $agora, $usuario, $agora]);
                } else {
                    $this->pdo->prepare("UPDATE hosts SET mac = ?, modo = 'liberado', atualizado_por = ?, atualizado_em = ? WHERE id = ?")
                        ->execute([$a['mac'], $usuario, $agora, $h['id']]);
                }
            }
            $this->historico->registrar(self::LISTA, 'restaurado', $motivo, $usuario, ['liberados' => count($alvo)]);
            $this->pdo->exec('COMMIT');
        } catch (\Throwable $e) {
            $this->pdo->exec('ROLLBACK');
            throw $e;
        }
        return ['ativas' => count($alvo)];
    }

    private static function texto(string $v, int $max): ?string
    {
        $v = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $v));
        return $v === '' ? null : mb_substr($v, 0, $max);
    }
}
