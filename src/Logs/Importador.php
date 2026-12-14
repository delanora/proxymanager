<?php

declare(strict_types=1);

namespace App\Logs;

use App\Squid\AccessLog;
use PDO;

/**
 * Importa o access.log do Squid para o banco, de forma incremental.
 *
 * Guarda inode e posição: na próxima execução continua de onde parou. Se o inode mudou, o logrotate
 * renomeou o arquivo (access.log -> access.log.1, com delaycompress): termina de ler o antigo e começa
 * o novo do zero. Se o arquivo encolheu ou a primeira linha mudou, foi truncado e reescrito: recomeça do zero.
 * Só processa linhas completas (terminadas em \n), então uma linha sendo escrita fica para a próxima vez.
 */
final class Importador
{
    private const LOTE = 2000;
    private const URL_MAX = 300;

    public function __construct(
        private readonly PDO $pdo,
        private readonly string $arquivo,
        private readonly int $retencaoDias = 90,
        private readonly int $retencaoHorasDias = 400,
    ) {
    }

    /** @return array{linhas: int, ignoradas: int, rotacao: bool, removidas: int} */
    public function executar(?int $agora = null): array
    {
        $agora ??= time();
        $res = ['linhas' => 0, 'ignoradas' => 0, 'rotacao' => false, 'removidas' => 0];

        clearstatcache();
        $st = @stat($this->arquivo);
        $estado = $this->estado();

        if ($st === false) {
            return $res + ['removidas' => $this->limpar($agora)];
        }

        $posicao = 0;
        if ($estado !== null) {
            if ((int) $estado['inode'] !== $st['ino']) {
                // Rotação: termina o arquivo antigo, se ainda existir sem compactar
                $res['rotacao'] = true;
                $antigo = $this->arquivo . '.1';
                $stAntigo = @stat($antigo);
                if ($stAntigo !== false && $stAntigo['ino'] === (int) $estado['inode']) {
                    [$l, $i] = $this->ler($antigo, (int) $estado['posicao'], $stAntigo['ino'], false);
                    $res['linhas'] += $l;
                    $res['ignoradas'] += $i;
                }
            } elseif ($st['size'] >= (int) $estado['posicao'] && self::assinatura($this->arquivo) === (string) $estado['assinatura']) {
                $posicao = (int) $estado['posicao'];
            }
        }

        [$l, $i] = $this->ler($this->arquivo, $posicao, $st['ino'], true);
        $res['linhas'] += $l;
        $res['ignoradas'] += $i;
        $res['removidas'] = $this->limpar($agora);

        return $res;
    }

