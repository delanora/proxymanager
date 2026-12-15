<?php

declare(strict_types=1);

namespace App\Listas;

use PDO;
use RuntimeException;

/**
 * Envia uma lista para o Squid sem dar privilégios ao painel: grava o candidato e um pedido na fila
 * (/var/lib/proxymanager/aplicar); o systemd (proxymanager-aplicar.path) roda o aplicador como root,
 * que valida, testa, troca, recarrega e devolve o resultado em /var/lib/proxymanager-resultados/<pedido>.
 */
final class Aplicador
{
    /** @param array<string, string> $arquivos lista => caminho do arquivo em uso pelo Squid */
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $fila,
        private readonly string $resultados,
        private readonly array $arquivos,
    ) {
    }

    public function emAndamento(): bool
    {
        clearstatcache(true, $this->fila . '/pedido');
        return is_file($this->fila . '/pedido');
    }

    /** Entradas do arquivo em uso pelo Squid. @return list<string> */
    public function entradasEmUso(string $lista): array
    {
        $c = @file_get_contents($this->arquivo($lista));
        if ($c === false) {
            throw new RuntimeException("Não foi possível ler a lista em uso ({$lista}).");
        }
        return ArquivoLista::entradas($c);
    }

    /** @return array{entram: list<string>, saem: list<string>} */
    public function pendencias(string $lista, array $desejadas): array
    {
        return ArquivoLista::diferenca($this->entradasEmUso($lista), $desejadas);
    }

    /** Registra e enfileira a aplicação; devolve o id da aplicação. */
    public function pedir(string $lista, string $conteudo, string $usuario, string $mensagem): int
    {
        $this->arquivo($lista);
        if ($this->emAndamento()) {
            throw new RuntimeException('Já existe uma aplicação em andamento. Aguarde alguns segundos.');
        }
        $entradas = ArquivoLista::entradas($conteudo);
        if ($entradas === [] && $lista !== 'hosts') {
            throw new RuntimeException('A lista não pode ficar vazia: isso bloquearia todos.');
        }
        $dif = ArquivoLista::diferenca($this->entradasEmUso($lista), $entradas);
        $pedido = bin2hex(random_bytes(8));
        $mensagem = mb_substr(trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $mensagem)), 0, 200);

        $this->pdo->prepare(
            'INSERT INTO aplicacoes (lista, pedido, conteudo, entradas, adicionados, removidos, mensagem, usuario, criado_em)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $lista, $pedido, $conteudo, count($entradas),
            json_encode($dif['entram'], JSON_UNESCAPED_UNICODE), json_encode($dif['saem'], JSON_UNESCAPED_UNICODE),
            $mensagem !== '' ? $mensagem : null, $usuario, date('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->pdo->lastInsertId();

        $this->gravarAtomico("{$this->fila}/{$lista}.txt", $conteudo);
        $this->gravarAtomico("{$this->fila}/pedido", "id={$pedido}\ntipo={$lista}\nusuario={$usuario}\nmensagem={$mensagem}\n");

        return $id;
    }

    /** Espera o resultado por até $segundos; devolve a aplicação atualizada. @return array<string, mixed> */
    public function aguardar(int $id, float $segundos = 20.0): array
    {
        $fim = microtime(true) + $segundos;
        do {
            $a = $this->atualizar($id);
            if ($a['status'] !== 'pendente') {
                return $a;
            }
            usleep(250_000);
        } while (microtime(true) < $fim);

        return $a;
    }

    /** Lê o resultado do aplicador, se já existir, e grava na aplicação. @return array<string, mixed> */
    public function atualizar(int $id): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM aplicacoes WHERE id = ?');
        $stmt->execute([$id]);
        $a = $stmt->fetch() ?: throw new RuntimeException('Aplicação não encontrada.');
        if ($a['status'] !== 'pendente') {
            return $a;
        }
        $arq = "{$this->resultados}/{$a['pedido']}";
        clearstatcache(true, $arq);
        $conteudo = @file_get_contents($arq);
        if ($conteudo === false) {
            return $a;
        }
        $r = [];
        foreach (explode("\n", $conteudo) as $linha) {
            if (str_contains($linha, '=')) {
                [$k, $v] = explode('=', $linha, 2);
                $r[$k] = $v;
            }
        }
        $status = ($r['status'] ?? '') === 'ok' ? 'ok' : 'erro';
        $this->pdo->prepare('UPDATE aplicacoes SET status = ?, resultado = ?, commit_squid = ?, concluido_em = ? WHERE id = ?')
            ->execute([$status, $r['mensagem'] ?? 'Resultado sem mensagem.', ($r['commit'] ?? '') ?: null, $r['em'] ?? date('Y-m-d H:i:s'), $id]);

        return $this->atualizar($id);
    }

    private function arquivo(string $lista): string
    {
        return $this->arquivos[$lista] ?? throw new RuntimeException('Lista desconhecida.');
    }

    private function gravarAtomico(string $destino, string $conteudo): void
    {
        $tmp = $destino . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (file_put_contents($tmp, $conteudo, LOCK_EX) === false || !rename($tmp, $destino)) {
            @unlink($tmp);
            throw new RuntimeException('Não foi possível gravar o pedido de aplicação.');
        }
    }
}
