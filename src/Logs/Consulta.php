<?php

declare(strict_types=1);

namespace App\Logs;

use PDO;

/**
 * Consultas dos logs com os filtros da tela. Resumos usam acessos_hora (rápido); o detalhe usa acessos.
 */
final class Consulta
{
    public const RESULTADOS = ['' => 'Todos', 'liberado' => 'Liberados', 'negado' => 'Negados'];

    public function __construct(
        private readonly PDO $pdo,
        private readonly Periodo $periodo,
        private readonly string $ip = '',
        private readonly string $dominio = '',
        private readonly string $resultado = '',
    ) {
    }

    /** @return array{requisicoes: int, negadas: int, dominios: int, maquinas: int, bytes: int} */
    public function resumo(): array
    {
        [$where, $p] = $this->filtros('hora');
        $stmt = $this->pdo->prepare(
            "SELECT COALESCE(SUM(requisicoes), 0) AS requisicoes,
                    COALESCE(SUM(CASE WHEN negado = 1 THEN requisicoes ELSE 0 END), 0) AS negadas,
                    COUNT(DISTINCT dominio) AS dominios, COUNT(DISTINCT ip) AS maquinas,
                    COALESCE(SUM(bytes), 0) AS bytes
               FROM acessos_hora WHERE {$where}"
        );
        $stmt->execute($p);
        return array_map('intval', $stmt->fetch());
    }

    /** Domínios acessados no período, com quantas vezes foram liberados e negados. @return list<array<string, mixed>> */
    public function dominios(int $limite = 100): array
    {
        [$where, $p] = $this->filtros('hora');
        $stmt = $this->pdo->prepare(
            "SELECT dominio,
                    SUM(requisicoes) AS requisicoes,
                    SUM(CASE WHEN negado = 1 THEN requisicoes ELSE 0 END) AS negadas,
                    SUM(bytes) AS bytes, MAX(ultimo) AS ultimo, COUNT(DISTINCT ip) AS maquinas
               FROM acessos_hora WHERE {$where}
              GROUP BY dominio ORDER BY requisicoes DESC, dominio LIMIT " . max(1, $limite)
        );
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    /** Máquinas no período (respeita os demais filtros). @return list<array<string, mixed>> */
    public function maquinas(int $limite = 500): array
    {
        [$where, $p] = $this->filtros('hora', false);
        $stmt = $this->pdo->prepare(
            "SELECT h.ip, m.apelido,
                    SUM(h.requisicoes) AS requisicoes,
                    SUM(CASE WHEN h.negado = 1 THEN h.requisicoes ELSE 0 END) AS negadas,
                    SUM(h.bytes) AS bytes, MAX(h.ultimo) AS ultimo, COUNT(DISTINCT h.dominio) AS dominios
               FROM acessos_hora h LEFT JOIN maquinas m ON m.ip = h.ip
              WHERE {$where}
              GROUP BY h.ip ORDER BY requisicoes DESC LIMIT " . max(1, $limite)
        );
        $stmt->execute($p);
        $linhas = $stmt->fetchAll();
        return $linhas;
    }

    /** Negadas por domínio e máquina (base da tela de negados). @return list<array<string, mixed>> */
    public function negadosPorDominioIp(int $limite = 20000): array
    {
        [$where, $p] = $this->filtros('hora');
        $stmt = $this->pdo->prepare(
            "SELECT dominio, ip, SUM(requisicoes) AS requisicoes, MAX(ultimo) AS ultimo
               FROM acessos_hora WHERE {$where} AND negado = 1
              GROUP BY dominio, ip LIMIT " . max(1, $limite)
        );
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    /** Requisições por hora e domínio (para o gráfico separar o ruído). @return list<array<string, mixed>> */
    public function porHoraDominio(): array
    {
        [$where, $p] = $this->filtros('hora');
        $stmt = $this->pdo->prepare(
            "SELECT hora, dominio, negado, SUM(requisicoes) AS requisicoes FROM acessos_hora WHERE {$where} GROUP BY hora, dominio, negado"
        );
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    public function totalDetalhe(): int
    {
        [$where, $p] = $this->filtros('data');
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM acessos WHERE {$where}");
        $stmt->execute($p);
        return (int) $stmt->fetchColumn();
    }

    /** @return list<array<string, mixed>> */
    public function detalhe(int $limite, int $offset = 0): array
    {
        [$where, $p] = $this->filtros('data');
        $stmt = $this->pdo->prepare(
            "SELECT a.*, m.apelido FROM acessos a LEFT JOIN maquinas m ON m.ip = a.ip
              WHERE " . str_replace(['data', 'ip =', 'dominio', 'negado'], ['a.data', 'a.ip =', 'a.dominio', 'a.negado'], $where) . "
              ORDER BY a.data DESC, a.id DESC LIMIT " . max(1, $limite) . ' OFFSET ' . max(0, $offset)
        );
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    /** Percorre o detalhe sem carregar tudo em memória (exportação). @return \Generator<array<string, mixed>> */
    public function percorrer(int $maximo = 200000): \Generator
    {
        $lote = 2000;
        for ($off = 0; $off < $maximo; $off += $lote) {
            $linhas = $this->detalhe(min($lote, $maximo - $off), $off);
            foreach ($linhas as $l) {
                yield $l;
            }
            if (count($linhas) < $lote) {
                return;
            }
        }
    }

    /**
     * @return array{0: string, 1: list<int|string>}
     */
    private function filtros(string $colunaTempo, bool $comIp = true): array
    {
        $w = ["{$colunaTempo} >= ?", "{$colunaTempo} < ?"];
        $p = [$colunaTempo === 'hora' ? intdiv($this->periodo->inicio, 3600) * 3600 : $this->periodo->inicio, $this->periodo->fim];
        if ($comIp && $this->ip !== '') {
            $w[] = 'ip = ?';
            $p[] = $this->ip;
        }
        if ($this->dominio !== '') {
            $w[] = "dominio LIKE ? ESCAPE '\\'";
            $p[] = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($this->dominio)) . '%';
        }
        if ($this->resultado !== '') {
            $w[] = 'negado = ?';
            $p[] = $this->resultado === 'negado' ? 1 : 0;
        }
        return [implode(' AND ', $w), $p];
    }
}