    /** @return array<string, mixed>|null */
    public function estado(): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM importacao WHERE arquivo = ?');
        $stmt->execute([$this->arquivo]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Lê a partir de $posicao até o fim (só linhas completas), gravando em lotes junto com a nova posição.
     *
     * @return array{0: int, 1: int} [linhas importadas, linhas ignoradas]
     */
    private function ler(string $arquivo, int $posicao, int $inode, bool $gravarEstado): array
    {
        $fh = @fopen($arquivo, 'rb');
        if ($fh === false) {
            return [0, 0];
        }
        fseek($fh, $posicao);
        $importadas = 0;
        $ignoradas = 0;
        $lote = [];
        $resto = '';

        try {
            while (!feof($fh)) {
                $bloco = fread($fh, 1 << 20);
                if ($bloco === false || $bloco === '') {
                    break;
                }
                $buffer = $resto . $bloco;
                $ultimo = strrpos($buffer, "\n");
                if ($ultimo === false) {
                    $resto = $buffer;
                    continue;
                }
                $resto = (string) substr($buffer, $ultimo + 1);
                foreach (explode("\n", substr($buffer, 0, $ultimo)) as $linha) {
                    $r = AccessLog::parse($linha);
                    if ($r === null) {
                        $ignoradas += trim($linha) !== '' ? 1 : 0;
                        continue;
                    }
                    $lote[] = $r;
                }
                // posição = tudo o que foi lido menos a linha incompleta que ficou no resto
                $novaPosicao = ftell($fh) - strlen($resto);
                if (count($lote) >= self::LOTE || feof($fh)) {
                    $importadas += $this->gravar($lote, $arquivo, $inode, $novaPosicao, $gravarEstado);
                    $lote = [];
                }
            }
            if ($lote !== [] || $gravarEstado) {
                $importadas += $this->gravar($lote, $arquivo, $inode, ftell($fh) - strlen($resto), $gravarEstado);
            }
        } finally {
            fclose($fh);
        }

        return [$importadas, $ignoradas];
    }

    /** @param list<array<string, mixed>> $lote */
    private function gravar(array $lote, string $arquivo, int $inode, int $posicao, bool $gravarEstado): int
    {
        $this->pdo->exec('BEGIN IMMEDIATE');
        try {
            $ins = $this->pdo->prepare(
                'INSERT INTO acessos (data, ip, dominio, metodo, resultado, status, negado, bytes, duracao_ms, url)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $horas = [];
            foreach ($lote as $r) {
                $ins->execute([
                    $r['data'], $r['ip'], $r['dominio'], $r['metodo'], $r['resultado'], $r['status'],
                    (int) $r['negado'], $r['bytes'], $r['duracao_ms'], mb_substr($r['url'], 0, self::URL_MAX),
                ]);
                $k = intdiv($r['data'], 3600) * 3600 . "\t{$r['ip']}\t{$r['dominio']}\t" . (int) $r['negado'];
                $h = $horas[$k] ?? ['req' => 0, 'bytes' => 0, 'ultimo' => 0];
                $horas[$k] = ['req' => $h['req'] + 1, 'bytes' => $h['bytes'] + $r['bytes'], 'ultimo' => max($h['ultimo'], $r['data'])];
            }
            $up = $this->pdo->prepare(
                'INSERT INTO acessos_hora (hora, ip, dominio, negado, requisicoes, bytes, ultimo) VALUES (?, ?, ?, ?, ?, ?, ?)
                 ON CONFLICT (hora, ip, dominio, negado) DO UPDATE SET
                    requisicoes = requisicoes + excluded.requisicoes,
                    bytes = bytes + excluded.bytes,
                    ultimo = MAX(ultimo, excluded.ultimo)'
            );
            foreach ($horas as $k => $h) {
                [$hora, $ip, $dominio, $negado] = explode("\t", $k);
                $up->execute([(int) $hora, $ip, $dominio, (int) $negado, $h['req'], $h['bytes'], $h['ultimo']]);
            }
            if ($gravarEstado) {
                $this->pdo->prepare(
                    'INSERT INTO importacao (arquivo, inode, posicao, assinatura, linhas, executado_em) VALUES (?, ?, ?, ?, ?, ?)
                     ON CONFLICT (arquivo) DO UPDATE SET inode = excluded.inode, posicao = excluded.posicao,
                        assinatura = excluded.assinatura, linhas = linhas + excluded.linhas, executado_em = excluded.executado_em'
                )->execute([$this->arquivo, $inode, $posicao, self::assinatura($arquivo), count($lote), time()]);
            }
            $this->pdo->exec('COMMIT');
        } catch (\Throwable $e) {
            $this->pdo->exec('ROLLBACK');
            throw $e;
        }

        return count($lote);
    }

    /** Hash da primeira linha completa ('' se ainda não houver uma). */
    private static function assinatura(string $arquivo): string
    {
        $fh = @fopen($arquivo, 'rb');
        if ($fh === false) {
            return '';
        }
        $inicio = (string) fread($fh, 4096);
        fclose($fh);
        $fim = strpos($inicio, "\n");
        return $fim === false ? '' : sha1(substr($inicio, 0, $fim));
    }

    private function limpar(int $agora): int
    {
        $n = $this->pdo->prepare('DELETE FROM acessos WHERE data < ?');
        $n->execute([$agora - $this->retencaoDias * 86400]);
        $h = $this->pdo->prepare('DELETE FROM acessos_hora WHERE hora < ?');
        $h->execute([$agora - $this->retencaoHorasDias * 86400]);

        return $n->rowCount();
    }
}
